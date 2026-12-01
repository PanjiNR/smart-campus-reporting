<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AccountService
{
    public function create(array $data): User
    {
        return User::create([
            'username' => $data['username'],
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role_id' => $data['role_id'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);
    }

    public function update(User $user, array $data): User
    {
        $attributes = [
            'username' => $data['username'],
            'name' => $data['name'],
            'email' => $data['email'],
            'role_id' => $data['role_id'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];

        if (! empty($data['password'])) {
            $attributes['password'] = Hash::make($data['password']);
        }

        if (auth()->id() === $user->id && ($attributes['is_active'] === false || (int) $attributes['role_id'] !== (int) $user->role_id)) {
            throw ValidationException::withMessages([
                'is_active' => 'Anda tidak dapat menonaktifkan atau mengubah peran akun sendiri.',
            ]);
        }

        $user->update($attributes);

        return $user;
    }

    public function roles()
    {
        return Role::orderBy('level')->get();
    }
}
