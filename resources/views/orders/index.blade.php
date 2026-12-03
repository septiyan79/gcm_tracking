@extends('layouts.app')

@section('title', 'Daftar Order GCM - GCM Tracking')
@section('header', 'Daftar Order GCM Printing')

@section('content')
    <div class="space-y-5" x-data x-init="@if ($errors->any()) $nextTick(() => $refs.createOrderDialog.showModal()) @endif">

        <!-- Toolbar Atas & Filter Modern -->
        @php
            $hasActiveFilter = request()->filled('search')
                || request()->filled('month')
                || request()->filled('status')
                || request()->filled('customer_id')
                || request()->filled('sales_id');

            $selectedMonthLabel = null;
            if (request()->filled('month')) {
                try {
                    $selectedMonthLabel = \Carbon\Carbon::createFromFormat('Y-m', request('month'))->translatedFormat('F Y');
                } catch (\Throwable $e) {
                    $selectedMonthLabel = null;
                }
            }
        @endphp

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <!-- Header Bar: Info & Tombol Tambah -->
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Filter & Pencarian Order</h2>
                    <p class="text-xs text-slate-500">
                        Menampilkan <span class="font-semibold text-slate-700">{{ $orders->total() }}</span> order
                        @if ($selectedMonthLabel)
                            &bull; Bulan <span class="font-semibold text-blue-600">{{ $selectedMonthLabel }}</span>
                        @endif
                    </p>
                </div>

                <div class="flex items-center gap-2.5">
                    @if ($hasActiveFilter)
                        <a href="{{ route('orders.index') }}"
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
                            Reset Filter
                        </a>
                    @endif

                    @if (auth()->user()->canEditSection('ORDER_INFO'))
                        <button type="button" @click="$refs.createOrderDialog.showModal()"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-xs transition cursor-pointer">
                            <span>+ Tambah Order Baru</span>
                        </button>
                    @endif
                </div>
            </div>

            <!-- Form Filter Input -->
            <form method="GET" action="{{ route('orders.index') }}" class="p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
                    <!-- Search -->
                    <div class="lg:col-span-4">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">
                            Cari Order
                        </label>
                        <div class="relative">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                                 fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z" />
                            </svg>
                            <input type="text" name="search" value="{{ request('search') }}"
                                placeholder="Article, No. Order, atau No. MDG..."
                                class="w-full pl-9 pr-3.5 py-2 text-sm rounded-lg bg-slate-50 border border-slate-200 text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition">
                        </div>
                    </div>

                    <!-- Filter Bulan (Created Date) -->
                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">
                            Bulan Dibuat
                        </label>
                        <input type="month" name="month" value="{{ request('month') }}"
                            class="w-full px-3 py-2 text-sm rounded-lg bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition">
                    </div>

                    <!-- Customer -->
                    <div class="lg:col-span-3">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">
                            Customer
                        </label>
                        <select name="customer_id"
                            class="w-full px-3 py-2 text-sm rounded-lg bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition">
                            <option value="">Semua Customer</option>
                            @foreach ($customers as $cust)
                                <option value="{{ $cust->id }}" @selected((string) request('customer_id') === (string) $cust->id)>
                                    {{ $cust->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Sales PIC -->
                    <div class="lg:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">
                            Sales PIC
                        </label>
                        <select name="sales_id"
                            class="w-full px-3 py-2 text-sm rounded-lg bg-slate-50 border border-slate-200 text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition">
                            <option value="">Semua Sales</option>
                            @foreach ($salesList as $sales)
                                <option value="{{ $sales->id }}" @selected((string) request('sales_id') === (string) $sales->id)>
                                    {{ $sales->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <input type="hidden" name="status" value="{{ request('status') }}">

                    <!-- Submit -->
                    <div class="lg:col-span-1">
                        <button type="submit"
                            class="w-full px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold rounded-lg shadow-xs transition cursor-pointer">
                            Cari
                        </button>
                    </div>
                </div>

                <!-- Quick Status Pills -->
                <div class="pt-3 border-t border-slate-100 flex items-center gap-1.5 flex-wrap">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mr-1.5">Status:</span>

                    <a href="{{ route('orders.index', request()->except('status', 'page')) }}"
                       class="px-3 py-1 rounded-full text-xs font-semibold transition {{ !request('status') ? 'bg-slate-900 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Semua
                    </a>

                    @foreach ($statuses as $st)
                        <a href="{{ route('orders.index', array_merge(request()->except('page'), ['status' => $st])) }}"
                           class="px-3 py-1 rounded-full text-xs font-semibold transition {{ request('status') === $st ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            {{ $st }}
                        </a>
                    @endforeach
                </div>
            </form>
        </div>

        <!-- Tabel Order -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">No. Order</th>
                            <th class="px-4 py-3">Article</th>
                            <th class="px-4 py-3">Customer</th>
                            <th class="px-4 py-3">Sales</th>
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3 text-center">Warna (Proses/Total)</th>
                            <th class="px-4 py-3">Tgl Printing</th>
                            <th class="px-4 py-3">Status Proses</th>
                            <th class="px-4 py-3 text-center">Skor</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($orders as $order)
                            @php
                                $badgeClass = match ($order->current_status) {
                                    'SIAP CETAK' => 'bg-emerald-100 text-emerald-700',
                                    'PROSES CYLINDER' => 'bg-orange-100 text-orange-800',
                                    'PROSES MDG' => 'bg-cyan-100 text-cyan-800',
                                    'PROSES SO' => 'bg-amber-100 text-amber-800',
                                    'PROSES TOOL LINK' => 'bg-indigo-100 text-indigo-700',
                                    'BLACK PRINT' => 'bg-purple-100 text-purple-700',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                            @endphp
                            <tr class="odd:bg-white even:bg-gray-200 hover:bg-blue-100 transition-colors">
                                <td class="px-4 py-3 font-medium text-slate-700 whitespace-nowrap">
                                    {{ $order->no_order ?? '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-800">{{ $order->article_name }}</div>
                                    @if ($order->no_register_mdg || $order->kode_profil_gravure)
                                        <div class="text-xs text-slate-400">
                                            MDG: {{ $order->no_register_mdg ?? '-' }} &bull;
                                            {{ $order->kode_profil_gravure ?? '-' }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $order->customer->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $order->sales->name ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        class="px-2 py-0.5 rounded text-xs font-semibold {{ $order->status_order === 'NEW' ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $order->status_order }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    @php
                                        $cylMap = $order->cylinders->keyBy('color_index');
                                    @endphp
                                    <div class="inline-flex flex-col items-center gap-1">
                                        <div class="inline-flex items-center gap-1">
                                            @for ($i = 1; $i <= 9; $i++)
                                                @php
                                                    $cyl = $cylMap[$i] ?? null;
                                                    $isProcessed = (bool) ($cyl->is_processed ?? false);
                                                    $inTotalColor = $i <= (int) $order->total_color;

                                                    if ($isProcessed) {
                                                        $boxClass = 'bg-emerald-500 border-emerald-600 text-white shadow-2xs';
                                                    } elseif ($inTotalColor) {
                                                        $boxClass = 'bg-slate-100 border-emerald-600 text-emerald-600';
                                                    } else {
                                                        $boxClass = 'bg-slate-50 border-slate-200 text-slate-300';
                                                    }
                                                @endphp
                                                <span
                                                    title="Cylinder #{{ $i }}: {{ $isProcessed ? 'Proses (1)' : 'Tidak Proses (0)' }}{{ $cyl?->color_name ? ' - ' . $cyl->color_name : '' }}"
                                                    class="w-5 h-5 rounded border text-[10px] font-bold inline-flex items-center justify-center {{ $boxClass }}">
                                                    {{ $i }}
                                                </span>
                                            @endfor
                                        </div>
                                        <div class="text-[11px] text-slate-500 font-medium">
                                            <span class="text-emerald-600 font-bold">{{ $order->color_proses }}</span>
                                            / {{ $order->total_color }} warna
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-600 whitespace-nowrap">
                                    {{ $order->target_printing_date?->format('d M Y') ?? '-' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $badgeClass }}">
                                        {{ $order->current_status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-slate-700">
                                    {{ $order->total_score }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ Route::has('orders.edit') ? route('orders.edit', $order) : '#' }}"
                                        class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition">
                                        Detail / Input
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-4 py-8 text-center text-slate-400">
                                    Data order tidak ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="px-5 py-3 border-t border-slate-200 bg-slate-50">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Popup Tambah Order Baru -->
        @if (auth()->user()->canEditSection('ORDER_INFO'))
            <dialog x-ref="createOrderDialog" @click="if ($event.target === $el) $el.close()"
                class="m-auto w-full max-w-2xl rounded-2xl border border-slate-200 bg-transparent p-0 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-xs">
                <div class="bg-white rounded-2xl overflow-hidden">
                    <!-- Header Modal -->
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-800">Tambah Order Baru</h3>
                            <p class="text-xs text-slate-500">Section 1: Data Order & Komersial</p>
                        </div>
                        <button type="button" @click="$refs.createOrderDialog.close()" aria-label="Tutup modal"
                            class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition cursor-pointer">
                            ✕
                        </button>
                    </div>

                    <!-- Body Form -->
                    <form method="POST" action="{{ route('orders.store') }}" class="p-6 space-y-4">
                        @csrf

                        @if ($errors->any())
                            <div class="p-3.5 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">
                                <ul class="list-disc list-inside space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">No. Order (SPK)</label>
                                <input type="text" name="no_order" value="{{ old('no_order') }}" placeholder="Contoh: 185340"
                                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Order <span
                                        class="text-red-500">*</span></label>
                                <select name="status_order" required
                                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="NEW" @selected(old('status_order') === 'NEW')>NEW (Desain Baru)</option>
                                    <option value="CHANGE" @selected(old('status_order') === 'CHANGE')>CHANGE (Revisi / Ganti)
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Article / Produk <span
                                    class="text-red-500">*</span></label>
                            <input type="text" name="article_name" value="{{ old('article_name') }}" required autofocus
                                placeholder="Contoh: 80000243-10 Tolak Angin Madu"
                                class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Customer <span
                                        class="text-red-500">*</span></label>
                                <select name="customer_id" required
                                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">-- Pilih Customer --</option>
                                    @foreach ($customers as $cust)
                                        <option value="{{ $cust->id }}" @selected((string) old('customer_id') === (string) $cust->id)>
                                            {{ $cust->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Sales PIC</label>
                                <select name="sales_id"
                                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">-- Pilih Sales --</option>
                                    @foreach ($salesList as $sales)
                                        <option value="{{ $sales->id }}" @selected((string) old('sales_id') === (string) $sales->id)>
                                            {{ $sales->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Approval (ACC)</label>
                                <select name="acc_type"
                                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">-- Pilih ACC --</option>
                                    <option value="SLS" @selected(old('acc_type') === 'SLS')>SLS (Sales)</option>
                                    <option value="CUST" @selected(old('acc_type') === 'CUST')>CUST (Customer)</option>
                                    <option value="GRV" @selected(old('acc_type') === 'GRV')>GRV (Gravure)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Target Tanggal Printing</label>
                                <input type="date" name="target_printing_date" value="{{ old('target_printing_date') }}"
                                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan (KET)</label>
                            <textarea name="notes" rows="2" placeholder="Misal: JOIN MDG 27651"
                                class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('notes') }}</textarea>
                        </div>

                        <!-- Footer Modal -->
                        <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                            <button type="button" @click="$refs.createOrderDialog.close()"
                                class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium cursor-pointer">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                                Simpan Order Baru
                            </button>
                        </div>
                    </form>
                </div>
            </dialog>
        @endif

    </div>
@endsection