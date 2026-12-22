<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'no_order',
        'article_name',
        'customer_id',
        'sales_id',
        'no_register_mdg',
        'kode_profil_gravure',
        'status_order',
        'acc_type',
        'lebar_material',
        'width',
        'circum',
        'pitch',
        'total_color',
        'color_proses',
        'target_printing_date',
        'notes',
        'total_score',
        'current_status',
        'created_by',
        'naskah_gravure_id',
        'is_cylinder_matrix_updated',
    ];

    protected function casts(): array
    {
        return [
            'target_printing_date' => 'date',
            'lebar_material' => 'decimal:2',
            'width' => 'decimal:2',
            'circum' => 'decimal:2',
            'pitch' => 'decimal:2',
            'total_color' => 'integer',
            'color_proses' => 'integer',
            'total_score' => 'integer',
            'is_cylinder_matrix_updated' => 'boolean',
        ];
    }

    // Relasi
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function sales(): BelongsTo
    {
        return $this->belongsTo(Sales::class, 'sales_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function naskahGravure(): BelongsTo
    {
        return $this->belongsTo(NaskahGravure::class, 'naskah_gravure_id');
    }

    public function cylinders(): HasMany
    {
        return $this->hasMany(OrderCylinder::class);
    }

    public function stageScore(): HasOne
    {
        return $this->hasOne(OrderStageScore::class);
    }

    public function workflowLogs(): HasMany
    {
        return $this->hasMany(OrderWorkflowLog::class);
    }

    // Helper: Hitung Ulang Kolom O (Color Proses = SUM silinder yang diproses)
    public function recalculateColorProses(): void
    {
        $count = $this->cylinders()->where('is_processed', true)->count();

        // Pertahankan color_proses bawaan Naskah selama matrix 1-9 belum diisi/diubah
        if (!$this->is_cylinder_matrix_updated && $count === 0 && $this->color_proses > 0) {
            return;
        }

        $this->update(['color_proses' => $count]);
    }

    // Helper: Evaluasi Otomatis Scoring AY sampai BF (Persis Logika Excel)
    public function recalculateScoring(): void
    {
        $logs = $this->workflowLogs()->get()->keyBy('stage_type');

        // Poin Kolom AY..BD
        $scoreBP = !empty($logs['BLACK_PRINT']->date_in) ? 1 : 0;
        $scoreToolLink = !empty($logs['TOOL_LINK']->date_in) ? 1 : 0;
        $scoreSO = !empty($logs['SO_DOCUMENT']->date_in) ? 1 : 0;
        $scoreMDG = !empty($logs['MDG']->date_in) ? 1 : 0;
        $scoreCylinder = !empty($logs['CYLINDER_MAKING']->date_in) ? 1 : 0;
        $scoreSiapCetak = !empty($logs['CYLINDER_MAKING']->date_out) ? 6 : 0;

        $totalScore = $scoreBP + $scoreToolLink + $scoreSO + $scoreMDG + $scoreCylinder + $scoreSiapCetak;

        // Pemetaan Lookup Skor ke Status (Sesuai Kolom BF / AV)
        $status = match (true) {
            $totalScore >= 6 => 'SIAP CETAK',
            $totalScore === 5 => 'PROSES CYLINDER',
            $totalScore === 4 => 'PROSES MDG',
            $totalScore === 3 => 'PROSES SO',
            $totalScore === 2 => 'PROSES TOOL LINK',
            $totalScore === 1 => 'BLACK PRINT',
            default => 'WAITING'
        };

        // Simpan ke tabel order_stage_scores
        $this->stageScore()->updateOrCreate(
            ['order_id' => $this->id],
            [
                'score_bp' => $scoreBP,
                'score_tool_link' => $scoreToolLink,
                'score_so' => $scoreSO,
                'score_mdg' => $scoreMDG,
                'score_cylinder' => $scoreCylinder,
                'score_siap_cetak' => $scoreSiapCetak,
                'total_score' => $totalScore,
                'calculated_status' => $status,
            ]
        );

        // Update cache di tabel orders
        $this->update([
            'total_score' => $totalScore,
            'current_status' => $status,
        ]);
    }
}