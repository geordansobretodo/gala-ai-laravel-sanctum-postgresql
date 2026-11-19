<?php

namespace App\Http\Controllers;

use App\Models\PlannerOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function updateAccount(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:255',
            'birthdate' => 'nullable|date',
            'gender' => [
                'nullable',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    if ($value === $request->user()->gender) {
                        return;
                    }

                    $isAvailable = PlannerOption::query()
                        ->where('type', 'gender')
                        ->where('value', $value)
                        ->where('valid', true)
                        ->exists();

                    if (! $isAvailable) {
                        $fail('The selected gender is not available.');
                    }
                },
            ],
        ]);

        $user = $request->user();
        $user->update([
            'name' => $data['username'],
            'username' => $data['username'],
            'birthdate' => $data['birthdate'] ?? $user->birthdate,
            'gender' => $data['gender'] ?? $user->gender,
        ]);

        return response()->json([
            'status' => 'success',
            'user' => $user->fresh(),
        ]);
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'old_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (! Hash::check($data['old_password'], $user->password)) {
            return response()->json(['message' => 'Incorrect old password.'], 422);
        }

        $user->update([
            'password' => Hash::make($data['password']),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Password updated successfully.',
        ]);
    }

    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|max:5120',
        ]);

        $user = $request->user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar_path' => $path]);

        return response()->json([
            'status' => 'success',
            'user' => $user->fresh(),
        ]);
    }
}
