<?php

namespace App\Services;

use App\Models\NaskahGravure;
use App\Models\Order;
use App\Models\OrderWorkflowLog;
use Carbon\Carbon;

class NaskahGcmSyncService
{
    /**
     * Evaluasi status Naskah dan lakukan auto-handoff ke GCM Tracking saat SELESAI BP,
     * atau sinkronkan perubahan Naskah ke Order GCM yang sudah terhubung.
     *
     * @return array{order: ?Order, just_transferred: bool}
     */
    public function syncFromNaskah(NaskahGravure $naskah, ?int $userId = null): array
    {
        $naskah->refresh();
        $naskah->recalculateStatus();

        $order = $naskah->order()->first();

        // 1. Belum ada Order GCM -> auto-create jika status SELESAI BP dan tidak cancel
        if (!$order) {
            if ($naskah->is_cancelled || $naskah->current_status !== NaskahGravure::STATUS_SELESAI_BP) {
                return ['order' => null, 'just_transferred' => false];
            }

            $order = $this->createOrderFromNaskah($naskah, $userId);
            $now = now();
            $naskah->updateQuietly(['transferred_to_gcm_at' => $now]);
            $naskah->transferred_to_gcm_at = $now;

            return ['order' => $order, 'just_transferred' => true];
        }

        // 2. Sudah ada Order GCM -> sinkronkan perubahan kolom C-I dan BLACK_PRINT dari Naskah ke GCM
        $orderUpdates = [
            'article_name' => $naskah->article_name,
            'customer_id' => $naskah->customer_id,
            'sales_id' => $naskah->sales_id,
            'no_register_mdg' => $naskah->no_mdg,
            'total_color' => $naskah->total_color,
            'status_order' => $naskah->status_order,
        ];

        // Pertahankan hasil matrix 9 silinder di GCM jika matrix sudah pernah diisi
        if (!$order->is_cylinder_matrix_updated) {
            $orderUpdates['color_proses'] = $naskah->color_proses;
        }

        $order->update($orderUpdates);

        $bpDateIn = ($naskah->bp_date_in ?? $naskah->bp_date_out)?->format('Y-m-d');
        $bpDateOut = $naskah->bp_date_out?->format('Y-m-d');
        $bpDuration = ($bpDateIn && $bpDateOut)
            ? (int) Carbon::parse($bpDateIn)->diffInDays(Carbon::parse($bpDateOut), false)
            : null;

        OrderWorkflowLog::updateOrCreate(
            ['order_id' => $order->id, 'stage_type' => 'BLACK_PRINT'],
            [
                'date_in' => $bpDateIn,
                'date_out' => $bpDateOut,
                'duration_days' => $bpDuration,
                'remark' => $naskah->bp_remark,
                'updated_by' => $userId ?? $naskah->updated_by,
            ]
        );

        $order->recalculateScoring();

        return ['order' => $order, 'just_transferred' => false];
    }

    /**
     * Sinkronkan balik perubahan kolom C-I (dan BLACK_PRINT jika ikut diedit)
     * dari Order GCM ke Naskah Gravure asal.
     */
    public function syncFromOrder(Order $order, ?int $userId = null, bool $syncBlackPrint = false): void
    {
        // Lewati jika Order ini dibuat manual (tidak berasal dari Naskah)
        if (!$order->naskah_gravure_id) {
            return;
        }

        $naskah = $order->naskahGravure()->first();
        if (!$naskah) {
            return;
        }

        $updates = [
            'article_name' => $order->article_name,
            'customer_id' => $order->customer_id,
            'sales_id' => $order->sales_id,
            'no_mdg' => $order->no_register_mdg,
            'color_proses' => $order->color_proses,
            'total_color' => $order->total_color,
            'status_order' => $order->status_order,
            'updated_by' => $userId ?? $naskah->updated_by,
        ];

        if ($syncBlackPrint) {
            $bpLog = $order->workflowLogs()->where('stage_type', 'BLACK_PRINT')->first();
            if ($bpLog) {
                $updates['bp_date_in'] = $bpLog->date_in?->format('Y-m-d');
                // Jaga agar bp_date_out di Naskah tidak terhapus jika sudah masuk GCM
                if ($bpLog->date_out) {
                    $updates['bp_date_out'] = $bpLog->date_out->format('Y-m-d');
                }
                $updates['bp_remark'] = $bpLog->remark;
            }
        }

        $naskah->updateQuietly($updates);
        $naskah->refresh();
        $naskah->recalculateStatus();
    }

    private function createOrderFromNaskah(NaskahGravure $naskah, ?int $userId = null): Order
    {
        $order = Order::create([
            'naskah_gravure_id' => $naskah->id,
            'no_order' => null,
            'article_name' => $naskah->article_name,
            'customer_id' => $naskah->customer_id,
            'sales_id' => $naskah->sales_id,
            'no_register_mdg' => $naskah->no_mdg,
            'kode_profil_gravure' => null,
            'status_order' => $naskah->status_order,
            'acc_type' => null,
            'total_color' => $naskah->total_color,
            'color_proses' => $naskah->color_proses,
            'is_cylinder_matrix_updated' => false,
            'target_printing_date' => null,
            'notes' => $naskah->keterangan,
            'total_score' => 0,
            'current_status' => 'WAITING',
            'created_by' => $userId ?? $naskah->updated_by ?? $naskah->created_by,
        ]);

        // Generate 9 slot silinder default
        $cylinderSlots = collect(range(1, 9))->map(fn($i) => [
            'color_index' => $i,
            'is_processed' => false,
        ])->all();
        $order->cylinders()->createMany($cylinderSlots);

        // Salin tanggal & remark BLACK_PRINT dari Naskah ke log tahapan GCM
        $bpDateIn = ($naskah->bp_date_in ?? $naskah->bp_date_out)?->format('Y-m-d');
        $bpDateOut = $naskah->bp_date_out?->format('Y-m-d');
        $bpDuration = ($bpDateIn && $bpDateOut)
            ? (int) Carbon::parse($bpDateIn)->diffInDays(Carbon::parse($bpDateOut), false)
            : null;

        $order->workflowLogs()->createMany([
            [
                'stage_type' => 'BLACK_PRINT',
                'date_in' => $bpDateIn,
                'date_out' => $bpDateOut,
                'duration_days' => $bpDuration,
                'remark' => $naskah->bp_remark,
                'updated_by' => $userId ?? $naskah->updated_by,
            ],
            ['stage_type' => 'TOOL_LINK'],
            ['stage_type' => 'SO_DOCUMENT'],
            ['stage_type' => 'MDG'],
            ['stage_type' => 'CYLINDER_MAKING'],
        ]);

        $order->recalculateScoring();

        return $order;
    }
}