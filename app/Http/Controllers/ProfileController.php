<?php

namespace App\Http\Controllers;

use App\Models\PlannerOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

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

    public function preferences(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'status' => 'success',
            'preferences' => $user->travel_preferences,
            'preferences_completed_at' => $user->preferences_completed_at,
            'needs_preferences_onboarding' => $user->needs_preferences_onboarding,
        ]);
    }

    public function updatePreferences(Request $request)
    {
        $optionExists = fn (string $type) => Rule::exists('planner_options', 'value')
            ->where(fn ($query) => $query->where('type', $type)->where('valid', true));

        $data = $request->validate([
            'preferred_provinces' => 'required|array|min:1',
            'preferred_provinces.*' => ['required', 'string', 'max:120', $optionExists('province')],
            'preferred_place_types' => 'nullable|array',
            'preferred_place_types.*' => ['required', 'string', 'max:120', $optionExists('place')],
            'preferred_themes' => 'required|array|min:1',
            'preferred_themes.*' => ['required', 'string', 'max:120', $optionExists('theme')],
            'preferred_companion' => ['nullable', 'string', 'max:60', $optionExists('count')],
            'travel_pace' => ['nullable', 'string', 'max:120', $optionExists('pace')],
            'budget_range' => ['nullable', 'string', 'max:120', $optionExists('budget_range')],
            'notes' => 'nullable|string|max:500',
        ]);

        $preferences = [
            'preferred_provinces' => array_values(array_unique($data['preferred_provinces'])),
            'preferred_place_types' => array_values(array_unique($data['preferred_place_types'] ?? [])),
            'preferred_themes' => array_values(array_unique($data['preferred_themes'])),
            'preferred_companion' => $data['preferred_companion'] ?? null,
            'travel_pace' => $data['travel_pace'] ?? null,
            'budget_range' => $data['budget_range'] ?? null,
            'notes' => isset($data['notes']) && trim($data['notes']) !== '' ? trim($data['notes']) : null,
        ];

        $user = $request->user();
        $user->update([
            'travel_preferences' => $preferences,
            'preferences_completed_at' => $user->preferences_completed_at ?? now(),
        ]);

        return response()->json([
            'status' => 'success',
            'user' => $user->fresh(),
            'preferences' => $preferences,
        ]);
    }

    public function skipPreferences(Request $request)
    {
        $user = $request->user();
        if ($user->preferences_completed_at === null) {
            $user->update([
                'preferences_completed_at' => now(),
            ]);
        }

        return response()->json([
            'status' => 'success',
            'user' => $user->fresh(),
        ]);
    }
}
