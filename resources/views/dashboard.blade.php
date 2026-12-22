@extends('layouts.app')

@section('title', 'Dashboard Rekapitulasi - GCM Tracking')
@section('header', 'Dashboard Rekapitulasi GCM Printing')

@section('content')
    <div class="space-y-6">

        <!-- 0. Ringkasan Modul Awal: Perputaran Naskah Gravure (Pre-GCM) -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-800">Ringkasan Perputaran Naskah (Pre-GCM)</h2>
                    <p class="text-xs text-slate-500">Status naskah sebelum otomatis masuk ke antrean produksi GCM Tracking
                    </p>
                </div>
                <a href="{{ route('naskah.index') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 hover:text-blue-700">
                    <span>Buka Daftar Naskah</span>
                    <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                </a>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
                    <p class="text-[11px] font-semibold uppercase text-slate-400">Total Naskah</p>
                    <p class="text-2xl font-bold text-slate-800 mt-1">{{ $totalNaskah }}</p>
                </div>
                <div class="rounded-xl bg-sky-50 border border-sky-200 p-4">
                    <p class="text-[11px] font-semibold uppercase text-sky-600">Artwork / BP Aktif</p>
                    <p class="text-2xl font-bold text-sky-700 mt-1">{{ $naskahActive }}</p>
                </div>
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4">
                    <p class="text-[11px] font-semibold uppercase text-emerald-600">Selesai BP (GCM)</p>
                    <p class="text-2xl font-bold text-emerald-700 mt-1">{{ $naskahSelesaiBp }}</p>
                </div>
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-4">
                    <p class="text-[11px] font-semibold uppercase text-rose-600">Cancelled</p>
                    <p class="text-2xl font-bold text-rose-700 mt-1">{{ $naskahCancelled }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 pt-1">
                @foreach ($naskahStats as $st)
                    <div class="space-y-1">
                        <div class="flex justify-between text-xs">
                            <span class="font-medium text-slate-700 truncate">{{ $st['label'] }}</span>
                            <span class="text-slate-500 font-semibold">{{ $st['total_jobs'] }}</span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full {{ $st['color'] }} rounded-full" style="width: {{ $st['percentage'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 1. Ringkasan KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase text-slate-400">Total Order</p>
                <p class="text-3xl font-bold text-slate-800 mt-1">{{ $totalOrders }}</p>
                <p class="text-xs text-slate-500 mt-1">Seluruh order terdaftar</p>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase text-emerald-600">Siap Cetak</p>
                <p class="text-3xl font-bold text-emerald-600 mt-1">{{ $readyOrders }}</p>
                <p class="text-xs text-slate-500 mt-1">
                    {{ $totalOrders > 0 ? round(($readyOrders / $totalOrders) * 100, 1) : 0 }}% dari total order
                </p>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase text-amber-600">Sedang Diproses</p>
                <p class="text-3xl font-bold text-amber-600 mt-1">{{ $inProgressOrders }}</p>
                <p class="text-xs text-slate-500 mt-1">Black Print s/d Cylinder Making</p>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase text-blue-600">Total Beban Silinder</p>
                <p class="text-3xl font-bold text-blue-600 mt-1">{{ $totalCylinders }}</p>
                <p class="text-xs text-slate-500 mt-1">Akumulasi Color Proses (Kolom O)</p>
            </div>
        </div>

        <!-- 2. Tabel Rekapitulasi Status (BH-BL) & Visual Bar -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Tabel Rekapitulasi Pencapaian Proses</h2>
                        <p class="text-xs text-slate-500">Rekap real-time status scoring AY-BF dan beban silinder per
                            tahapan</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                            <tr>
                                <th class="px-5 py-3">No</th>
                                <th class="px-5 py-3">Tahapan Proses</th>
                                <th class="px-5 py-3 text-right">Hasil (Order)</th>
                                <th class="px-5 py-3 text-right">%</th>
                                <th class="px-5 py-3 text-right">Jumlah Cylinder</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($rekapStats as $index => $row)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3 text-slate-500">{{ $index + 1 }}</td>
                                    <td class="px-5 py-3">
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $row['badge'] }}">
                                            {{ $row['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-right font-semibold text-slate-800">{{ $row['total_orders'] }}
                                    </td>
                                    <td class="px-5 py-3 text-right text-slate-600">{{ $row['percentage'] }}%</td>
                                    <td class="px-5 py-3 text-right font-semibold text-blue-600">{{ $row['total_cylinders'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-100 font-bold text-slate-800 border-t border-slate-200">
                            <tr>
                                <td class="px-5 py-3" colspan="2">JUMLAH TOTAL</td>
                                <td class="px-5 py-3 text-right">{{ $totalOrders }}</td>
                                <td class="px-5 py-3 text-right">100%</td>
                                <td class="px-5 py-3 text-right text-blue-700">{{ $totalCylinders }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Visual Distribusi Progres -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
                <h2 class="text-base font-bold text-slate-800 mb-1">Distribusi Order per Status</h2>
                <p class="text-xs text-slate-500 mb-5">Proporsi persentase pencapaian saat ini</p>

                <div class="space-y-4">
                    @foreach ($rekapStats as $row)
                        <div>
                            <div class="flex justify-between text-xs font-medium mb-1">
                                <span class="text-slate-700">{{ $row['label'] }}</span>
                                <span class="text-slate-500">{{ $row['total_orders'] }} ({{ $row['percentage'] }}%)</span>
                            </div>
                            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full {{ $row['color'] }} rounded-full transition-all duration-500"
                                    style="width: {{ $row['percentage'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- 3. Monitoring Target Printing Terdekat (Belum Siap Cetak) -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200">
                <h2 class="text-base font-bold text-slate-800">Prioritas Target Printing Terdekat (Belum Siap Cetak)</h2>
                <p class="text-xs text-slate-500">Daftar order aktif yang perlu dipantau agar memenuhi target H-2 sebelum
                    cetak</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">No. Order</th>
                            <th class="px-5 py-3">Article</th>
                            <th class="px-5 py-3">Customer</th>
                            <th class="px-5 py-3">Sales</th>
                            <th class="px-5 py-3">Status Proses</th>
                            <th class="px-5 py-3">Target Printing</th>
                            <th class="px-5 py-3 text-right">Sisa Hari</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($urgentOrders as $order)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $order->no_order ?? '-' }}</td>
                                <td class="px-5 py-3 font-semibold text-slate-800">{{ $order->article_name }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $order->customer->name ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $order->sales->name ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                        {{ $order->current_status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-slate-700">
                                    {{ $order->target_printing_date?->format('d M Y') ?? '-' }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold">
                                    @if ($order->days_to_print < 0)
                                        <span class="text-red-600">Terlewat {{ abs($order->days_to_print) }} hr</span>
                                    @elseif ($order->days_to_print <= 2)
                                        <span class="text-orange-600">H-{{ $order->days_to_print }} (Kritis)</span>
                                    @else
                                        <span class="text-slate-600">{{ $order->days_to_print }} hari</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-6 text-center text-slate-400">
                                    Tidak ada order aktif dengan target tanggal printing yang tertunda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
@endsection