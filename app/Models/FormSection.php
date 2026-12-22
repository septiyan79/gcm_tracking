<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormSection extends Model
{
    use HasFactory;
    protected $primaryKey = 'section_code';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'section_code',
        'module',
        'section_name',
        'description',
        'sort_order',
    ];
    public function permissions(): HasMany
    {
        return $this->hasMany(UserSectionPermission::class, 'section_code', 'section_code');
    }
}
