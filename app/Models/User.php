<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'department',
        'phone',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // Relasi ke Roles (Many to Many)
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    // Helper untuk cek apakah user punya role tertentu
    public function hasRole(string $roleName): bool
    {
        return $this->roles->contains('name', $roleName);
    }

    // Helper cek apakah user adalah Admin
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    // Relasi ke Hak Akses Seksi Form
    public function sectionPermissions(): HasMany
    {
        return $this->hasMany(UserSectionPermission::class);
    }

    // Helper untuk memeriksa izin edit/view pada seksi tertentu
    public function canEditSection(string $sectionCode): bool
    {
        if ($this->isAdmin()) {
            return true; // Admin selalu bisa edit semua seksi
        }
        $perm = $this->sectionPermissions->firstWhere('section_code', $sectionCode);
        return $perm ? (bool) $perm->can_edit : false;
    }

    public function canViewSection(string $sectionCode): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        $perm = $this->sectionPermissions->firstWhere('section_code', $sectionCode);
        return $perm ? (bool) $perm->can_view : false;
    }

    // Relasi ke Order yang ditangani sebagai Sales
    public function salesOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'sales_id');
    }
    
}
