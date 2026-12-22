<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NaskahRevision extends Model
{
    use HasFactory;

    protected $fillable = [
        'naskah_gravure_id',
        'revision_no',
        'date_in',
        'date_out',
        'duration_days',
        'remark',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'revision_no' => 'integer',
            'date_in' => 'date',
            'date_out' => 'date',
            'duration_days' => 'integer',
        ];
    }

    public function naskahGravure(): BelongsTo
    {
        return $this->belongsTo(NaskahGravure::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}