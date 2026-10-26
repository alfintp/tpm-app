<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasUuids;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'full_name',
        'email',
        'password',
        'role',
        'city',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    protected $appends = ['is_manager', 'can_approve', 'can_add_data', 'can_delete_data', 'data_permissions'];

    public function roleRelation()
    {
        return $this->belongsTo(Role::class, 'role', 'name');
    }

    /**
     * Admin selalu lolos. Role lain dicek dari data_permissions.
     */
    public function canData(string $key): bool
    {
        if ($this->role === 'admin') {
            return true;
        }

        $role = $this->roleRelation ?? Role::where('name', $this->role)->first();

        return $role?->hasDataPermission($key) ?? false;
    }

    public function getDataPermissionsAttribute(): array
    {
        if ($this->role === 'admin') {
            return Role::DATA_PERMISSIONS;
        }

        return $this->roleRelation?->data_permissions ?? [];
    }

    public function getIsManagerAttribute(): bool
    {
        return $this->roleRelation?->is_manager ?? Role::where('name', $this->role)->value('is_manager') ?? false;
    }

    public function getCanApproveAttribute(): bool
    {
        return $this->roleRelation?->can_approve ?? Role::where('name', $this->role)->value('can_approve') ?? false;
    }

    public function getCanAddDataAttribute(): bool
    {
        return $this->roleRelation?->can_add_data ?? Role::where('name', $this->role)->value('can_add_data') ?? false;
    }

    public function getCanDeleteDataAttribute(): bool
    {
        return $this->roleRelation?->can_delete_data ?? Role::where('name', $this->role)->value('can_delete_data') ?? false;
    }
}
