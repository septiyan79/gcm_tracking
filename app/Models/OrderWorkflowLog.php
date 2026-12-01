<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderWorkflowLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'stage_type',
        'date_in',
        'date_out',
        'duration_days',
        'target_h2_days',
        'remark',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'date_in' => 'date',
            'date_out' => 'date',
            'duration_days' => 'integer',
            'target_h2_days' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}