<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderCylinder extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'color_index',
        'is_processed',
        'color_name',
    ];

    protected function casts(): array
    {
        return [
            'color_index' => 'integer',
            'is_processed' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}