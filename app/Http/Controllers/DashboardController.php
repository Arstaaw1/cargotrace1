<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Base query depending on role (enforcing strict RBAC scoping)
        $shipmentsQuery = Shipment::query();
        if ($user->isCustomer()) {
            $shipmentsQuery->where('user_id', $user->id);
        }

        // Summary Stats (Computed dynamically from Database)
        $totalShipments = (clone $shipmentsQuery)->count();
        $inTransitCount = (clone $shipmentsQuery)->whereIn('status', ['in_transit', 'at_port', 'out_for_delivery', 'picked_up'])->count();
        $deliveredCount = (clone $shipmentsQuery)->where('status', 'delivered')->count();
        $pendingCount   = (clone $shipmentsQuery)->whereIn('status', ['pending', 'confirmed'])->count();
        $delayedCount   = (clone $shipmentsQuery)->where('is_delayed', true)->count();

        // Active Exceptions
        $exceptionsQuery = ShipmentException::whereIn('status', ['open', 'investigating']);
        if ($user->isCustomer()) {
            $exceptionsQuery->whereHas('shipment', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }
        $activeExceptionsCount = $exceptionsQuery->count();

        // Calculated Operational Rates
        $delayRate = $totalShipments > 0 ? round(($delayedCount / $totalShipments) * 100, 1) : 0;
        $exceptionRate = $totalShipments > 0 ? round(($activeExceptionsCount / $totalShipments) * 100, 1) : 0;
        $onTimeRate = $totalShipments > 0 ? max(0, round((($deliveredCount - $delayedCount) / max(1, $deliveredCount)) * 100, 1)) : 100;

        $stats = [
            'total_shipments'   => $totalShipments,
            'in_transit'        => $inTransitCount,
            'delivered'         => $deliveredCount,
            'pending'           => $pendingCount,
            'delayed'           => $delayedCount,
            'active_exceptions' => $activeExceptionsCount,
            'delay_rate'        => $delayRate,
            'exception_rate'    => $exceptionRate,
            'on_time_rate'      => $onTimeRate,
        ];

        // Status Distribution for Doughnut Chart
        $statusDistribution = (clone $shipmentsQuery)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // Monthly Shipment Volume Trends (last 6 months)
        $trendsData = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $monthKey = $date->format('M Y');
            $count = (clone $shipmentsQuery)
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
            $trendsData[$monthKey] = $count;
        }

        // Recent Shipments
        $recentShipments = (clone $shipmentsQuery)
            ->with(['carrier', 'origin', 'destination', 'customer'])
            ->latest('id')
            ->take(6)
            ->get();

        // Recent Tracking Activities
        $trackingQuery = TrackingEvent::with('shipment')->latest('event_time')->take(5);
        if ($user->isCustomer()) {
            $trackingQuery->whereHas('shipment', fn($q) => $q->where('user_id', $user->id));
        }
        $recentActivities = $trackingQuery->get();

        // Carrier Performance Summary
        $carrierStats = Carrier::withCount([
            'shipments' => function ($q) use ($user) {
                if ($user->isCustomer()) {
                    $q->where('user_id', $user->id);
                }
            },
            'shipments as delivered_count' => function ($q) use ($user) {
                $q->where('status', 'delivered');
                if ($user->isCustomer()) {
                    $q->where('user_id', $user->id);
                }
            },
            'shipments as delayed_count' => function ($q) use ($user) {
                $q->where('is_delayed', true);
                if ($user->isCustomer()) {
                    $q->where('user_id', $user->id);
                }
            },
        ])->having('shipments_count', '>', 0)->take(4)->get();

        // Map Points (Active shipments with coordinates + origin/destination coords for route drawing)
        $mapShipments = (clone $shipmentsQuery)
            ->whereNotNull('current_lat')
            ->whereNotNull('current_lng')
            ->with(['origin', 'destination', 'carrier'])
            ->get()
            ->map(function ($s) {
                return [
                    'id'                     => $s->id,
                    'tracking_number'        => $s->tracking_number,
                    'status'                 => $s->status,
                    'status_label'           => $s->status_label,
                    'is_delayed'             => (bool)$s->is_delayed,
                    'transport_mode'         => $s->transport_mode,
                    'cargo_type'             => $s->cargo_type,
                    'current_lat'            => (float)$s->current_lat,
                    'current_lng'            => (float)$s->current_lng,
                    'current_location_name'  => $s->current_location_name,
                    'origin_name'            => $s->origin?->name ?? 'Origin',
                    'origin_city'            => $s->origin?->city ?? '',
                    'origin_lat'             => (float)($s->origin?->latitude ?? 0),
                    'origin_lng'             => (float)($s->origin?->longitude ?? 0),
                    'dest_name'              => $s->destination?->name ?? 'Destination',
                    'dest_city'              => $s->destination?->city ?? '',
                    'dest_lat'               => (float)($s->destination?->latitude ?? 0),
                    'dest_lng'               => (float)($s->destination?->longitude ?? 0),
                    'carrier_name'           => $s->carrier?->name ?? 'Unassigned',
                    'estimated_delivery'     => $s->estimated_delivery?->format('M d, Y - H:i') ?? 'N/A',
                ];
            });

        return view('dashboard.index', compact(
            'user',
            'stats',
            'statusDistribution',
            'trendsData',
            'recentShipments',
            'recentActivities',
            'carrierStats',
            'mapShipments'
        ));
    }
}
