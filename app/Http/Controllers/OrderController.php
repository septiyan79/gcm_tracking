<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderCylinder;
use App\Models\OrderWorkflowLog;
use App\Models\Sales;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['customer', 'sales']);

        // Pencarian cepat (Article, No. Order, No. Register MDG)
        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('article_name', 'like', "%{$search}%")
                  ->orWhere('no_order', 'like', "%{$search}%")
                  ->orWhere('no_register_mdg', 'like', "%{$search}%")
                  ->orWhere('kode_profil_gravure', 'like', "%{$search}%");
            });
        }

        // Filter Status Proses
        if ($status = $request->input('status')) {
            $query->where('current_status', $status);
        }

        // Filter Customer
        if ($customerId = $request->input('customer_id')) {
            $query->where('customer_id', $customerId);
        }

        // Filter Sales
        if ($salesId = $request->input('sales_id')) {
            $query->where('sales_id', $salesId);
        }

        // Filter Bulan (berdasarkan tanggal order dibuat / created_at)
        if ($month = trim((string) $request->input('month'))) {
            try {
                $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->startOfDay();
                $endExclusive = $start->copy()->addMonth();

                $query->where('created_at', '>=', $start)
                      ->where('created_at', '<', $endExclusive);
            } catch (\Throwable $e) {
                // Abaikan jika format YYYY-MM tidak valid
            }
        }

        $orders = $query->orderByDesc('id')->paginate(15)->withQueryString();

        $customers = Customer::orderBy('name')->get();
        $salesList = Sales::where('is_active', true)->orderBy('name')->get();
        $statuses = [
            'WAITING',
            'BLACK PRINT',
            'PROSES TOOL LINK',
            'PROSES SO',
            'PROSES MDG',
            'PROSES CYLINDER',
            'SIAP CETAK',
        ];

        return view('orders.index', compact('orders', 'customers', 'salesList', 'statuses'));
    }

    

    public function store(Request $request)
    {
        if (!$request->user()->canEditSection('ORDER_INFO')) {
            abort(403, 'Anda tidak memiliki izin untuk membuat Order Baru.');
        }

        $validated = $request->validate([
            'no_order'             => ['nullable', 'string', 'max:50'],
            'article_name'         => ['required', 'string', 'max:255'],
            'customer_id'          => ['required', 'exists:customers,id'],
            'sales_id'             => ['nullable', 'exists:sales,id'],
            'status_order'         => ['required', 'in:NEW,CHANGE'],
            'acc_type'             => ['nullable', 'in:SLS,CUST,GRV'],
            'target_printing_date' => ['nullable', 'date'],
            'notes'                => ['nullable', 'string'],
        ]);

        $order = DB::transaction(function () use ($validated, $request) {
            $order = Order::create([
                ...$validated,
                'created_by'     => $request->user()->id,
                'total_color'    => 0,
                'color_proses'   => 0,
                'total_score'    => 0,
                'current_status' => 'WAITING',
            ]);

            // Generate otomatis 9 slot channel silinder (1 s/d 9)
            for ($i = 1; $i <= 9; $i++) {
                OrderCylinder::create([
                    'order_id'     => $order->id,
                    'color_index'  => $i,
                    'is_processed' => false,
                ]);
            }

            // Generate otomatis 5 slot log tahapan proses
            $stages = ['BLACK_PRINT', 'TOOL_LINK', 'SO_DOCUMENT', 'MDG', 'CYLINDER_MAKING'];
            foreach ($stages as $stage) {
                OrderWorkflowLog::create([
                    'order_id'   => $order->id,
                    'stage_type' => $stage,
                ]);
            }

            $order->recalculateScoring();

            return $order;
        });

        return redirect()->route('orders.index')
            ->with('success', 'Order baru berhasil didaftarkan.');
    }
}