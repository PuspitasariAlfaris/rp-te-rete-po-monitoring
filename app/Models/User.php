<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Role constants for simple RBAC.
     */
    const ROLE_ADMIN    = 'admin';
    const ROLE_VERIFIER = 'verifier';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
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
        ];
    }

    /**
     * Check if this user is an Admin (Procurement Buyer / full access).
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Check if this user is a Verifier (Director / approve-reject only).
     */
    public function isVerifier(): bool
    {
        return $this->role === self::ROLE_VERIFIER;
    }

    /**
     * Get all valid roles.
     */
    public static function validRoles(): array
    {
        return [
            self::ROLE_ADMIN,
            self::ROLE_VERIFIER,
        ];
    }
}
