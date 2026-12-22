<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class NaskahGravure extends Model
{
    use HasFactory;

    public const STATUS_WAITING = 'WAITING';
    public const STATUS_PROSES_ARTWORK = 'PROSES ARTWORK';
    public const STATUS_BP_CROMALIN = 'BP - CROMALIN';
    public const STATUS_SELESAI_BP = 'SELESAI BP';
    public const STATUS_CANCELLED = 'CANCELLED';

    protected $fillable = [
        'no_job_aw',
        'article_name',
        'customer_id',
        'sales_id',
        'no_mdg',
        'color_proses',
        'total_color',
        'status_order',
        'proses_type',
        'referensi_mdg',
        'artwork_date_in',
        'artwork_date_out',
        'artwork_duration_days',
        'artwork_remark',
        'koreksi_remark',
        'revision_count',
        'bp_date_in',
        'bp_date_out',
        'bp_duration_days',
        'bp_remark',
        'keterangan',
        'current_status',
        'is_cancelled',
        'transferred_to_gcm_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'color_proses' => 'integer',
            'total_color' => 'integer',
            'artwork_date_in' => 'date',
            'artwork_date_out' => 'date',
            'artwork_duration_days' => 'integer',
            'revision_count' => 'integer',
            'bp_date_in' => 'date',
            'bp_date_out' => 'date',
            'bp_duration_days' => 'integer',
            'is_cancelled' => 'boolean',
            'transferred_to_gcm_at' => 'datetime',
        ];
    }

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

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(NaskahRevision::class)->orderBy('revision_no');
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'naskah_gravure_id');
    }

    public function isInGcm(): bool
    {
        if ($this->relationLoaded('order')) {
            return $this->order !== null;
        }

        return $this->order()->exists();
    }

    /**
     * Hitung ulang durasi, jumlah koreksi aktif, dan status deterministik naskah.
     * Artwork awal hingga koreksi ke-N berada pada satu status utama PROSES ARTWORK.
     */
    public function recalculateStatus(): void
    {
        $artworkDuration = ($this->artwork_date_in && $this->artwork_date_out)
            ? (int) Carbon::parse($this->artwork_date_in)->diffInDays(Carbon::parse($this->artwork_date_out), false)
            : null;

        $bpDuration = ($this->bp_date_in && $this->bp_date_out)
            ? (int) Carbon::parse($this->bp_date_in)->diffInDays(Carbon::parse($this->bp_date_out), false)
            : null;

        $revisionCount = $this->revisions()
            ->where(function ($q) {
                $q->whereNotNull('date_in')->orWhereNotNull('date_out');
            })
            ->count();

        $status = match (true) {
            (bool) $this->is_cancelled => self::STATUS_CANCELLED,
            !empty($this->bp_date_out) => self::STATUS_SELESAI_BP,
            !empty($this->bp_date_in) => self::STATUS_BP_CROMALIN,
            !empty($this->artwork_date_in) || $revisionCount > 0 => self::STATUS_PROSES_ARTWORK,
            default => self::STATUS_WAITING,
        };

        $this->updateQuietly([
            'artwork_duration_days' => $artworkDuration,
            'bp_duration_days' => $bpDuration,
            'revision_count' => $revisionCount,
            'current_status' => $status,
        ]);

        $this->artwork_duration_days = $artworkDuration;
        $this->bp_duration_days = $bpDuration;
        $this->revision_count = $revisionCount;
        $this->current_status = $status;
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_WAITING,
            self::STATUS_PROSES_ARTWORK,
            self::STATUS_BP_CROMALIN,
            self::STATUS_SELESAI_BP,
            self::STATUS_CANCELLED,
        ];
    }
}