<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $attributes = ['role' => 'operator', 'active' => true];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'role' => Role::class, 'active' => 'boolean'];
    }

    /** True when no other active administrator would remain. */
    public function isLastAdmin(): bool
    {
        return $this->role === Role::Admin && $this->active
            && self::query()->where('role', Role::Admin)->where('active', true)->whereKeyNot($this->id)->doesntExist();
    }
}
