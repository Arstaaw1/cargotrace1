<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $query = Shipment::with(['origin', 'destination', 'carrier']);

        // Filter date range
        if ($request->filled('from_date')) {
            $query->whereDate('shipping_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('shipping_date', '<=', $request->to_date);
        }
        if ($request->filled('carrier_id')) {
            $query->where('carrier_id', $request->carrier_id);
        }
        if ($request->filled('transport_mode')) {
            $query->where('transport_mode', $request->transport_mode);
        }

        $total = (clone $query)->count();
        $delivered = (clone $query)->where('status', 'delivered')->count();
        $delayed = (clone $query)->where('is_delayed', true)->count();
        $inTransit = (clone $query)->whereIn('status', ['in_transit', 'picked_up', 'at_port', 'out_for_delivery'])->count();

        $deliverySuccessRate = $total > 0 ? round(($delivered / $total) * 100, 1) : 0;

        // Group by transport mode
        $byMode = (clone $query)
            ->select('transport_mode', DB::raw('count(*) as count'))
            ->groupBy('transport_mode')
            ->pluck('count', 'transport_mode')
            ->toArray();

        // Carrier breakdown
        $carrierBreakdown = Carrier::withCount([
            'shipments',
            'shipments as delivered_count' => fn($q) => $q->where('status', 'delivered'),
            'shipments as delayed_count'   => fn($q) => $q->where('is_delayed', true),
        ])->get();

        $carriers = Carrier::orderBy('name')->get();

        return view('reports.index', compact(
            'total',
            'delivered',
            'delayed',
            'inTransit',
            'deliverySuccessRate',
            'byMode',
            'carrierBreakdown',
            'carriers'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $fileName = 'cargotrace_shipments_' . date('Ymd_His') . '.csv';

        $shipments = Shipment::with(['origin', 'destination', 'carrier', 'customer'])->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        return response()->stream(function () use ($shipments) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Tracking Number',
                'Reference',
                'Status',
                'Carrier',
                'Origin',
                'Destination',
                'Transport Mode',
                'Weight (kg)',
                'Delayed',
                'Delay Hours',
                'Estimated Delivery',
                'Actual Delivery',
            ]);

            foreach ($shipments as $s) {
                fputcsv($handle, [
                    $s->tracking_number,
                    $s->reference_number,
                    $s->status,
                    $s->carrier->name ?? 'N/A',
                    $s->origin->city ?? 'N/A',
                    $s->destination->city ?? 'N/A',
                    $s->transport_mode,
                    $s->weight_kg,
                    $s->is_delayed ? 'YES' : 'NO',
                    $s->delay_hours,
                    $s->estimated_delivery?->format('Y-m-d H:i') ?? '',
                    $s->actual_delivery?->format('Y-m-d H:i') ?? '',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
