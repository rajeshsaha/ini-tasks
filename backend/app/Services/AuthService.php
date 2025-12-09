<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * Register a new user.
     */
    public function register(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);
    }

    /**
     * Attempt to login user.
     */
    public function login(array $credentials): ?User
    {
        // THIS creates a session and logs the user in
        if (!auth()->attempt($credentials)) {
            return null;
        }

        return auth()->user();
    }
}

