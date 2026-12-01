<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStageScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'score_bp',
        'score_tool_link',
        'score_so',
        'score_mdg',
        'score_cylinder',
        'score_siap_cetak',
        'total_score',
        'calculated_status',
    ];

    protected function casts(): array
    {
        return [
            'score_bp' => 'integer',
            'score_tool_link' => 'integer',
            'score_so' => 'integer',
            'score_mdg' => 'integer',
            'score_cylinder' => 'integer',
            'score_siap_cetak' => 'integer',
            'total_score' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}