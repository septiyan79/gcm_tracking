<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\NaskahGravure;
use App\Models\NaskahRevision;
use App\Models\Sales;
use App\Services\NaskahGcmSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NaskahGravureController extends Controller
{
    public function index(Request $request)
    {
        $query = NaskahGravure::with(['customer', 'sales', 'order']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('no_job_aw', 'like', "%{$search}%")
                    ->orWhere('article_name', 'like', "%{$search}%")
                    ->orWhere('no_mdg', 'like', "%{$search}%")
                    ->orWhere('referensi_mdg', 'like', "%{$search}%");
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

        if ($gcmStatus = $request->input('gcm_status')) {
            if ($gcmStatus === 'transferred') {
                $query->whereHas('order');
            } elseif ($gcmStatus === 'not_transferred') {
                $query->whereDoesntHave('order');
            }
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

        $naskahs = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $customers = Customer::orderBy('name')->get();
        $salesList = Sales::where('is_active', true)->orderBy('name')->get();
        $statuses = NaskahGravure::statuses();

        return view('naskah.index', compact('naskahs', 'customers', 'salesList', 'statuses'));
    }

    public function store(Request $request)
    {
        if (!$request->user()->canEditSection('NASKAH_INFO')) {
            abort(403, 'Anda tidak memiliki izin untuk menambah Naskah Gravure.');
        }

        $validated = $request->validate([
            'naskahs'                  => ['required', 'array', 'min:1', 'max:50'],
            'naskahs.*.no_job_aw'      => ['nullable', 'string', 'max:50'],
            'naskahs.*.article_name'   => ['required', 'string', 'max:255'],
            'naskahs.*.customer_id'    => ['required', 'exists:customers,id'],
            'naskahs.*.sales_id'       => ['nullable', 'exists:sales,id'],
            'naskahs.*.no_mdg'         => ['nullable', 'string', 'max:50'],
            'naskahs.*.color_proses'   => ['nullable', 'integer', 'min:0'],
            'naskahs.*.total_color'    => ['nullable', 'integer', 'min:0'],
            'naskahs.*.status_order'   => ['required', 'in:NEW,CHANGE'],
            'naskahs.*.proses_type'    => ['nullable', 'in:BM,BC,BN'],
            'naskahs.*.referensi_mdg'  => ['nullable', 'string', 'max:50'],
            'naskahs.*.artwork_date_in'=> ['nullable', 'date'],
            'naskahs.*.keterangan'     => ['nullable', 'string'],
        ], [
            'naskahs.*.article_name.required' => 'Nama Article wajib diisi pada setiap baris.',
            'naskahs.*.customer_id.required'  => 'Customer wajib dipilih pada setiap baris.',
            'naskahs.*.status_order.required' => 'Status Order (NEW/CHANGE) wajib dipilih.',
        ]);

        $createdCount = 0;

        DB::transaction(function () use ($validated, $request, &$createdCount) {
            $userId = $request->user()->id;

            foreach ($validated['naskahs'] as $item) {
                $naskah = NaskahGravure::create([
                    'no_job_aw'       => $item['no_job_aw'] ?? null,
                    'article_name'    => $item['article_name'],
                    'customer_id'     => $item['customer_id'],
                    'sales_id'        => $item['sales_id'] ?? null,
                    'no_mdg'          => $item['no_mdg'] ?? null,
                    'color_proses'    => (int) ($item['color_proses'] ?? 0),
                    'total_color'     => (int) ($item['total_color'] ?? 0),
                    'status_order'    => $item['status_order'],
                    'proses_type'     => $item['proses_type'] ?? null,
                    'referensi_mdg'   => $item['referensi_mdg'] ?? null,
                    'artwork_date_in' => $item['artwork_date_in'] ?? null,
                    'keterangan'      => $item['keterangan'] ?? null,
                    'created_by'      => $userId,
                    'updated_by'      => $userId,
                ]);

                $naskah->recalculateStatus();
                $createdCount++;
            }
        });

        return redirect()->route('naskah.index')
            ->with('success', "{$createdCount} naskah gravure baru berhasil didaftarkan.");
    }

    public function edit(Request $request, NaskahGravure $naskah)
    {
        $user = $request->user()->load(['roles', 'sectionPermissions']);

        $naskah->load([
            'customer',
            'sales',
            'revisions.updater',
            'order',
            'creator',
            'updater',
        ]);

        $customers = Customer::orderBy('name')->get();
        $salesList = Sales::where('is_active', true)
            ->when($naskah->sales_id, fn($q) => $q->orWhere('id', $naskah->sales_id))
            ->orderBy('name')
            ->get();

        $hasAnyEditPermission = collect([
            'NASKAH_INFO',
            'NASKAH_ARTWORK',
            'NASKAH_BP',
        ])->contains(fn($code) => $user->canEditSection($code));

        $isInGcm = $naskah->isInGcm();

        return view('naskah.edit', compact(
            'naskah',
            'user',
            'customers',
            'salesList',
            'hasAnyEditPermission',
            'isInGcm'
        ));
    }

    public function update(Request $request, NaskahGravure $naskah, NaskahGcmSyncService $syncService)
    {
        $user = $request->user()->load(['roles', 'sectionPermissions']);

        $editableSections = array_filter([
            'NASKAH_INFO',
            'NASKAH_ARTWORK',
            'NASKAH_BP',
        ], fn($code) => $user->canEditSection($code));

        if (empty($editableSections)) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah bagian mana pun pada naskah ini.');
        }

        $rules = [];

        if ($user->canEditSection('NASKAH_INFO')) {
            $rules = array_merge($rules, [
                'no_job_aw'     => ['nullable', 'string', 'max:50'],
                'article_name'  => ['required', 'string', 'max:255'],
                'customer_id'   => ['required', 'exists:customers,id'],
                'sales_id'      => ['nullable', 'exists:sales,id'],
                'no_mdg'        => ['nullable', 'string', 'max:50'],
                'color_proses'  => ['required', 'integer', 'min:0'],
                'total_color'   => ['required', 'integer', 'min:0'],
                'status_order'  => ['required', 'in:NEW,CHANGE'],
                'proses_type'   => ['nullable', 'in:BM,BC,BN'],
                'referensi_mdg' => ['nullable', 'string', 'max:50'],
                'keterangan'    => ['nullable', 'string'],
                'is_cancelled'  => ['nullable', 'boolean'],
            ]);
        }

        if ($user->canEditSection('NASKAH_ARTWORK')) {
            $rules = array_merge($rules, [
                'artwork_date_in'     => ['nullable', 'date'],
                'artwork_date_out'    => ['nullable', 'date'],
                'artwork_remark'      => ['nullable', 'string', 'max:255'],
                'koreksi_remark'      => ['nullable', 'string', 'max:255'],
                // Tidak ada max: agar jumlah koreksi K1..Kn tidak terbatas
                'revisions'           => ['nullable', 'array'],
                'revisions.*.date_in' => ['nullable', 'date'],
                'revisions.*.date_out'=> ['nullable', 'date'],
                'revisions.*.remark'  => ['nullable', 'string', 'max:255'],
            ]);
        }

        if ($user->canEditSection('NASKAH_BP')) {
            $rules = array_merge($rules, [
                'bp_date_in'  => ['nullable', 'date'],
                'bp_date_out' => ['nullable', 'date'],
                'bp_remark'   => ['nullable', 'string', 'max:255'],
            ]);
        }

        $validated = $request->validate($rules);

        // Proteksi: Naskah yang sudah masuk proses GCM tidak boleh di-cancel atau dikosongkan BP Date Out-nya
        $isInGcm = $naskah->isInGcm();

        if ($isInGcm && $user->canEditSection('NASKAH_INFO') && $request->boolean('is_cancelled')) {
            return back()->withInput()
                ->with('error', 'Naskah sudah masuk proses GCM Tracking sehingga tidak dapat dibatalkan.');
        }

        if ($isInGcm && $user->canEditSection('NASKAH_BP') && empty($validated['bp_date_out'])) {
            return back()->withInput()
                ->with('error', 'BP Date Out tidak dapat dikosongkan karena naskah sudah masuk proses GCM Tracking.');
        }

        $syncResult = ['order' => null, 'just_transferred' => false];

        DB::transaction(function () use ($request, $naskah, $user, $validated, $syncService, $isInGcm, &$syncResult) {
            $updates = ['updated_by' => $user->id];

            if ($user->canEditSection('NASKAH_INFO')) {
                $updates = array_merge($updates, [
                    'no_job_aw'     => $validated['no_job_aw'] ?? null,
                    'article_name'  => $validated['article_name'],
                    'customer_id'   => $validated['customer_id'],
                    'sales_id'      => $validated['sales_id'] ?? null,
                    'no_mdg'        => $validated['no_mdg'] ?? null,
                    'color_proses'  => (int) $validated['color_proses'],
                    'total_color'   => (int) $validated['total_color'],
                    'status_order'  => $validated['status_order'],
                    'proses_type'   => $validated['proses_type'] ?? null,
                    'referensi_mdg' => $validated['referensi_mdg'] ?? null,
                    'keterangan'    => $validated['keterangan'] ?? null,
                    'is_cancelled'  => $isInGcm ? false : $request->boolean('is_cancelled'),
                ]);
            }

            if ($user->canEditSection('NASKAH_ARTWORK')) {
                $updates = array_merge($updates, [
                    'artwork_date_in'  => $validated['artwork_date_in'] ?? null,
                    'artwork_date_out' => $validated['artwork_date_out'] ?? null,
                    'artwork_remark'   => $validated['artwork_remark'] ?? null,
                    'koreksi_remark'   => $validated['koreksi_remark'] ?? null,
                ]);
            }

            if ($user->canEditSection('NASKAH_BP')) {
                $updates = array_merge($updates, [
                    'bp_date_in'  => $validated['bp_date_in'] ?? null,
                    'bp_date_out' => $validated['bp_date_out'] ?? null,
                    'bp_remark'   => $validated['bp_remark'] ?? null,
                ]);
            }

            $naskah->update($updates);

            // Simpan ulang daftar koreksi dinamis K1..Kn jika user berhak mengedit section Artwork
            if ($user->canEditSection('NASKAH_ARTWORK')) {
                $naskah->revisions()->delete();

                $revNo = 1;
                foreach ($validated['revisions'] ?? [] as $rev) {
                    $dateIn = !empty($rev['date_in']) ? $rev['date_in'] : null;
                    $dateOut = !empty($rev['date_out']) ? $rev['date_out'] : null;
                    $remark = isset($rev['remark']) && trim((string) $rev['remark']) !== ''
                        ? trim((string) $rev['remark'])
                        : null;

                    // Lewati baris revisi yang benar-benar kosong
                    if ($dateIn === null && $dateOut === null && $remark === null) {
                        continue;
                    }

                    $duration = ($dateIn && $dateOut)
                        ? (int) Carbon::parse($dateIn)->diffInDays(Carbon::parse($dateOut), false)
                        : null;

                    NaskahRevision::create([
                        'naskah_gravure_id' => $naskah->id,
                        'revision_no'       => $revNo++,
                        'date_in'           => $dateIn,
                        'date_out'          => $dateOut,
                        'duration_days'     => $duration,
                        'remark'            => $remark,
                        'updated_by'        => $user->id,
                    ]);
                }
            }

            // Evaluasi status + auto-handoff SELESAI BP / sinkronisasi ke Order GCM
            $syncResult = $syncService->syncFromNaskah($naskah, $user->id);
        });

        $message = 'Perubahan data naskah berhasil disimpan.';
        if ($syncResult['just_transferred']) {
            $message = 'Naskah berstatus SELESAI BP dan otomatis diteruskan ke GCM Tracking.';
        } elseif ($syncResult['order']) {
            $message = 'Perubahan data naskah berhasil disimpan dan disinkronkan ke Order GCM terkait.';
        }

        return redirect()->route('naskah.edit', $naskah)->with('success', $message);
    }

    public function destroy(Request $request, NaskahGravure $naskah)
    {
        if (!$request->user()->canEditSection('NASKAH_INFO')) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus Naskah Gravure.');
        }

        if ($naskah->isInGcm()) {
            return back()->with('error', 'Naskah tidak dapat dihapus karena sudah masuk proses GCM Tracking.');
        }

        $naskah->delete();

        return redirect()->route('naskah.index')
            ->with('success', 'Data naskah berhasil dihapus.');
    }
}