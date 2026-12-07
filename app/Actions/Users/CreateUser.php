<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class CreateUser
{
    /**
     * @param  array{name: string, email: string, password: string}  $attributes
     */
    public function handle(array $attributes, string $role): User
    {
        return DB::transaction(function () use ($attributes, $role): User {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

            $user = User::create([
                'name' => trim($attributes['name']),
                'email' => Str::lower(trim($attributes['email'])),
                'password' => $attributes['password'],
                'email_verified_at' => now(),
            ]);
            $user->assignRole($role);

            return $user;
        });
    }
}
