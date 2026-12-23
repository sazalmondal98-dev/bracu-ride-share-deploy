<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Booking;
use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\RouteDistance;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\ComplaintService;
use App\Services\TrustScoreService;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function approveDriver(
        Request $request,
        User $user,
        ComplaintService $complaintService,
        TrustScoreService $trustScoreService
    ) {
        if ($user->role !== 'driver') {
            return back()->with('error', 'Selected user is not a driver.');
        }

        $user->update([
            'driver_status' => 'approved',
            'rejection_reason' => null,
        ]);

        $trustScoreService->recalculateForUser($user->fresh(), 'driver_approved');

        $complaintService->logAction(
            $request->user(),
            $user,
            'approve_driver',
            'Verified driving license and vehicle profile; approved driver application.'
        );

        SystemNotification::notify(
            $user->id,
            'Driver Application Approved',
            'Congratulations! Your license and vehicle were verified. You can now post rides on Bracu Ride Share.',
            'success',
            'admin_action'
        );

        return back()->with('success', "Approved driver {$user->name} ({$user->student_id}). Action logged.");
    }

    public function rejectDriver(Request $request, User $user, ComplaintService $complaintService)
    {
        if ($user->role !== 'driver') {
            return back()->with('error', 'Selected user is not a driver.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:255'],
        ]);

        $user->update([
            'driver_status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        $complaintService->logAction(
            $request->user(),
            $user,
            'reject_driver',
            $validated['rejection_reason']
        );

        SystemNotification::notify(
            $user->id,
            'Driver Application Rejected',
            'Reason: ' . $validated['rejection_reason'],
            'danger',
            'admin_action'
        );

        return back()->with('success', "Rejected driver application for {$user->name}. Action logged.");
    }

    public function storePickupPoint(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'area_id' => ['required', 'exists:areas,id'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'is_campus_gate' => ['nullable', 'boolean'],
        ]);

        $area = Area::findOrFail($validated['area_id']);
        if (PickupPoint::where('area_id', $area->id)->whereRaw('LOWER(name) = ?', [strtolower(trim($validated['name']))])->exists()) {
            return back()->withInput()->withErrors(['name' => 'A pickup point with this name already exists in the selected area.']);
        }

        PickupPoint::create([
            'name' => trim($validated['name']),
            'area_id' => $area->id,
            'area' => $area->name,
            'landmark' => $validated['landmark'] ?? null,
            'is_campus_gate' => $request->boolean('is_campus_gate'),
        ]);

        return back()->with('success', 'Predefined pickup point added.');
    }

    public function updatePickupPoint(Request $request, PickupPoint $pickupPoint)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'area_id' => ['required', 'exists:areas,id'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'is_campus_gate' => ['nullable', 'boolean'],
        ]);
        $area = Area::findOrFail($validated['area_id']);
        $duplicate = PickupPoint::where('area_id', $area->id)
            ->where('id', '!=', $pickupPoint->id)
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($validated['name']))])
            ->exists();
        if ($duplicate) {
            return back()->withInput()->withErrors(['name' => 'A pickup point with this name already exists in the selected area.']);
        }

        $pickupPoint->update([
            'name' => trim($validated['name']),
            'area_id' => $area->id,
            'area' => $area->name,
            'landmark' => $validated['landmark'] ?? null,
            'is_campus_gate' => $request->boolean('is_campus_gate'),
        ]);

        return back()->with('success', 'Pickup point updated.');
    }

    public function destroyPickupPoint(PickupPoint $pickupPoint)
    {
        $isUsed = Ride::where('origin_point_id', $pickupPoint->id)
            ->orWhere('destination_point_id', $pickupPoint->id)
            ->exists()
            || $pickupPoint->rideStops()->exists()
            || Booking::where('pickup_point_id', $pickupPoint->id)->exists();

        if ($isUsed) {
            return back()->with('error', 'This pickup point is used by a ride or booking and cannot be deleted.');
        }

        $pickupPoint->delete();

        return back()->with('success', 'Pickup point deleted.');
    }

    public function storeArea(Request $request)
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $name = trim($validated['name']);
        if (Area::whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
            return back()->withInput()->withErrors(['area_name' => 'This area already exists.']);
        }

        Area::create(['name' => $name]);

        return back()->with('success', 'Area added.');
    }

    public function updateArea(Request $request, Area $area)
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $name = trim($validated['name']);
        if (Area::where('id', '!=', $area->id)->whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
            return back()->withInput()->withErrors(['area_name' => 'This area already exists.']);
        }

        $area->update(['name' => $name]);
        $area->pickupPoints()->update(['area' => $name]);

        return back()->with('success', 'Area updated.');
    }

    public function destroyArea(Area $area)
    {
        if ($area->pickupPoints()->exists()) {
            return back()->with('error', 'Move or delete this area\'s pickup points before deleting the area.');
        }

        $area->delete();

        return back()->with('success', 'Area deleted.');
    }

    public function storeRouteDistance(Request $request)
    {
        $validated = $request->validate([
            'from_point_id' => ['required', 'exists:pickup_points,id', 'different:to_point_id'],
            'to_point_id' => ['required', 'exists:pickup_points,id'],
            'distance_km' => ['required', 'numeric', 'min:0.5', 'max:150'],
            'default_toll_bdt' => ['required', 'numeric', 'min:0', 'max:2000'],
        ]);

        RouteDistance::updateOrCreate(
            [
                'from_point_id' => $validated['from_point_id'],
                'to_point_id' => $validated['to_point_id'],
            ],
            [
                'distance_km' => $validated['distance_km'],
                'default_toll_bdt' => $validated['default_toll_bdt'],
            ]
        );

        return back()->with('success', 'Route distance and toll configuration saved.');
    }
}
