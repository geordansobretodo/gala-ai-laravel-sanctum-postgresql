<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $currentUser = $this->authService->login($data['email'], $data['password']);

        if (! $currentUser) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $currentUser->createToken($data['device_name'] ?? 'gala-mobile', ['*']);
        $userData = $currentUser->toArray();
        $userData['token'] = $token->plainTextToken;

        return response()->json([
            'token' => $token->plainTextToken,
            'user' => $currentUser,
            'data' => $userData,
            'message' => 'Login successful',
        ]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:255',
            'username' => 'required_without:name|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'gender' => [
                'required',
                'string',
                Rule::exists('planner_options', 'value')
                    ->where(fn ($query) => $query->where('type', 'gender')->where('valid', true)),
            ],
            'birthdate' => 'nullable|date',
            'phone' => 'nullable|string|max:25',
            'address' => 'nullable|string|max:255',
        ]);

        $user = $this->authService->register($data);
        $token = $user->createToken('gala-mobile', ['*']);

        return response()->json([
            'token' => $token->plainTextToken,
            'user' => $user,
            'data' => $user,
            'message' => 'User registered successfully',
        ], 201);
    }

    public function logout(Request $request)
    {
        $this->authService->logout($request);

        return response()->json(['message' => 'Logged out successfully']);
    }

    public function user(Request $request)
    {
        return response()->json([
            'user' => $request->user(),
            'data' => $request->user(),
            'message' => 'User retrieved successfully',
        ]);
    }
}
