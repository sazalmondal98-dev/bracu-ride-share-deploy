<?php

/**
 * Controller: ComplaintController (Module 3 Feature 5)
 *
 * Allows riders and drivers to submit reports against another driver or rider
 * and track the status and administrative outcome of their complaints.
 */

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\User;
use App\Services\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class ComplaintController extends Controller
{
    public function __construct(
        private readonly ComplaintService $complaintService
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $reportableUsers = User::where('id', '!=', $user->id)
            ->where('role', '!=', 'admin')
            ->orderBy('name')
            ->get(['id', 'name', 'student_id', 'role']);

        $userBookings = Booking::with(['ride.originPoint', 'ride.destinationPoint', 'ride.driver', 'rider'])
            ->where(function ($q) use ($user) {
                if ($user->isDriver()) {
                    $q->whereHas('ride', fn ($rq) => $rq->where('driver_id', $user->id));
                } else {
                    $q->where('rider_id', $user->id);
                }
            })
            ->latest()
            ->take(20)
            ->get();

        $submittedComplaints = $user->complaintsFiled()
            ->with(['reportedUser', 'reviewer', 'booking.ride.originPoint', 'booking.ride.destinationPoint'])
            ->get();

        $accountActions = $user->receivedAdminActions()->with('admin')->take(10)->get();

        $preselectedUserId = $request->query('reported_user_id');
        $preselectedBookingId = $request->query('booking_id');
        $reasons = Complaint::REASONS;

        return view('complaints.index', compact(
            'user',
            'reportableUsers',
            'userBookings',
            'submittedComplaints',
            'accountActions',
            'preselectedUserId',
            'preselectedBookingId',
            'reasons'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reported_user_id' => ['required', 'integer', 'exists:users,id'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'reason' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        try {
            $this->complaintService->submitComplaint($request->user(), $validated);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('complaints.index')->with(
            'success',
            'Your report has been submitted. An administrator will review it and notify you of the outcome.'
        );
    }
}
