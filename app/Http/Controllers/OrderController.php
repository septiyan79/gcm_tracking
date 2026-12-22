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
use App\Services\OrderExcelExportService;
use App\Services\NaskahGcmSyncService;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $this->buildFilteredQuery($request, ['customer', 'sales', 'cylinders', 'naskahGravure'])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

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

        $gravureProfiles = Order::whereNotNull('kode_profil_gravure')
            ->distinct()
            ->orderBy('kode_profil_gravure')
            ->pluck('kode_profil_gravure');

        return view('orders.index', compact('orders', 'customers', 'salesList', 'statuses', 'gravureProfiles'));
    }

    public function export(Request $request, OrderExcelExportService $exporter)
    {
        $orders = $this->buildFilteredQuery($request, [
            'customer',
            'sales',
            'cylinders',
            'workflowLogs',
            'stageScore',
        ])
            ->orderBy('id')
            ->get();

        $monthLabel = null;
        if ($month = trim((string) $request->input('month'))) {
            try {
                $monthLabel = Carbon::createFromFormat('Y-m', $month)->translatedFormat('F Y');
            } catch (\Throwable $e) {
                $monthLabel = null;
            }
        }

        return $exporter->download($orders, $monthLabel);
    }

    private function buildFilteredQuery(Request $request, array $relations)
    {
        $query = Order::with($relations);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('article_name', 'like', "%{$search}%")
                    ->orWhere('no_order', 'like', "%{$search}%")
                    ->orWhere('no_register_mdg', 'like', "%{$search}%")
                    ->orWhere('kode_profil_gravure', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('current_status', $status);
        }

        if ($customerId = $request->input('customer_id')) {
            $query->where('customer_id', $customerId);
        }

        if ($salesId = $request->input('sales_id')) {
            $query->where('sales_id', $salesId);
        }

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

        if ($source = $request->input('source')) {
            if ($source === 'naskah') {
                $query->whereNotNull('naskah_gravure_id');
            } elseif ($source === 'manual') {
                $query->whereNull('naskah_gravure_id');
            }
        }

        return $query;
    }


    public function store(Request $request)
    {
        if (!$request->user()->canEditSection('ORDER_INFO')) {
            abort(403, 'Anda tidak memiliki izin untuk membuat Order Baru.');
        }

        $validated = $request->validate([
            'orders' => ['required', 'array', 'min:1', 'max:50'],
            'orders.*.no_order' => ['nullable', 'string', 'max:50'],
            'orders.*.article_name' => ['required', 'string', 'max:255'],
            'orders.*.customer_id' => ['required', 'exists:customers,id'],
            'orders.*.sales_id' => ['nullable', 'exists:sales,id'],
            'orders.*.status_order' => ['required', 'in:NEW,CHANGE'],
            'orders.*.acc_type' => ['nullable', 'in:SLS,CUST,GRV'],
            'orders.*.target_printing_date' => ['nullable', 'date'],
            'orders.*.notes' => ['nullable', 'string'],
            'orders.*.no_register_mdg' => ['nullable', 'string', 'max:50'],
            'orders.*.kode_profil_gravure' => ['nullable', 'string', 'max:50'],
        ], [
            'orders.*.article_name.required' => 'Nama Article wajib diisi pada setiap baris.',
            'orders.*.customer_id.required' => 'Customer wajib dipilih pada setiap baris.',
            'orders.*.status_order.required' => 'Status Order wajib dipilih pada setiap baris.',
        ]);

        $createdCount = 0;

        DB::transaction(function () use ($validated, $request, &$createdCount) {
            $cylinderSlots = collect(range(1, 9))->map(fn($i) => [
                'color_index' => $i,
                'is_processed' => false,
            ])->all();

            $stageSlots = collect([
                'BLACK_PRINT',
                'TOOL_LINK',
                'SO_DOCUMENT',
                'MDG',
                'CYLINDER_MAKING',
            ])->map(fn($stage) => [
                    'stage_type' => $stage,
                ])->all();

            foreach ($validated['orders'] as $item) {
                $order = Order::create([
                    'no_order' => $item['no_order'] ?? null,
                    'article_name' => $item['article_name'],
                    'customer_id' => $item['customer_id'],
                    'sales_id' => $item['sales_id'] ?? null,
                    'status_order' => $item['status_order'],
                    'acc_type' => $item['acc_type'] ?? null,
                    'target_printing_date' => $item['target_printing_date'] ?? null,
                    'notes' => $item['notes'] ?? null,
                    'created_by' => $request->user()->id,
                    'total_color' => 0,
                    'color_proses' => 0,
                    'total_score' => 0,
                    'current_status' => 'WAITING',
                    'no_register_mdg' => $item['no_register_mdg'] ?? null,
                    'kode_profil_gravure' => $item['kode_profil_gravure'] ?? null,
                ]);

                // Generate otomatis 9 slot silinder & 5 slot tahapan proses
                $order->cylinders()->createMany($cylinderSlots);
                $order->workflowLogs()->createMany($stageSlots);
                $order->recalculateScoring();

                $createdCount++;
            }
        });

        return redirect()->route('orders.index')
            ->with('success', "{$createdCount} order baru berhasil didaftarkan.");
    }

    public function edit(Request $request, Order $order)
    {
        $user = $request->user()->load(['roles', 'sectionPermissions']);

        $order->load([
            'customer',
            'sales',
            'naskahGravure',
            'cylinders' => fn($q) => $q->orderBy('color_index'),
            'workflowLogs.updater',
            'stageScore',
        ]);

        $cylinders = $order->cylinders->keyBy('color_index');
        $logs = $order->workflowLogs->keyBy('stage_type');

        $customers = Customer::orderBy('name')->get();
        $salesList = Sales::where('is_active', true)
            ->when($order->sales_id, fn($q) => $q->orWhere('id', $order->sales_id))
            ->orderBy('name')
            ->get();

        // Daftar kode profil gravure yang sudah ada sebagai saran autocomplete
        $gravureProfiles = Order::whereNotNull('kode_profil_gravure')
            ->distinct()
            ->orderBy('kode_profil_gravure')
            ->pluck('kode_profil_gravure');

        $hasAnyEditPermission = collect([
            'ORDER_INFO',
            'CYLINDER_SPECS',
            'BLACK_PRINT',
            'TOOL_LINK',
            'SO_DOCUMENT',
            'MDG_PROCESS',
            'CYLINDER_MAKING',
        ])->contains(fn($code) => $user->canEditSection($code));

        return view('orders.edit', compact(
            'order',
            'user',
            'cylinders',
            'logs',
            'customers',
            'salesList',
            'gravureProfiles',
            'hasAnyEditPermission'
        ));
    }

    public function update(Request $request, Order $order, NaskahGcmSyncService $syncService)
    {
        $user = $request->user()->load(['roles', 'sectionPermissions']);

        $editableSections = array_filter([
            'ORDER_INFO',
            'CYLINDER_SPECS',
            'BLACK_PRINT',
            'TOOL_LINK',
            'SO_DOCUMENT',
            'MDG_PROCESS',
            'CYLINDER_MAKING',
        ], fn($code) => $user->canEditSection($code));

        if (empty($editableSections)) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah bagian mana pun pada order ini.');
        }

        // Validasi hanya dijalankan untuk section yang boleh diedit user
        $rules = [];

        if ($user->canEditSection('ORDER_INFO')) {
            $rules = array_merge($rules, [
                'no_order' => ['nullable', 'string', 'max:50'],
                'no_register_mdg' => ['nullable', 'string', 'max:50'],
                'kode_profil_gravure' => ['nullable', 'string', 'max:50'],
                'article_name' => ['required', 'string', 'max:255'],
                'customer_id' => ['required', 'exists:customers,id'],
                'sales_id' => ['nullable', 'exists:sales,id'],
                'status_order' => ['required', 'in:NEW,CHANGE'],
                'acc_type' => ['nullable', 'in:SLS,CUST,GRV'],
                'target_printing_date' => ['nullable', 'date'],
                'notes' => ['nullable', 'string'],
            ]);
        }

        if ($user->canEditSection('CYLINDER_SPECS')) {
            $rules = array_merge($rules, [
                'lebar_material' => ['nullable', 'numeric', 'min:0'],
                'width' => ['nullable', 'numeric', 'min:0'],
                'circum' => ['nullable', 'numeric', 'min:0'],
                'pitch' => ['nullable', 'numeric', 'min:0'],
                'total_color' => ['required', 'integer', 'min:0', 'max:9'],
                'cylinders' => ['nullable', 'array'],
                'cylinders.*.color_name' => ['nullable', 'string', 'max:50'],
            ]);
        }

        $stageSectionMap = [
            'BLACK_PRINT' => 'BLACK_PRINT',
            'TOOL_LINK' => 'TOOL_LINK',
            'SO_DOCUMENT' => 'SO_DOCUMENT',
            'MDG_PROCESS' => 'MDG',
            'CYLINDER_MAKING' => 'CYLINDER_MAKING',
        ];

        foreach ($stageSectionMap as $sectionCode => $stageType) {
            if ($user->canEditSection($sectionCode)) {
                $rules["stages.{$stageType}.date_in"] = ['nullable', 'date'];
                $rules["stages.{$stageType}.date_out"] = ['nullable', 'date'];
                $rules["stages.{$stageType}.remark"] = ['nullable', 'string', 'max:255'];
            }
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($request, $order, $user, $validated, $stageSectionMap, $syncService) {
            $orderUpdates = [];

            // 1. Section ORDER_INFO
            if ($user->canEditSection('ORDER_INFO')) {
                $orderUpdates = array_merge($orderUpdates, [
                    'no_order' => $validated['no_order'] ?? null,
                    'no_register_mdg' => $validated['no_register_mdg'] ?? null,
                    'kode_profil_gravure' => $validated['kode_profil_gravure'] ?? null,
                    'article_name' => $validated['article_name'],
                    'customer_id' => $validated['customer_id'],
                    'sales_id' => $validated['sales_id'] ?? null,
                    'status_order' => $validated['status_order'],
                    'acc_type' => $validated['acc_type'] ?? null,
                    'target_printing_date' => $validated['target_printing_date'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                ]);
            }

            // 2. Section CYLINDER_SPECS & Matrix 1-9
            if ($user->canEditSection('CYLINDER_SPECS')) {
                $anyProcessed = false;
                for ($i = 1; $i <= 9; $i++) {
                    $isProcessed = $request->boolean("cylinders.{$i}.is_processed");
                    if ($isProcessed) {
                        $anyProcessed = true;
                    }
                    $colorName = $request->input("cylinders.{$i}.color_name");

                    OrderCylinder::updateOrCreate(
                        ['order_id' => $order->id, 'color_index' => $i],
                        [
                            'is_processed' => $isProcessed,
                            'color_name' => $colorName ? trim((string) $colorName) : null,
                        ]
                    );
                }

                if ($anyProcessed) {
                    $orderUpdates['is_cylinder_matrix_updated'] = true;
                }
            }

            if (!empty($orderUpdates)) {
                $order->update($orderUpdates);
                $order->refresh();
            }

            if ($user->canEditSection('CYLINDER_SPECS')) {
                $order->recalculateColorProses();
            }

            // 4. Section 3 s/d 7 (Workflow Stages)
            foreach ($stageSectionMap as $sectionCode => $stageType) {
                if ($user->canEditSection($sectionCode)) {
                    $stageInput = $request->input("stages.{$stageType}", []);
                    $this->updateWorkflowStage($order, $stageType, $stageInput, $user->id);
                }
            }

            // Sinkronkan Target H-2 jika Tanggal Printing diubah tanpa mengedit Cylinder Making
            if ($user->canEditSection('ORDER_INFO') && !$user->canEditSection('CYLINDER_MAKING')) {
                $cylLog = OrderWorkflowLog::where('order_id', $order->id)
                    ->where('stage_type', 'CYLINDER_MAKING')
                    ->first();

                if ($cylLog && $cylLog->date_out) {
                    $cylLog->update([
                        'target_h2_days' => $order->target_printing_date
                            ? (int) $order->target_printing_date->diffInDays($cylLog->date_out, false)
                            : null,
                    ]);
                }
            }

            // 5. Hitung Ulang Scoring AY-BF & Status Order
            $order->recalculateScoring();

            // 6. Sinkronkan balik kolom C-I (dan BLACK_PRINT jika ikut diedit) ke Naskah Gravure asal
            $syncService->syncFromOrder($order, $user->id, $user->canEditSection('BLACK_PRINT'));
        });

        return redirect()->route('orders.edit', $order)
            ->with('success', 'Perubahan data order dan scoring berhasil disimpan.');
    }

    private function updateWorkflowStage(Order $order, string $stageType, array $input, int $userId): void
    {
        $dateIn = !empty($input['date_in']) ? $input['date_in'] : null;
        $dateOut = !empty($input['date_out']) ? $input['date_out'] : null;
        $remark = isset($input['remark']) && trim((string) $input['remark']) !== ''
            ? trim((string) $input['remark'])
            : null;

        $durationDays = ($dateIn && $dateOut)
            ? (int) Carbon::parse($dateIn)->diffInDays(Carbon::parse($dateOut), false)
            : null;

        $targetH2Days = ($stageType === 'CYLINDER_MAKING' && $dateOut && $order->target_printing_date)
            ? (int) $order->target_printing_date->diffInDays(Carbon::parse($dateOut), false)
            : null;

        OrderWorkflowLog::updateOrCreate(
            ['order_id' => $order->id, 'stage_type' => $stageType],
            [
                'date_in' => $dateIn,
                'date_out' => $dateOut,
                'duration_days' => $durationDays,
                'target_h2_days' => $targetH2Days,
                'remark' => $remark,
                'updated_by' => $userId,
            ]
        );
    }
}