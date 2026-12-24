<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Stands in when mnfurs.org does not share a member's display name.
     */
    public const PLACEHOLDER_NAME = 'MNFurs member';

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
            'is_admin' => 'boolean',
        ];
    }

    /**
     * The name to suggest for the printed credit. Skips the placeholder, and email
     * addresses, which password admins get as a name by default.
     */
    public function suggestedCreditName(): ?string
    {
        $isPrintable = $this->name !== self::PLACEHOLDER_NAME && ! str_contains($this->name, '@');

        return $isPrintable ? mb_substr($this->name, 0, 100) : null;
    }
}
