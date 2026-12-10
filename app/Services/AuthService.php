<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function register(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $token = $user->createToken('customer-token')->plainTextToken;

        return ['user' => $user, 'token' => $token];
    }

    /**
     * Customer login — admin accounts are rejected here.
     */
    public function customerLogin(string $email, string $password): array
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        if ($user->is_admin) {
            throw ValidationException::withMessages([
                'email' => ['Please use the admin panel to sign in.'],
            ]);
        }

        $token = $user->createToken('customer-token')->plainTextToken;

        return ['user' => $user, 'token' => $token];
    }

    /**
     * Admin login — admin accounts only.
     */
    public function adminLogin(string $email, string $password): array
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        if (! $user->is_admin) {
            throw ValidationException::withMessages([
                'email' => ['Not an admin account.'],
            ]);
        }

        $token = $user->createToken('admin-token')->plainTextToken;

        return ['user' => $user, 'token' => $token];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }
}
