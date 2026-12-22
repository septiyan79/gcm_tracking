@extends('layouts.app')

@section('title', 'Detail & Kontrol Order - ' . $order->article_name)
@section('header', 'Detail & Kontrol Proses Order')

@section('content')
    @php
        $score = $order->stageScore;
        $initialCylinders = [];
        for ($i = 1; $i <= 9; $i++) {
            $initialCylinders[$i] = (bool) ($cylinders[$i]->is_processed ?? false);
        }
    @endphp

    <div class="space-y-6">

        <!-- Tombol Kembali Terpisah di Atas -->
        <div>
            <a href="{{ route('orders.index') }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-blue-600 shadow-xs transition">
                <x-icon name="back" class="w-4 h-4" />
                <span>Kembali ke Daftar Order</span>
            </a>
        </div>

        <!-- Top Action & Status Banner -->
        <div
            class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-700">
                        No. Order: {{ $order->no_order ?? '-' }}
                    </span>
                    <span class="text-xs font-semibold px-2 py-0.5 rounded bg-blue-50 text-blue-700">
                        {{ $order->status_order }}
                    </span>
                </div>
                <h2 class="text-xl font-bold text-slate-800 mt-1.5">{{ $order->article_name }}</h2>
                <p class="text-sm text-slate-500">
                    Customer: <span class="font-medium text-slate-700">{{ $order->customer->name ?? '-' }}</span>
                    &bull;
                    Sales: <span class="font-medium text-slate-700">{{ $order->sales->name ?? '-' }}</span>
                </p>
            </div>

            <div class="flex items-center gap-4">
                <div class="text-right">
                    <p class="text-xs text-slate-400 uppercase font-semibold">Status Proses (AV / BF)</p>
                    <p class="text-lg font-bold text-blue-700">{{ $order->current_status }}</p>
                </div>
                <div class="px-4 py-2 rounded-xl bg-slate-900 text-white text-center">
                    <p class="text-[10px] uppercase text-slate-400">Skor (BE)</p>
                    <p class="text-xl font-bold">{{ $order->total_score }}</p>
                </div>
            </div>
        </div>

        @if ($order->naskahGravure)
            <div
                class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="text-sm text-emerald-800">
                    <strong>Asal Naskah Gravure:</strong> Job AW
                    <span
                        class="font-semibold">{{ $order->naskahGravure->no_job_aw ?? '#' . $order->naskah_gravure_id }}</span>.
                    Mengubah kolom <strong>C–I</strong> atau <strong>Black Print</strong> di sini akan otomatis mengupdate data
                    di Naskah Gravure.
                </div>
                <a href="{{ route('naskah.edit', $order->naskahGravure) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shrink-0 transition">
                    <span>Lihat Naskah Asal</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
            </div>
        @endif

        <!-- Panel Transparansi Scoring AY - BF -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-xs font-bold uppercase text-slate-500 mb-3">Rincian Sistem Scoring Otomatis (Kolom AY – BF)</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2 text-center text-xs">
                @php
                    $scoreItems = [
                        ['label' => 'AY: Selesai BP', 'val' => $score->score_bp ?? 0],
                        ['label' => 'AZ: Tool Link', 'val' => $score->score_tool_link ?? 0],
                        ['label' => 'BA: Proses SO', 'val' => $score->score_so ?? 0],
                        ['label' => 'BB: MDG', 'val' => $score->score_mdg ?? 0],
                        ['label' => 'BC: Cylinder', 'val' => $score->score_cylinder ?? 0],
                        ['label' => 'BD: Siap Cetak', 'val' => $score->score_siap_cetak ?? 0],
                    ];
                @endphp
                @foreach ($scoreItems as $item)
                    <div
                        class="p-2.5 rounded-lg border {{ $item['val'] > 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-400' }}">
                        <div class="font-medium truncate">{{ $item['label'] }}</div>
                        <div class="text-base font-bold mt-0.5">+{{ $item['val'] }}</div>
                    </div>
                @endforeach
                <div class="p-2.5 rounded-lg border bg-blue-50 border-blue-200 text-blue-800">
                    <div class="font-semibold">BE: Jumlah Skor</div>
                    <div class="text-base font-bold mt-0.5">{{ $order->total_score }}</div>
                </div>
            </div>
        </div>

        @if (!$hasAnyEditPermission)
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm">
                Anda sedang berada dalam <strong>Mode Baca Saja (Read-Only)</strong>. Hubungi Administrator jika Anda memerlukan
                izin input pada salah satu section.
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('orders.update', $order) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- ======================================================= -->
            <!-- SECTION 1: ORDER_INFO                                   -->
            <!-- ======================================================= -->
            @if ($user->canViewSection('ORDER_INFO'))
                @php $canEdit1 = $user->canEditSection('ORDER_INFO'); @endphp
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="font-bold text-slate-800 text-sm">Section 1: Data Order & Komersial</h3>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $canEdit1 ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-600' }}">
                            {{ $canEdit1 ? 'Dapat Diedit' : 'Terkunci (Read-Only)' }}
                        </span>
                    </div>
                    <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">No. Order (SPK)</label>
                            <input type="text" name="no_order" value="{{ old('no_order', $order->no_order) }}"
                                @disabled(!$canEdit1)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Article / Nama Produk</label>
                            <input type="text" name="article_name" value="{{ old('article_name', $order->article_name) }}"
                                @disabled(!$canEdit1)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Customer</label>
                            <select name="customer_id" @disabled(!$canEdit1)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                                @foreach ($customers as $cust)
                                    <option value="{{ $cust->id }}" @selected((string) old('customer_id', $order->customer_id) === (string) $cust->id)>
                                        {{ $cust->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Sales PIC</label>
                            <select name="sales_id" @disabled(!$canEdit1)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                                <option value="">-- Pilih Sales --</option>
                                @foreach ($salesList as $sales)
                                    <option value="{{ $sales->id }}" @selected((string) old('sales_id', $order->sales_id) === (string) $sales->id)>
                                        {{ $sales->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Status Order</label>
                            <select name="status_order" @disabled(!$canEdit1)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                                <option value="NEW" @selected(old('status_order', $order->status_order) === 'NEW')>NEW</option>
                                <option value="CHANGE" @selected(old('status_order', $order->status_order) === 'CHANGE')>CHANGE
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">ACC</label>
                            <select name="acc_type" @disabled(!$canEdit1)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                                <option value="">-- Pilih --</option>
                                <option value="SLS" @selected(old('acc_type', $order->acc_type) === 'SLS')>SLS</option>
                                <option value="CUST" @selected(old('acc_type', $order->acc_type) === 'CUST')>CUST</option>
                                <option value="GRV" @selected(old('acc_type', $order->acc_type) === 'GRV')>GRV</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">No. Register MDG (Kolom E)</label>
                            <input type="text" name="no_register_mdg"
                                value="{{ old('no_register_mdg', $order->no_register_mdg) }}"
                                placeholder="Contoh: 16-00690 atau 31968" @disabled(!$canEdit1)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Kode Profil Gravure (Kolom H)</label>
                            <input type="text" name="kode_profil_gravure" list="gravure-profiles"
                                value="{{ old('kode_profil_gravure', $order->kode_profil_gravure) }}"
                                placeholder="Contoh: G-00A" @disabled(!$canEdit1)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                            <datalist id="gravure-profiles">
                                @foreach ($gravureProfiles as $prof)
                                    <option value="{{ $prof }}">
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Target Tanggal Printing</label>
                            <input type="date" name="target_printing_date"
                                value="{{ old('target_printing_date', $order->target_printing_date?->format('Y-m-d')) }}"
                                @disabled(!$canEdit1)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Keterangan (KET)</label>
                            <input type="text" name="notes" value="{{ old('notes', $order->notes) }}" @disabled(!$canEdit1)
                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100 disabled:text-slate-500">
                        </div>
                    </div>
                </div>
            @endif

            <!-- ======================================================= -->
            <!-- SECTION 2: CYLINDER_SPECS & MATRIX 1-9                  -->
            <!-- ======================================================= -->
            @if ($user->canViewSection('CYLINDER_SPECS'))
                @php $canEdit2 = $user->canEditSection('CYLINDER_SPECS'); @endphp
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden" x-data="{
                                                     flags: @js($initialCylinders),
                                                     get totalProses() {
                                                         return Object.values(this.flags).filter(Boolean).length;
                                                     }
                                                 }">
                    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="font-bold text-slate-800 text-sm">Section 2: Spesifikasi Silinder & Matrix Warna (1–9)</h3>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $canEdit2 ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-600' }}">
                            {{ $canEdit2 ? 'Dapat Diedit' : 'Terkunci (Read-Only)' }}
                        </span>
                    </div>
                    <div class="p-5 space-y-5">
                        <div class="grid grid-cols-2 md:grid-cols-6 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Lebar Material (mm)</label>
                                <input type="number" step="0.01" name="lebar_material"
                                    value="{{ old('lebar_material', $order->lebar_material) }}" @disabled(!$canEdit2)
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Width (mm)</label>
                                <input type="number" step="0.01" name="width" value="{{ old('width', $order->width) }}"
                                    @disabled(!$canEdit2)
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Circum (mm)</label>
                                <input type="number" step="0.01" name="circum" value="{{ old('circum', $order->circum) }}"
                                    @disabled(!$canEdit2)
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Pitch (mm)</label>
                                <input type="number" step="0.01" name="pitch" value="{{ old('pitch', $order->pitch) }}"
                                    @disabled(!$canEdit2)
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Total Color (Kolom N)</label>
                                <input type="number" min="0" max="9" name="total_color"
                                    value="{{ old('total_color', $order->total_color) }}" @disabled(!$canEdit2)
                                    class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-blue-700 mb-1">Color Proses (Kolom O)</label>
                                <div class="px-3 py-2 text-sm font-bold rounded-lg bg-blue-50 border border-blue-200 text-blue-700 text-center"
                                    x-text="totalProses + ' Silinder'"></div>
                            </div>

                            @if (!$order->is_cylinder_matrix_updated && $order->color_proses > 0)
                                <p class="text-[10px] text-amber-600 mt-1 text-center">
                                    Bawaan Naskah: {{ $order->color_proses }} (berubah setelah matrix diisi)
                                </p>
                            @endif
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-slate-600 mb-2">
                                Matrix Silinder 1 s/d 9 (Centang silinder yang wajib dibuat baru / di-engrave ulang):
                            </p>
                            <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-9 gap-2.5">
                                @for ($i = 1; $i <= 9; $i++)
                                    @php $cyl = $cylinders[$i] ?? null; @endphp
                                    <div class="p-2.5 rounded-lg border text-center transition"
                                        :class="flags[{{ $i }}] ? 'bg-blue-50 border-blue-300' : 'bg-slate-50 border-slate-200'">
                                        <label
                                            class="flex flex-col items-center gap-1.5 {{ $canEdit2 ? 'cursor-pointer' : 'cursor-not-allowed' }}">
                                            <span class="text-xs font-bold text-slate-700">Cyl #{{ $i }}</span>
                                            <input type="checkbox" name="cylinders[{{ $i }}][is_processed]" value="1"
                                                x-model="flags[{{ $i }}]" @disabled(!$canEdit2)
                                                class="w-4 h-4 rounded text-blue-600 border-slate-300">
                                            <span class="text-[11px] font-medium"
                                                :class="flags[{{ $i }}] ? 'text-blue-700' : 'text-slate-400'"
                                                x-text="flags[{{ $i }}] ? 'Proses (1)' : 'Lama (0)'"></span>
                                        </label>
                                        <input type="text" name="cylinders[{{ $i }}][color_name]"
                                            value="{{ old("cylinders.{$i}.color_name", $cyl->color_name ?? '') }}"
                                            placeholder="Warna" @disabled(!$canEdit2)
                                            class="mt-2 w-full px-1.5 py-1 text-[11px] text-center rounded border border-slate-200 bg-white disabled:bg-slate-100">
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- ======================================================= -->
            <!-- SECTION 3 s/d 7: WORKFLOW STAGES                        -->
            <!-- ======================================================= -->
            @php
                $workflowSections = [
                    ['code' => 'BLACK_PRINT', 'stage' => 'BLACK_PRINT', 'title' => 'Section 3: Black Print & Chromalin (Kolom AA–AD)'],
                    ['code' => 'TOOL_LINK', 'stage' => 'TOOL_LINK', 'title' => 'Section 4: Proses Tool Link (Kolom AE–AH)'],
                    ['code' => 'SO_DOCUMENT', 'stage' => 'SO_DOCUMENT', 'title' => 'Section 5: Dokumen Pendukung SO / RFQ (Kolom AI–AL)'],
                    ['code' => 'MDG_PROCESS', 'stage' => 'MDG', 'title' => 'Section 6: Master Data Gravure / MDG (Kolom E, H, AM–AP)'],
                    ['code' => 'CYLINDER_MAKING', 'stage' => 'CYLINDER_MAKING', 'title' => 'Section 7: Cylinder Making & Finishing (Kolom AQ–AT)'],
                ];
            @endphp

            @foreach ($workflowSections as $sec)
                @if ($user->canViewSection($sec['code']))
                    @php
                        $canEditSec = $user->canEditSection($sec['code']);
                        $stageType = $sec['stage'];
                        $log = $logs[$stageType] ?? null;
                    @endphp
                    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                            <div>
                                <h3 class="font-bold text-slate-800 text-sm">{{ $sec['title'] }}</h3>
                                @if ($log && $log->updater)
                                    <p class="text-[11px] text-slate-400">
                                        Update terakhir oleh: {{ $log->updater->name }} ({{ $log->updated_at?->format('d M Y H:i') }})
                                    </p>
                                @endif
                            </div>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $canEditSec ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-600' }}">
                                {{ $canEditSec ? 'Dapat Diedit' : 'Terkunci (Read-Only)' }}
                            </span>
                        </div>

                        <div class="p-5 space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">Date In</label>
                                    <input type="date" name="stages[{{ $stageType }}][date_in]"
                                        value="{{ old("stages.{$stageType}.date_in", $log?->date_in?->format('Y-m-d')) }}"
                                        @disabled(!$canEditSec)
                                        class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">Date Out</label>
                                    <input type="date" name="stages[{{ $stageType }}][date_out]"
                                        value="{{ old("stages.{$stageType}.date_out", $log?->date_out?->format('Y-m-d')) }}"
                                        @disabled(!$canEditSec)
                                        class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                                </div>
                                <div>
                                    @if ($sec['code'] === 'CYLINDER_MAKING')
                                        <label class="block text-xs font-semibold text-slate-600 mb-1">Target Cetak H-2 (Kolom
                                            AS)</label>
                                        <div
                                            class="px-3 py-2 text-sm font-semibold rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                                            @if ($log && $log->target_h2_days !== null)
                                                {{ $log->target_h2_days }} hari
                                                <span class="text-xs font-normal text-slate-500">
                                                    ({{ $log->target_h2_days <= -2 ? 'Aman <= H-2' : 'Mendekati / Lewat H-2' }})
                                                </span>
                                            @else
                                                -
                                            @endif
                                        </div>
                                    @else
                                        <label class="block text-xs font-semibold text-slate-600 mb-1">Durasi Proses</label>
                                        <div
                                            class="px-3 py-2 text-sm font-semibold rounded-lg bg-slate-50 border border-slate-200 text-slate-700">
                                            {{ $log && $log->duration_days !== null ? $log->duration_days . ' hari' : '-' }}
                                        </div>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">Remark</label>
                                    <input type="text" name="stages[{{ $stageType }}][remark]"
                                        value="{{ old("stages.{$stageType}.remark", $log?->remark) }}"
                                        placeholder="Catatan tahapan..." @disabled(!$canEditSec)
                                        class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 disabled:bg-slate-100">
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach

            @if ($hasAnyEditPermission)
                <div
                    class="sticky bottom-4 bg-white/95 backdrop-blur border border-slate-200 rounded-xl p-4 shadow-lg flex items-center justify-between">
                    <p class="text-xs text-slate-500">
                        Hanya seksi dengan status <strong>Dapat Diedit</strong> yang akan diproses saat menyimpan.
                    </p>
                    <div class="flex gap-3">
                        <a href="{{ route('orders.index') }}"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium">
                            <x-icon name="close" class="w-4 h-4" />
                            Batal
                        </a>
                        <button type="submit"
                            class="inline-flex items-center gap-1.5 px-6 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                            <x-icon name="check" class="w-4 h-4" />
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            @endif
        </form>

    </div>
@endsection