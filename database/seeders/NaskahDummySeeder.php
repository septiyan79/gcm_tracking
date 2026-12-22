<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\NaskahGravure;
use App\Models\NaskahRevision;
use App\Models\Order;
use App\Models\OrderCylinder;
use App\Models\OrderWorkflowLog;
use App\Models\Sales;
use App\Models\User;
use App\Services\NaskahGcmSyncService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NaskahDummySeeder extends Seeder
{
    public function run(): void
    {
        $syncService = app(NaskahGcmSyncService::class);
        $admin = User::where('email', 'admin@dnp.local')->first() ?? User::first();
        $userId = $admin?->id;

        DB::transaction(function () use ($syncService, $userId) {
            // 1. Pastikan Master Customer & Sales dummy tersedia
            $customerNames = [
                'Nutrifood Indonesia',
                'Nestle Indonesia',
                'Unilever Indonesia',
                'Sido Muncul',
                'Lion Wings',
                'Kao Indonesia',
            ];
            $customers = [];
            foreach ($customerNames as $name) {
                $customers[$name] = Customer::firstOrCreate(['name' => $name]);
            }

            $salesNames = ['Bilal', 'Aulina', 'Aris', 'Zahra', 'Darmanto'];
            $salesMap = [];
            foreach ($salesNames as $name) {
                $salesMap[$name] = Sales::firstOrCreate(
                    ['name' => $name],
                    ['is_active' => true]
                );
            }

            $today = Carbon::today();
            $d = fn(int $offsetDays) => $today->copy()->addDays($offsetDays)->format('Y-m-d');

            // 2. Data Dummy Naskah mencakup semua skenario status
            $items = [
                // --- WAITING (2 job) ---
                [
                    'no_job_aw'      => 'AW-90001',
                    'article_name'   => 'DUMMY WAITING - KOPI SUSU 20G',
                    'customer'       => 'Nutrifood Indonesia',
                    'sales'          => 'Bilal',
                    'no_mdg'         => null,
                    'color_proses'   => 6,
                    'total_color'    => 6,
                    'status_order'   => 'NEW',
                    'proses_type'    => 'BC',
                    'referensi_mdg'  => null,
                    'keterangan'     => 'Menunggu brief final dari Sales',
                    'revisions'      => [],
                ],
                [
                    'no_job_aw'      => 'AW-90002',
                    'article_name'   => 'DUMMY WAITING - TEH HIJAU 15G',
                    'customer'       => 'Sido Muncul',
                    'sales'          => 'Aris',
                    'no_mdg'         => 'MDG-D002',
                    'color_proses'   => 2,
                    'total_color'    => 7,
                    'status_order'   => 'CHANGE',
                    'proses_type'    => 'BM',
                    'referensi_mdg'  => '24501',
                    'keterangan'     => 'Perubahan teks komposisi belakang',
                    'revisions'      => [],
                ],

                // --- PROSES ARTWORK (3 job: tanpa koreksi, K1-K3, dan K1-K8) ---
                [
                    'no_job_aw'       => 'AW-90003',
                    'article_name'    => 'DUMMY ARTWORK - SNACK COKLAT 40G',
                    'customer'        => 'Nestle Indonesia',
                    'sales'           => 'Aulina',
                    'no_mdg'          => null,
                    'color_proses'    => 7,
                    'total_color'     => 7,
                    'status_order'    => 'NEW',
                    'proses_type'     => 'BC',
                    'artwork_date_in' => $d(-10),
                    'artwork_date_out'=> $d(-8),
                    'artwork_remark'  => 'DESAIN BARU',
                    'revisions'       => [],
                ],
                [
                    'no_job_aw'       => 'AW-90004',
                    'article_name'    => 'DUMMY KOREKSI K3 - SABUN CAIR 400ML',
                    'customer'        => 'Lion Wings',
                    'sales'           => 'Darmanto',
                    'no_mdg'          => 'MDG-D004',
                    'color_proses'    => 3,
                    'total_color'     => 8,
                    'status_order'    => 'CHANGE',
                    'proses_type'     => 'BC',
                    'referensi_mdg'   => '29811',
                    'artwork_date_in' => $d(-14),
                    'artwork_date_out'=> $d(-12),
                    'artwork_remark'  => 'TEKS FRONT & BACK',
                    'koreksi_remark'  => 'Revisi logo halal dan barcode',
                    'revisions'       => [
                        ['in' => $d(-11), 'out' => $d(-10), 'remark' => 'Perbaikan font'],
                        ['in' => $d(-9),  'out' => $d(-8),  'remark' => 'Adjust warna teks'],
                        ['in' => $d(-5),  'out' => null,    'remark' => 'Menunggu ACC sales'],
                    ],
                ],
                [
                    'no_job_aw'       => 'AW-90005',
                    'article_name'    => 'DUMMY KOREKSI K8 - SHAMPO HERBAL 250ML',
                    'customer'        => 'Unilever Indonesia',
                    'sales'           => 'Zahra',
                    'no_mdg'          => 'MDG-D005',
                    'color_proses'    => 5,
                    'total_color'     => 8,
                    'status_order'    => 'CHANGE',
                    'proses_type'     => 'BM',
                    'referensi_mdg'   => '30120',
                    'artwork_date_in' => $d(-30),
                    'artwork_date_out'=> $d(-28),
                    'artwork_remark'  => 'NEW DESIGN & CHG ZIPPER',
                    'koreksi_remark'  => 'Contoh revisi > 5 putaran (K1-K8)',
                    'revisions'       => collect(range(1, 8))->map(fn($n) => [
                        'in'     => $d(-27 + ($n * 2)),
                        'out'    => $n < 8 ? $d(-26 + ($n * 2)) : null,
                        'remark' => "Revisi putaran ke-{$n}",
                    ])->all(),
                ],

                // --- BP - CROMALIN (2 job: belum masuk GCM) ---
                [
                    'no_job_aw'       => 'AW-90006',
                    'article_name'    => 'DUMMY BP PROSES - DETERJEN 800G',
                    'customer'        => 'Kao Indonesia',
                    'sales'           => 'Bilal',
                    'no_mdg'          => null,
                    'color_proses'    => 6,
                    'total_color'     => 6,
                    'status_order'    => 'NEW',
                    'proses_type'     => 'BC',
                    'artwork_date_in' => $d(-12),
                    'artwork_date_out'=> $d(-10),
                    'artwork_remark'  => 'DESAIN',
                    'bp_date_in'      => $d(-2),
                    'bp_date_out'     => null,
                    'bp_remark'       => 'BP & EPSON',
                    'revisions'       => [
                        ['in' => $d(-8), 'out' => $d(-7), 'remark' => 'Adjust ukuran'],
                    ],
                ],
                [
                    'no_job_aw'       => 'AW-90007',
                    'article_name'    => 'DUMMY BP PROSES - JAMU TOLAK 15ML',
                    'customer'        => 'Sido Muncul',
                    'sales'           => 'Aris',
                    'no_mdg'          => 'MDG-D007',
                    'color_proses'    => 2,
                    'total_color'     => 7,
                    'status_order'    => 'CHANGE',
                    'proses_type'     => 'BC',
                    'referensi_mdg'   => '18239',
                    'artwork_date_in' => $d(-9),
                    'artwork_date_out'=> $d(-8),
                    'bp_date_in'      => $d(-1),
                    'bp_date_out'     => null,
                    'bp_remark'       => 'BP',
                    'revisions'       => [],
                ],

                // --- SELESAI BP (4 job: otomatis membuat Order GCM & menyalin BLACK_PRINT) ---
                [
                    'no_job_aw'       => 'AW-90008',
                    'article_name'    => 'DUMMY SELESAI BP - SUSU UHT VANILA 200ML',
                    'customer'        => 'Nestle Indonesia',
                    'sales'           => 'Aulina',
                    'no_mdg'          => 'MDG-D008',
                    'color_proses'    => 4,
                    'total_color'     => 6,
                    'status_order'    => 'CHANGE',
                    'proses_type'     => 'BC',
                    'artwork_date_in' => $d(-15),
                    'artwork_date_out'=> $d(-13),
                    'bp_date_in'      => $d(-5),
                    'bp_date_out'     => $d(-3),
                    'bp_remark'       => 'BP + EPSON 2 SETT',
                    'keterangan'      => 'Baru selesai BP -> otomatis masuk GCM (status BLACK PRINT)',
                    'revisions'       => [
                        ['in' => $d(-11), 'out' => $d(-9), 'remark' => 'Teks nutrisi'],
                    ],
                ],
                [
                    'no_job_aw'       => 'AW-90009',
                    'article_name'    => 'DUMMY SELESAI BP - MINUMAN ENERGI 150ML',
                    'customer'        => 'Nutrifood Indonesia',
                    'sales'           => 'Bilal',
                    'no_mdg'          => 'MDG-D009',
                    'color_proses'    => 6,
                    'total_color'     => 6,
                    'status_order'    => 'NEW',
                    'proses_type'     => 'BM',
                    'artwork_date_in' => $d(-20),
                    'artwork_date_out'=> $d(-18),
                    'bp_date_in'      => $d(-10),
                    'bp_date_out'     => $d(-8),
                    'bp_remark'       => 'BP',
                    'advance_gcm'     => 'TOOL_LINK',
                    'revisions'       => [],
                ],
                [
                    'no_job_aw'       => 'AW-90010',
                    'article_name'    => 'DUMMY SELESAI BP - PEWANGI RUANGAN 500ML',
                    'customer'        => 'Lion Wings',
                    'sales'           => 'Darmanto',
                    'no_mdg'          => 'MDG-D010',
                    'color_proses'    => 5,
                    'total_color'     => 7,
                    'status_order'    => 'CHANGE',
                    'proses_type'     => 'BC',
                    'artwork_date_in' => $d(-25),
                    'artwork_date_out'=> $d(-23),
                    'bp_date_in'      => $d(-16),
                    'bp_date_out'     => $d(-14),
                    'bp_remark'       => 'BP & EPSON',
                    'advance_gcm'     => 'MDG',
                    'revisions'       => [
                        ['in' => $d(-21), 'out' => $d(-20), 'remark' => 'Perubahan warna merah'],
                        ['in' => $d(-19), 'out' => $d(-18), 'remark' => 'Cek barcode'],
                    ],
                ],
                [
                    'no_job_aw'       => 'AW-90011',
                    'article_name'    => 'DUMMY SELESAI BP - PASTA GIGI MINT 120G',
                    'customer'        => 'Unilever Indonesia',
                    'sales'           => 'Zahra',
                    'no_mdg'          => 'MDG-D011',
                    'color_proses'    => 4,
                    'total_color'     => 4,
                    'status_order'    => 'NEW',
                    'proses_type'     => 'BC',
                    'artwork_date_in' => $d(-35),
                    'artwork_date_out'=> $d(-33),
                    'bp_date_in'      => $d(-26),
                    'bp_date_out'     => $d(-24),
                    'bp_remark'       => 'BP',
                    'advance_gcm'     => 'SIAP_CETAK',
                    'revisions'       => [],
                ],

                // --- CANCELLED (1 job: tidak masuk GCM) ---
                [
                    'no_job_aw'       => 'AW-90012',
                    'article_name'    => 'DUMMY CANCEL - BISKUIT PROMO 100G',
                    'customer'        => 'Kao Indonesia',
                    'sales'           => 'Aris',
                    'no_mdg'          => null,
                    'color_proses'    => 5,
                    'total_color'     => 5,
                    'status_order'    => 'NEW',
                    'proses_type'     => 'BC',
                    'artwork_date_in' => $d(-18),
                    'artwork_date_out'=> $d(-16),
                    'is_cancelled'    => true,
                    'keterangan'      => 'Cancel rencana GCM oleh customer',
                    'revisions'       => [],
                ],
            ];

            foreach ($items as $item) {
                $naskah = NaskahGravure::updateOrCreate(
                    [
                        'no_job_aw'    => $item['no_job_aw'],
                        'article_name' => $item['article_name'],
                    ],
                    [
                        'customer_id'      => $customers[$item['customer']]->id,
                        'sales_id'         => $salesMap[$item['sales']]->id,
                        'no_mdg'           => $item['no_mdg'] ?? null,
                        'color_proses'     => $item['color_proses'],
                        'total_color'      => $item['total_color'],
                        'status_order'     => $item['status_order'],
                        'proses_type'      => $item['proses_type'],
                        'referensi_mdg'    => $item['referensi_mdg'] ?? null,
                        'artwork_date_in'  => $item['artwork_date_in'] ?? null,
                        'artwork_date_out' => $item['artwork_date_out'] ?? null,
                        'artwork_remark'   => $item['artwork_remark'] ?? null,
                        'koreksi_remark'   => $item['koreksi_remark'] ?? null,
                        'bp_date_in'       => $item['bp_date_in'] ?? null,
                        'bp_date_out'      => $item['bp_date_out'] ?? null,
                        'bp_remark'        => $item['bp_remark'] ?? null,
                        'keterangan'       => $item['keterangan'] ?? null,
                        'is_cancelled'     => $item['is_cancelled'] ?? false,
                        'created_by'       => $userId,
                        'updated_by'       => $userId,
                    ]
                );

                // Seed koreksi K1..Kn
                $naskah->revisions()->delete();
                foreach ($item['revisions'] as $idx => $rev) {
                    $duration = ($rev['in'] && $rev['out'])
                        ? (int) Carbon::parse($rev['in'])->diffInDays(Carbon::parse($rev['out']), false)
                        : null;

                    NaskahRevision::create([
                        'naskah_gravure_id' => $naskah->id,
                        'revision_no'       => $idx + 1,
                        'date_in'           => $rev['in'],
                        'date_out'          => $rev['out'],
                        'duration_days'     => $duration,
                        'remark'            => $rev['remark'],
                        'updated_by'        => $userId,
                    ]);
                }

                // Evaluasi status + auto-handoff SELESAI BP -> GCM Order
                $result = $syncService->syncFromNaskah($naskah, $userId);
                $order = $result['order'];

                // Lanjutkan sebagian order dummy di GCM agar dashboard GCM kaya variasi status
                if ($order && !empty($item['advance_gcm'])) {
                    $this->advanceGcmOrder($order, $item['advance_gcm'], $d, $userId);
                }
            }

            // 3. Contoh 2 Order Manual di GCM (tidak berasal dari Naskah -> naskah_gravure_id = null)
            $manualOrders = [
                [
                    'no_order'             => 'MAN-90001',
                    'article_name'         => 'DUMMY MANUAL GCM - REPRINT LABEL 50ML',
                    'customer'             => 'Sido Muncul',
                    'sales'                => 'Aris',
                    'status_order'         => 'CHANGE',
                    'total_color'          => 3,
                    'processed_indices'    => [1, 3],
                    'target_printing_date' => $d(5),
                    'notes'                => 'Order manual bypass tanpa proses Naskah',
                ],
                [
                    'no_order'             => 'MAN-90002',
                    'article_name'         => 'DUMMY MANUAL GCM - TRIAL FILM BARU',
                    'customer'             => 'Nutrifood Indonesia',
                    'sales'                => 'Bilal',
                    'status_order'         => 'NEW',
                    'total_color'          => 2,
                    'processed_indices'    => [1, 2],
                    'target_printing_date' => $d(10),
                    'notes'                => 'Order manual langsung ke GCM Tracking',
                ],
            ];

            foreach ($manualOrders as $m) {
                $order = Order::updateOrCreate(
                    [
                        'no_order'     => $m['no_order'],
                        'article_name' => $m['article_name'],
                    ],
                    [
                        'naskah_gravure_id'          => null,
                        'customer_id'                => $customers[$m['customer']]->id,
                        'sales_id'                   => $salesMap[$m['sales']]->id,
                        'status_order'               => $m['status_order'],
                        'total_color'                => $m['total_color'],
                        'is_cylinder_matrix_updated' => true,
                        'target_printing_date'       => $m['target_printing_date'],
                        'notes'                      => $m['notes'],
                        'created_by'                 => $userId,
                    ]
                );

                for ($i = 1; $i <= 9; $i++) {
                    OrderCylinder::updateOrCreate(
                        ['order_id' => $order->id, 'color_index' => $i],
                        ['is_processed' => in_array($i, $m['processed_indices'], true)]
                    );
                }
                $order->recalculateColorProses();

                foreach (['BLACK_PRINT', 'TOOL_LINK', 'SO_DOCUMENT', 'MDG', 'CYLINDER_MAKING'] as $stage) {
                    OrderWorkflowLog::firstOrCreate(
                        ['order_id' => $order->id, 'stage_type' => $stage]
                    );
                }
                $order->recalculateScoring();
            }
        });

        $this->command?->info('NaskahDummySeeder selesai: 12 Naskah dummy (termasuk auto-handoff GCM) + 2 Order manual GCM.');
    }

    private function advanceGcmOrder(Order $order, string $target, callable $d, ?int $userId): void
    {
        $order->update([
            'no_order'             => 'GCM-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
            'kode_profil_gravure'  => 'G-00A',
            'acc_type'             => 'CUST',
            'target_printing_date' => $target === 'SIAP_CETAK' ? $d(-2) : $d(7),
        ]);

        $stages = match ($target) {
            'TOOL_LINK' => [
                'TOOL_LINK' => [$d(-7), $d(-6)],
            ],
            'MDG' => [
                'TOOL_LINK'   => [$d(-13), $d(-12)],
                'SO_DOCUMENT' => [$d(-11), $d(-10)],
                'MDG'         => [$d(-9),  null],
            ],
            'SIAP_CETAK' => [
                'TOOL_LINK'       => [$d(-22), $d(-21)],
                'SO_DOCUMENT'     => [$d(-20), $d(-19)],
                'MDG'             => [$d(-18), $d(-17)],
                'CYLINDER_MAKING' => [$d(-15), $d(-5)],
            ],
            default => [],
        };

        foreach ($stages as $stageType => [$in, $out]) {
            $duration = ($in && $out)
                ? (int) Carbon::parse($in)->diffInDays(Carbon::parse($out), false)
                : null;
            $targetH2 = ($stageType === 'CYLINDER_MAKING' && $out && $order->target_printing_date)
                ? (int) $order->target_printing_date->diffInDays(Carbon::parse($out), false)
                : null;

            OrderWorkflowLog::updateOrCreate(
                ['order_id' => $order->id, 'stage_type' => $stageType],
                [
                    'date_in'        => $in,
                    'date_out'       => $out,
                    'duration_days'  => $duration,
                    'target_h2_days' => $targetH2,
                    'updated_by'     => $userId,
                ]
            );
        }

        $order->recalculateScoring();
    }
}