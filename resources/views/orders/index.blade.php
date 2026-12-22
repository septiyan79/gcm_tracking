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
                || request()->filled('source')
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
            <div
                class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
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
                            <x-icon name="reset" class="w-3.5 h-3.5" />
                            <span>Reset Filter</span>
                        </a>
                    @endif

                    <a href="{{ route('orders.export', request()->query()) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 transition">
                        <x-icon name="download" class="w-4 h-4" />
                        <span>Export Excel</span>
                    </a>

                    @if (auth()->user()->canEditSection('ORDER_INFO'))
                        <button type="button" @click="$refs.createOrderDialog.showModal()"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-xs transition cursor-pointer">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Tambah Order Baru</span>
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
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z" />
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
                            class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold rounded-lg shadow-xs transition cursor-pointer">
                            <x-icon name="search" class="w-4 h-4" />
                            <span>Cari</span>
                        </button>
                    </div>
                </div>

                <!-- Quick Status Pills -->
                <div class="pt-3 border-t border-slate-100 flex items-center gap-1.5 flex-wrap">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mr-1.5">Status:</span>

                    <a href="{{ route('orders.index', request()->except('status', 'page')) }}"
                        class="px-3 py-1 rounded-full text-xs font-semibold transition {{ !request('status') ? 'bg-slate-500 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Semua
                    </a>

                    @foreach ($statuses as $st)
                        <a href="{{ route('orders.index', array_merge(request()->except('page'), ['status' => $st])) }}"
                            class="px-3 py-1 rounded-full text-xs font-semibold transition {{ request('status') === $st ? 'bg-slate-500 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            {{ $st }}
                        </a>
                    @endforeach

                    <span class="mx-2 text-slate-300">|</span>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mr-1">Sumber:</span>
                    <a href="{{ route('orders.index', request()->except('source', 'page')) }}"
                        class="px-2.5 py-1 rounded-full text-xs font-semibold transition {{ !request('source') ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Semua
                    </a>
                    <a href="{{ route('orders.index', array_merge(request()->except('page'), ['source' => 'naskah'])) }}"
                        class="px-2.5 py-1 rounded-full text-xs font-semibold transition {{ request('source') === 'naskah' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Dari Naskah
                    </a>
                    <a href="{{ route('orders.index', array_merge(request()->except('page'), ['source' => 'manual'])) }}"
                        class="px-2.5 py-1 rounded-full text-xs font-semibold transition {{ request('source') === 'manual' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Manual
                    </a>
                </div>
            </form>
        </div>

        <!-- Tabel Order -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-500 text-slate-100 text-xs uppercase border-b border-slate-200">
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

                                    <div class="mt-1">
                                        @if ($order->naskahGravure)
                                            <a href="{{ route('naskah.edit', $order->naskahGravure) }}"
                                                class="inline-flex items-center px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-semibold hover:bg-emerald-100">
                                                Naskah: {{ $order->naskahGravure->no_job_aw ?? '#' . $order->naskah_gravure_id }}
                                            </a>
                                        @else
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-semibold">
                                                Input Manual
                                            </span>
                                        @endif
                                    </div>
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
                                    <a href="{{ route('orders.edit', $order) }}"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition">
                                        <x-icon name="edit" class="w-3.5 h-3.5" />
                                        <span>Detail / Input</span>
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

        <!-- Modal Popup Multiple Input Order Baru -->
        @if (auth()->user()->canEditSection('ORDER_INFO'))
            @php
                $oldOrders = old('orders', [
                    [
                        'no_order' => '',
                        'article_name' => '',
                        'customer_id' => '',
                        'sales_id' => '',
                        'status_order' => 'NEW',
                        'acc_type' => '',
                        'target_printing_date' => '',
                        'notes' => '',
                        'no_register_mdg' => '',
                        'kode_profil_gravure' => '',
                    ]
                ]);
                $oldOrders = collect(array_values($oldOrders))->map(function ($row, $idx) {
                    return [
                        '_key' => 'init-' . $idx . '-' . uniqid(),
                        'no_order' => $row['no_order'] ?? '',
                        'article_name' => $row['article_name'] ?? '',
                        'customer_id' => (string) ($row['customer_id'] ?? ''),
                        'sales_id' => (string) ($row['sales_id'] ?? ''),
                        'status_order' => $row['status_order'] ?? 'NEW',
                        'acc_type' => $row['acc_type'] ?? '',
                        'target_printing_date' => $row['target_printing_date'] ?? '',
                        'notes' => $row['notes'] ?? '',
                        'no_register_mdg' => $row['no_register_mdg'] ?? '',
                        'kode_profil_gravure' => $row['kode_profil_gravure'] ?? '',
                    ];
                })->values();
            @endphp

            <dialog x-ref="createOrderDialog" @click="if ($event.target === $el) $el.close()"
                class="m-auto w-full max-w-6xl rounded-2xl border border-slate-200 bg-transparent p-0 shadow-2xl backdrop:bg-slate-900/60 backdrop:backdrop-blur-xs">
                <div class="bg-white rounded-2xl overflow-hidden max-h-[90vh] flex flex-col" x-data="{
                                                                                                                         rows: @js($oldOrders),
                                                                                                                         newRow() {
                                                                                                                             return {
                                                                                                                                 _key: 'row-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7),
                                                                                                                                 no_order: '',
                                                                                                                                 article_name: '',
                                                                                                                                 customer_id: '',
                                                                                                                                 sales_id: '',
                                                                                                                                 status_order: 'NEW',
                                                                                                                                 acc_type: '',
                                                                                                                                 target_printing_date: '',
                                                                                                                                 notes: '',
                                                                                                                                 no_register_mdg: '',
                                                                                                                                 kode_profil_gravure: '',
                                                                                                                             };
                                                                                                                         },
                                                                                                                         addRow() {
                                                                                                                             this.rows.push(this.newRow());
                                                                                                                         },
                                                                                                                         duplicateRow(index) {
                                                                                                                             const src = this.rows[index];
                                                                                                                             this.rows.splice(index + 1, 0, {
                                                                                                                                 _key: 'row-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7),
                                                                                                                                 no_order: src.no_order,
                                                                                                                                 article_name: src.article_name,
                                                                                                                                 customer_id: src.customer_id,
                                                                                                                                 sales_id: src.sales_id,
                                                                                                                                 status_order: src.status_order,
                                                                                                                                 acc_type: src.acc_type,
                                                                                                                                 target_printing_date: src.target_printing_date,
                                                                                                                                 notes: src.notes,
                                                                                                                                 no_register_mdg: src.no_register_mdg,
                                                                                                                                 kode_profil_gravure: src.kode_profil_gravure,
                                                                                                                             });
                                                                                                                         },
                                                                                                                         removeRow(index) {
                                                                                                                             if (this.rows.length > 1) {
                                                                                                                                 this.rows.splice(index, 1);
                                                                                                                             }
                                                                                                                         }
                                                                                                                     }">

                    <!-- Header Modal -->
                    <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between shrink-0">
                        <div>
                            <h3 class="text-base font-bold text-slate-800">Tambah Order Baru (Single / Multiple Input)</h3>
                            <p class="text-xs text-slate-500">Gunakan tombol <strong>+ Tambah Baris</strong> atau
                                <strong>Duplikat</strong> untuk menginput banyak order sekaligus
                            </p>
                        </div>
                        <button type="button" @click="$refs.createOrderDialog.close()" aria-label="Tutup modal"
                            class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition cursor-pointer">
                            ✕
                        </button>
                    </div>

                    <!-- Body Form -->
                    <form method="POST" action="{{ route('orders.store') }}" class="flex-1 flex flex-col overflow-hidden">
                        @csrf

                        <div class="p-6 space-y-4 overflow-y-auto flex-1">
                            @if ($errors->any())
                                <div class="p-3.5 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">
                                    <ul class="list-disc list-inside space-y-1">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <datalist id="modal-gravure-profiles">
                                @foreach ($gravureProfiles as $prof)
                                    <option value="{{ $prof }}">
                                @endforeach
                            </datalist>

                            <template x-for="(row, index) in rows" :key="row._key">
                                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                                    <!-- Header per Baris -->
                                    <div class="flex items-center justify-between border-b border-slate-200/80 pb-2">
                                        <span class="text-xs font-bold text-slate-700">
                                            Order #<span x-text="index + 1"></span>
                                        </span>
                                        <div class="flex items-center gap-2">
                                            <button type="button" @click="duplicateRow(index)"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition cursor-pointer">
                                                <x-icon name="copy" class="w-3.5 h-3.5" />
                                                Duplikat Baris
                                            </button>
                                            <button type="button" @click="removeRow(index)" x-show="rows.length > 1"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold transition cursor-pointer">
                                                <x-icon name="trash" class="w-3.5 h-3.5" />
                                                Hapus
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Grid Input per Baris -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                                        <div class="lg:col-span-2">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Order</label>
                                            <input type="text" :name="'orders[' + index + '][no_order]'" x-model="row.no_order"
                                                placeholder="185340"
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>

                                        <div class="lg:col-span-4">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                                                Nama Article <span class="text-red-500">*</span>
                                            </label>
                                            <input type="text" :name="'orders[' + index + '][article_name]'"
                                                x-model="row.article_name" required placeholder="Nama produk / kemasan..."
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>

                                        <div class="lg:col-span-3">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                                                Customer <span class="text-red-500">*</span>
                                            </label>
                                            <select :name="'orders[' + index + '][customer_id]'" x-model="row.customer_id"
                                                required
                                                class="w-full px-2.5 py-1.5 text-sm rounded-lg bg-white border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                                <option value="">-- Pilih Customer --</option>
                                                @foreach ($customers as $cust)
                                                    <option value="{{ $cust->id }}">{{ $cust->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="lg:col-span-3">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Sales PIC</label>
                                            <select :name="'orders[' + index + '][sales_id]'" x-model="row.sales_id"
                                                class="w-full px-2.5 py-1.5 text-sm rounded-lg bg-white border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                                <option value="">-- Pilih Sales --</option>
                                                @foreach ($salesList as $sales)
                                                    <option value="{{ $sales->id }}">{{ $sales->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="lg:col-span-2">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                                                Status Order <span class="text-red-500">*</span>
                                            </label>
                                            <select :name="'orders[' + index + '][status_order]'" x-model="row.status_order"
                                                required
                                                class="w-full px-2.5 py-1.5 text-sm rounded-lg bg-white border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                                <option value="NEW">NEW</option>
                                                <option value="CHANGE">CHANGE</option>
                                            </select>
                                        </div>

                                        <div class="lg:col-span-2">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">ACC</label>
                                            <select :name="'orders[' + index + '][acc_type]'" x-model="row.acc_type"
                                                class="w-full px-2.5 py-1.5 text-sm rounded-lg bg-white border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                                <option value="">-- Pilih --</option>
                                                <option value="SLS">SLS</option>
                                                <option value="CUST">CUST</option>
                                                <option value="GRV">GRV</option>
                                            </select>
                                        </div>

                                        <div class="lg:col-span-3">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tgl
                                                Printing</label>
                                            <input type="date" :name="'orders[' + index + '][target_printing_date]'"
                                                x-model="row.target_printing_date"
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>

                                        <div class="lg:col-span-5">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Keterangan
                                                (KET)</label>
                                            <input type="text" :name="'orders[' + index + '][notes]'" x-model="row.notes"
                                                placeholder="Misal: JOIN MDG 27651"
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                                        <div class="lg:col-span-6">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Register
                                                MDG</label>
                                            <input type="text" :name="'orders[' + index + '][no_register_mdg]'"
                                                x-model="row.no_register_mdg" placeholder="16-00690"
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>

                                        <div class="lg:col-span-6">
                                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kode
                                                Gravure</label>
                                            <input type="text" :name="'orders[' + index + '][kode_profil_gravure]'"
                                                x-model="row.kode_profil_gravure" list="modal-gravure-profiles"
                                                placeholder="G-00A"
                                                class="w-full px-3 py-1.5 text-sm rounded-lg bg-white border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <div>
                                <button type="button" @click="addRow()"
                                    class="inline-flex items-center justify-center gap-1.5 w-full py-2.5 rounded-xl border-2 border-dashed border-slate-300 hover:border-blue-400 hover:bg-blue-50/40 text-sm font-semibold text-slate-600 hover:text-blue-700 transition cursor-pointer">
                                    <x-icon name="plus-circle" class="w-4 h-4" />
                                    Tambah Baris Order Baru
                                </button>
                            </div>
                        </div>

                        <!-- Footer Modal -->
                        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between shrink-0">
                            <p class="text-xs text-slate-500">
                                Total: <span class="font-bold text-slate-800" x-text="rows.length"></span> order akan disimpan
                            </p>
                            <div class="flex items-center gap-3">
                                <button type="button" @click="$refs.createOrderDialog.close()"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-sm font-medium cursor-pointer">
                                    <x-icon name="close" class="w-4 h-4" />
                                    Batal
                                </button>
                                <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                                    <x-icon name="check" class="w-4 h-4" />
                                    Simpan Semua (<span x-text="rows.length"></span>)
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </dialog>
        @endif

    </div>
@endsection