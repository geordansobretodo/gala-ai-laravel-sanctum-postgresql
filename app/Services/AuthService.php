<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function register(array $data): User
    {
        $displayName = $data['username'] ?? $data['name'] ?? 'Traveler';

        return User::create([
            'name' => $displayName,
            'username' => $displayName,
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'gender' => $data['gender'] ?? null,
            'birthdate' => $data['birthdate'] ?? null,
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? 'Philippines',
            'account_status' => 'Active',
        ]);
    }

    public function login(string $email, string $password): ?User
    {
        $user = User::where('email', $email)->first();

        if ($user && Hash::check($password, $user->password)) {
            return $user;
        }

        return null;
    }

    public function logout(Request $request): void
    {
        $token = $request->user()?->currentAccessToken();
        if ($token) {
            $token->delete();
        }
    }
}