<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    /**
     * POST /api/auth/register
     * Mendaftarkan pengguna baru (role selalu default 'user', tidak membaca role dari request).
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password, // Otomatis di-hash oleh cast 'hashed' di Model User
        ]);

        // Refresh agar nilai default kolom 'role' ('user') dari database ikut terbaca
        $user->refresh();

        return response()->json([
            'success' => true,
            'message' => 'User registered successfully',
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * POST /api/auth/login
     * Memverifikasi kredensial dan mengembalikan token JWT.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');

        $token = auth('api')->attempt($credentials);

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Login successfully',
            'user' => new UserResource(auth('api')->user()),
            'token' => $token,
            'token_type' => 'bearer',
        ], 200);
    }

    /**
     * GET /api/auth/me
     * Menampilkan profil pengguna yang sedang terautentikasi.
     */
    public function me(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'user' => new UserResource(auth('api')->user()),
        ], 200);
    }

    /**
     * POST /api/auth/logout
     * Mengakhiri sesi dan memasukkan token JWT ke blacklist agar tidak bisa dipakai lagi.
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json([
            'success' => true,
            'message' => 'Successfully logged out',
        ], 200);
    }
}