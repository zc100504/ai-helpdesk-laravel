<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
        'phone',
        'email',
        'password',
        'role',
        'department',
        'email_verified_at',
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
            'deactivated_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Deactivated accounts (deactivated_at set) can't sign in. */
    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    public function scopeActive($query)
    {
        return $query->whereNull('deactivated_at');
    }

    /**
     * Deactivate (true) or reactivate (false). Deactivating also ends every
     * session and rotates the remember token so "remember me" cookies die.
     */
    public function setActive(bool $active): void
    {
        $this->deactivated_at = $active ? null : now();
        if (! $active) {
            $this->setRememberToken(Str::random(60));
        }
        $this->save();

        if (! $active) {
            DB::table('sessions')->where('user_id', $this->id)->delete();
        }
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPic(): bool
    {
        return $this->role === 'pic';
    }

    public function isKepalaDesa(): bool
    {
        return $this->role === 'kepala_desa';
    }

    public function getEffectiveDepartment(): ?string
    {
        return $this->department;
    }
}
