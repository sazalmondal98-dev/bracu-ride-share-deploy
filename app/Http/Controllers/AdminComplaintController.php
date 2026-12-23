<?php

/**
 * Controller: AdminComplaintController (Module 3 Feature 5)
 *
 * Allows administrators to review user complaints, warn/suspend/remove accounts,
 * reinstate suspended users, and audit every administrative action with timestamps.
 */

namespace App\Http\Controllers;

use App\Models\AdminActionLog;
use App\Models\Complaint;
use App\Models\User;
use App\Services\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class AdminComplaintController extends Controller
{
    public function __construct(
        private readonly ComplaintService $complaintService
    ) {
    }

    public function index(Request $request): View
    {
        $statusFilter = $request->query('status', 'all');

        $complaintsQuery = Complaint::with([
            'reporter',
            'reportedUser',
            'reviewer',
            'booking.ride.originPoint',
            'booking.ride.destinationPoint',
        ])->latest();

        if (in_array($statusFilter, ['pending', 'resolved', 'dismissed'], true)) {
            $complaintsQuery->where('status', $statusFilter);
        }

        $complaints = $complaintsQuery->get();

        $actionLogs = AdminActionLog::with(['admin', 'targetUser', 'complaint'])
            ->latest('acted_at')
            ->take(50)
            ->get();

        $moderatedUsers = User::where('role', '!=', 'admin')
            ->where(function ($q) {
                $q->where('account_status', '!=', 'active')
                    ->orWhere('warning_count', '>', 0);
            })
            ->orderByDesc('updated_at')
            ->get();

        $stats = [
            'pending_complaints' => Complaint::where('status', 'pending')->count(),
            'resolved_complaints' => Complaint::where('status', 'resolved')->count(),
            'moderated_accounts' => User::whereIn('account_status', ['warned', 'suspended', 'removed'])->count(),
            'total_actions_logged' => AdminActionLog::count(),
        ];

        return view('admin.complaints.index', compact(
            'complaints',
            'actionLogs',
            'moderatedUsers',
            'stats',
            'statusFilter'
        ));
    }

    public function takeAction(Request $request, Complaint $complaint): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:warn,suspend,remove,dismiss'],
            'resolution_notes' => ['required', 'string', 'min:5', 'max:1000'],
            'suspend_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        try {
            $this->complaintService->takeAdminAction(
                $request->user(),
                $complaint,
                $validated['action'],
                $validated['resolution_notes'],
                isset($validated['suspend_days']) ? (int) $validated['suspend_days'] : null
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.complaints.index')->with(
            'success',
            "Action (" . strtoupper($validated['action']) . ") recorded on Complaint #{$complaint->id}. Action logged and affected users notified."
        );
    }

    public function reinstate(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $this->complaintService->reinstateUser($request->user(), $user, $validated['reason']);

        return redirect()->route('admin.complaints.index')->with(
            'success',
            "Account {$user->name} has been reinstated and notified."
        );
    }
}
