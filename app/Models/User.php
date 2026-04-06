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
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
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
     * Get the role associated with the user.
     */
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Create a new user with a specified role (admin only).
     *
     * @param array $data User data (name, email, password)
     * @param string|int $role Role name or role ID
     * @return self
     */
    public static function createUserWithRole(array $data, string|int $role): self
    {
        // Get the role (by ID or name)
        if (is_int($role)) {
            $roleModel = Role::findOrFail($role);
        } else {
            $roleModel = Role::where('name', $role)->firstOrFail();
        }

        // Add role_id to the data
        $data['role_id'] = $roleModel->id;

        // Hash password if provided
        if (isset($data['password'])) {
            $data['password'] = bcrypt($data['password']);
        }

        // Create and return the user
        return self::create($data);
    }
}
