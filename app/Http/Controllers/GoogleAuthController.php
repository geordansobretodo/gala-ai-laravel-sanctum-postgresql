<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'id_token' => 'required|string|max:8192',
            'device_name' => 'nullable|string|max:100',
        ]);

        $clientIds = config('services.google_auth.client_ids', []);
        if ($clientIds === []) {
            return response()->json([
                'message' => 'Google sign-in is not configured on the server.',
            ], 503);
        }

        try {
            $googleResponse = Http::acceptJson()
                ->timeout(10)
                ->get('https://oauth2.googleapis.com/tokeninfo', [
                    'id_token' => $data['id_token'],
                ]);
        } catch (ConnectionException) {
            return response()->json([
                'message' => 'Google sign-in could not reach Google. Please try again.',
            ], 502);
        }

        if (! $googleResponse->successful()) {
            return response()->json(['message' => 'Invalid Google ID token.'], 401);
        }

        $claims = $googleResponse->json();
        $emailVerified = in_array($claims['email_verified'] ?? false, [true, 'true', '1', 1], true);
        $issuedByGoogle = in_array(
            $claims['iss'] ?? null,
            ['accounts.google.com', 'https://accounts.google.com'],
            true
        );
        $audienceIsAllowed = in_array($claims['aud'] ?? null, $clientIds, true);

        if (
            ! $emailVerified ||
            ! $issuedByGoogle ||
            ! $audienceIsAllowed ||
            (int) ($claims['exp'] ?? 0) <= time() ||
            empty($claims['sub']) ||
            empty($claims['email'])
        ) {
            return response()->json(['message' => 'Invalid Google ID token.'], 401);
        }

        $email = Str::lower(trim($claims['email']));
        $displayName = trim($claims['name'] ?? '') ?: Str::before($email, '@');
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            $user = User::create([
                'email' => $email,
                'name' => $displayName,
                'username' => $displayName,
                'password' => Str::random(64),
                'account_status' => 'Active',
            ]);
        }

        $token = $user->createToken($data['device_name'] ?? 'gala-google', ['*']);

        return response()->json([
            'token' => $token->plainTextToken,
            'user' => $user,
            'message' => 'Login successful',
        ]);
    }
}
