<?php

/**
 * Service: ComplaintService (Module 3 Feature 5)
 *
 * Handles user complaints against drivers or riders, administrative review actions
 * (warn, suspend, remove, dismiss, reinstate), immutable admin action logging,
 * and automatic notifications to affected users.
 */

namespace App\Services;

use App\Models\AdminActionLog;
use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Ride;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ComplaintService
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {
    }

    public function submitComplaint(User $reporter, array $data): Complaint
    {
        $reportedUser = User::findOrFail($data['reported_user_id']);

        if ($reportedUser->id === $reporter->id) {
            throw new InvalidArgumentException('You cannot submit a complaint against yourself.');
        }

        if ($reportedUser->isAdmin()) {
            throw new InvalidArgumentException('Administrator accounts cannot be reported here.');
        }

        $complaint = Complaint::create([
            'reporter_id' => $reporter->id,
            'reported_user_id' => $reportedUser->id,
            'booking_id' => $data['booking_id'] ?? null,
            'reason' => $data['reason'],
            'description' => $data['description'],
            'status' => 'pending',
        ]);

        // Notify all administrators immediately
        User::where('role', 'admin')->get()->each(function (User $admin) use ($reporter, $reportedUser, $complaint) {
            SystemNotification::notify(
                $admin->id,
                "New User Report #{$complaint->id}",
                "{$reporter->name} reported {$reportedUser->name} ({$reportedUser->role}) for \"{$complaint->reason}\".",
                'warning',
                'admin_action',
                null,
                true,
                8
            );
        });

        return $complaint;
    }

    public function takeAdminAction(
        User $admin,
        Complaint $complaint,
        string $action,
        string $notes,
        ?int $suspendDays = null
    ): AdminActionLog {
        $complaint->load(['reporter', 'reportedUser']);
        $target = $complaint->reportedUser;

        if (!$target) {
            throw new InvalidArgumentException('Reported user no longer exists.');
        }

        if ($target->isAdmin()) {
            throw new InvalidArgumentException('Cannot apply moderation penalties to an administrator.');
        }

        return DB::transaction(function () use ($admin, $complaint, $target, $action, $notes, $suspendDays) {
            $logAction = match ($action) {
                'warn' => 'warn',
                'suspend' => 'suspend',
                'remove' => 'remove',
                default => 'dismiss_complaint',
            };

            if ($action === 'warn') {
                $target->increment('warning_count');
                $target->update([
                    'account_status' => $target->account_status === 'active' ? 'warned' : $target->account_status,
                    'status_reason' => $notes,
                ]);

                SystemNotification::notify(
                    $target->id,
                    'Official Account Warning Issued',
                    "An administrator reviewed Report #{$complaint->id} ({$complaint->reason}) and issued an official warning on your account. Notes: {$notes}",
                    'warning',
                    'admin_action',
                    null,
                    true,
                    10
                );
            } elseif ($action === 'suspend') {
                $days = $suspendDays && $suspendDays > 0 ? $suspendDays : 7;
                $until = now()->addDays($days);

                $target->update([
                    'account_status' => 'suspended',
                    'suspended_until' => $until,
                    'status_reason' => $notes,
                ]);

                $this->cancelUpcomingRidesAndBookings($target, 'Driver/Rider account suspended by administrator.');

                SystemNotification::notify(
                    $target->id,
                    'Account Suspended by Administrator',
                    "Your account has been suspended for {$days} day(s) (until " . $until->format('d M Y, h:i A') . ") following Report #{$complaint->id}. Reason: {$notes}",
                    'danger',
                    'admin_action',
                    null,
                    true,
                    12
                );
            } elseif ($action === 'remove') {
                $target->update([
                    'account_status' => 'removed',
                    'suspended_until' => null,
                    'status_reason' => $notes,
                ]);

                $this->cancelUpcomingRidesAndBookings($target, 'Account removed by administrator.');

                SystemNotification::notify(
                    $target->id,
                    'Account Removed by Administrator',
                    "Your account has been permanently removed following Report #{$complaint->id}. Reason: {$notes}",
                    'danger',
                    'admin_action',
                    null,
                    true,
                    12
                );
            }

            $complaint->update([
                'status' => $action === 'dismiss' ? 'dismissed' : 'resolved',
                'resolution_action' => $action,
                'resolution_notes' => $notes,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            $log = $this->logAction($admin, $target, $logAction, $notes, $complaint->id);

            // Notify the reporter of the outcome
            $outcomeLabel = match ($action) {
                'warn' => 'a formal warning was issued to the reported account',
                'suspend' => 'the reported account has been suspended',
                'remove' => 'the reported account has been removed',
                default => 'the complaint was reviewed and dismissed',
            };

            SystemNotification::notify(
                $complaint->reporter_id,
                "Complaint #{$complaint->id} Reviewed",
                "An administrator reviewed your report against {$target->name}: {$outcomeLabel}.",
                $action === 'dismiss' ? 'info' : 'success',
                'admin_action',
                null,
                true,
                8
            );

            return $log;
        });
    }

    public function reinstateUser(User $admin, User $target, string $reason): AdminActionLog
    {
        $target->update([
            'account_status' => 'active',
            'suspended_until' => null,
            'status_reason' => null,
        ]);

        SystemNotification::notify(
            $target->id,
            'Account Reinstated',
            "Your account access has been restored by an administrator. Notes: {$reason}",
            'success',
            'admin_action',
            null,
            true,
            8
        );

        return $this->logAction($admin, $target, 'reinstate', $reason);
    }

    public function logAction(
        User $admin,
        User $target,
        string $action,
        string $reason,
        ?int $complaintId = null
    ): AdminActionLog {
        return AdminActionLog::create([
            'admin_id' => $admin->id,
            'target_user_id' => $target->id,
            'target_user_name' => $target->name,
            'target_user_student_id' => $target->student_id,
            'complaint_id' => $complaintId,
            'action' => $action,
            'reason' => $reason,
            'acted_at' => now(),
        ]);
    }

    private function cancelUpcomingRidesAndBookings(User $user, string $reason): void
    {
        // Cancel upcoming rides posted by this driver and notify all confirmed riders immediately
        $upcomingRides = Ride::where('driver_id', $user->id)
            ->whereIn('status', ['open', 'full'])
            ->where('departure_time', '>', now())
            ->get();

        foreach ($upcomingRides as $ride) {
            $ride->update(['status' => 'cancelled', 'available_seats' => 0]);
            $this->notificationService->notifyRideCancelled($ride, $reason);
        }

        // Cancel active bookings placed by this rider and restore seats
        $activeBookings = Booking::with('ride')
            ->where('rider_id', $user->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->get();

        foreach ($activeBookings as $booking) {
            $booking->update(['status' => 'cancelled']);
            if ($booking->ride && in_array($booking->ride->status, ['open', 'full'], true)) {
                $booking->ride->increment('available_seats', $booking->seats_booked);
                if ($booking->ride->status === 'full') {
                    $booking->ride->update(['status' => 'open']);
                }
            }
        }
    }
}
