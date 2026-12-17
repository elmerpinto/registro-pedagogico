<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'especialidad',
        'activo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function cursosTutorados(): HasMany
    {
        return $this->hasMany(Curso::class, 'docente_tutor_id');
    }

    public function materiasAsignadas(): HasMany
    {
        return $this->hasMany(Materia::class, 'docente_id');
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'director' => 'Dirección Académica',
            'admin' => 'Administrador',
            default => 'Docente',
        };
    }
}
