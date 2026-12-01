<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Urutan tahapan proses sesuai alur proses & tabel BH:BI di Excel
        $statusOrder = [
            'WAITING'          => ['label' => 'Waiting / Draft', 'color' => 'bg-slate-400', 'badge' => 'bg-slate-100 text-slate-700'],
            'BLACK PRINT'      => ['label' => 'Black Print', 'color' => 'bg-purple-500', 'badge' => 'bg-purple-100 text-purple-700'],
            'PROSES TOOL LINK' => ['label' => 'Proses Tool Link', 'color' => 'bg-indigo-500', 'badge' => 'bg-indigo-100 text-indigo-700'],
            'PROSES SO'        => ['label' => 'Proses SO', 'color' => 'bg-amber-500', 'badge' => 'bg-amber-100 text-amber-800'],
            'PROSES MDG'       => ['label' => 'Proses MDG', 'color' => 'bg-cyan-500', 'badge' => 'bg-cyan-100 text-cyan-800'],
            'PROSES CYLINDER'  => ['label' => 'Proses Cylinder', 'color' => 'bg-orange-500', 'badge' => 'bg-orange-100 text-orange-800'],
            'SIAP CETAK'       => ['label' => 'Siap Cetak', 'color' => 'bg-emerald-500', 'badge' => 'bg-emerald-100 text-emerald-700'],
        ];

        // Query agregasi kompatibel SQL Server (menggunakan CASE WHEN untuk hitung beban silinder > 0)
        $rawStats = Order::select(
            'current_status',
            DB::raw('COUNT(*) as total_orders'),
            DB::raw('SUM(CASE WHEN color_proses > 0 THEN color_proses ELSE 0 END) as total_cylinders')
        )
            ->groupBy('current_status')
            ->get()
            ->keyBy('current_status');

        $totalOrders = Order::count();
        $totalCylinders = (int) Order::where('color_proses', '>', 0)->sum('color_proses');
        $readyOrders = (int) ($rawStats['SIAP CETAK']->total_orders ?? 0);
        $inProgressOrders = $totalOrders - $readyOrders - (int) ($rawStats['WAITING']->total_orders ?? 0);

        // Susun tabel rekapitulasi terstruktur (Pengganti Kolom BH-BL di Book1.xlsx)
        $rekapStats = [];
        foreach ($statusOrder as $key => $meta) {
            $count = (int) ($rawStats[$key]->total_orders ?? 0);
            $cylinders = (int) ($rawStats[$key]->total_cylinders ?? 0);
            $percentage = $totalOrders > 0 ? round(($count / $totalOrders) * 100, 1) : 0;

            $rekapStats[] = [
                'status_key'      => $key,
                'label'           => $meta['label'],
                'color'           => $meta['color'],
                'badge'           => $meta['badge'],
                'total_orders'    => $count,
                'percentage'      => $percentage,
                'total_cylinders' => $cylinders,
            ];
        }

        // Order prioritas: belum SIAP CETAK yang sudah memiliki Tanggal Printing (urut paling dekat/terlewat)
        $urgentOrders = Order::with(['customer', 'sales'])
            ->where('current_status', '!=', 'SIAP CETAK')
            ->whereNotNull('target_printing_date')
            ->orderBy('target_printing_date', 'asc')
            ->limit(10)
            ->get()
            ->map(function ($order) {
                $daysLeft = (int) Carbon::today()->diffInDays($order->target_printing_date, false);
                $order->days_to_print = $daysLeft;
                return $order;
            });

        return view('dashboard', compact(
            'totalOrders',
            'totalCylinders',
            'readyOrders',
            'inProgressOrders',
            'rekapStats',
            'urgentOrders'
        ));
    }
}