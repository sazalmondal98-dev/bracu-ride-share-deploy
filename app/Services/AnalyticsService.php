<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\PickupPoint;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function getDashboardData(?string $startDate, ?string $endDate, ?string $area): array
    {
        $rideQuery = Ride::query()->join('pickup_points', 'rides.origin_point_id', '=', 'pickup_points.id');
        $bookingQuery = Booking::query()
            ->join('rides', 'bookings.ride_id', '=', 'rides.id')
            ->join('pickup_points', 'rides.origin_point_id', '=', 'pickup_points.id');

        if ($startDate) {
            $rideQuery->whereDate('rides.departure_time', '>=', $startDate);
            $bookingQuery->whereDate('bookings.created_at', '>=', $startDate);
        }
        if ($endDate) {
            $rideQuery->whereDate('rides.departure_time', '<=', $endDate);
            $bookingQuery->whereDate('bookings.created_at', '<=', $endDate);
        }
        if ($area) {
            $rideQuery->where('pickup_points.area', $area);
            $bookingQuery->where('pickup_points.area', $area);
        }

        $summary = [
            'total_users' => User::count(),
            'active_rides' => (clone $rideQuery)
                ->where('rides.departure_time', '>', now())
                ->whereIn('rides.status', ['open', 'full'])
                ->count(),
            'completed_trips' => (clone $bookingQuery)
                ->where('bookings.status', 'completed')
                ->count(),
            'approved_drivers' => User::where('role', 'driver')
                ->where('driver_status', 'approved')
                ->count(),
        ];

        $popularPickupPoints = (clone $rideQuery)
            ->select('pickup_points.name as point_name', 'pickup_points.area as area_name', DB::raw('COUNT(rides.id) as total'))
            ->groupBy('pickup_points.id', 'pickup_points.name', 'pickup_points.area')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $peakHours = (clone $rideQuery)
            ->select(DB::raw("strftime('%H', rides.departure_time) as hour"), DB::raw('COUNT(rides.id) as total'))
            ->groupBy('hour')
            ->orderBy('hour')
            ->get();

        $driverQuery = User::where('role', 'driver');
        if ($startDate) {
            $driverQuery->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $driverQuery->whereDate('created_at', '<=', $endDate);
        }

        $newDriversPerMonth = $driverQuery
            ->select(DB::raw("strftime('%Y-%m', created_at) as month"), DB::raw('COUNT(*) as total'))
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $mostReportedUsers = $this->mostReportedUsersQuery($startDate, $endDate, $area)
            ->limit(10)
            ->get();

        $areas = PickupPoint::select('area')->distinct()->orderBy('area')->pluck('area');

        return compact(
            'summary',
            'popularPickupPoints',
            'peakHours',
            'newDriversPerMonth',
            'mostReportedUsers',
            'areas'
        );
    }

    public function getExportRows(string $type, ?string $startDate, ?string $endDate, ?string $area): array
    {
        if ($type === 'new_drivers_per_month') {
            $query = User::where('role', 'driver');
            if ($startDate) {
                $query->whereDate('created_at', '>=', $startDate);
            }
            if ($endDate) {
                $query->whereDate('created_at', '<=', $endDate);
            }

            $rows = $query
                ->select(DB::raw("strftime('%Y-%m', created_at) as month"), DB::raw('COUNT(*) as total'))
                ->groupBy('month')
                ->orderBy('month')
                ->get();

            return [
                'headers' => ['Month', 'New Drivers'],
                'rows' => $rows->map(fn ($r) => [$r->month, $r->total])->toArray(),
            ];
        }

        if ($type === 'most_reported_users') {
            $query = $this->mostReportedUsersQuery($startDate, $endDate, $area)->get();

            return [
                'headers' => ['Student ID', 'Reported User', 'Role', 'Complaint Count'],
                'rows' => $query->map(fn (Complaint $complaint): array => [
                    $complaint->reportedUser?->student_id ?? '',
                    $complaint->reportedUser?->name ?? 'Unknown User',
                    $complaint->reportedUser?->role ?? '',
                    $complaint->complaint_count,
                ])->toArray(),
            ];
        }

        $query = Ride::query()
            ->join('pickup_points', 'rides.origin_point_id', '=', 'pickup_points.id');

        if ($startDate) {
            $query->whereDate('rides.departure_time', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('rides.departure_time', '<=', $endDate);
        }
        if ($area) {
            $query->where('pickup_points.area', $area);
        }

        $rows = $query
            ->select('pickup_points.area', DB::raw('COUNT(rides.id) as total'))
            ->groupBy('pickup_points.area')
            ->orderByDesc('total')
            ->get();

        return [
            'headers' => ['Area', 'Total Rides'],
            'rows' => $rows->map(fn ($r) => [$r->area, $r->total])->toArray(),
        ];
    }

    private function mostReportedUsersQuery(?string $startDate, ?string $endDate, ?string $area): Builder
    {
        return Complaint::query()
            ->select('reported_user_id', DB::raw('COUNT(*) as complaint_count'))
            ->with('reportedUser:id,name,student_id,role')
            ->when($startDate, fn ($query) => $query->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($query) => $query->whereDate('created_at', '<=', $endDate))
            ->when($area, fn ($query) => $query->whereHas(
                'booking.ride.originPoint',
                fn ($pointQuery) => $pointQuery->where('area', $area)
            ))
            ->groupBy('reported_user_id')
            ->orderByDesc('complaint_count');
    }
}
