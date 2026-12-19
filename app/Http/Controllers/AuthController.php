<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        // 1. Validasi Input Postman
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        // 2. Cari User
        $user = User::where('username', $request->username)->first();

        // 3. Cek Kecocokan (Username ada & Password benar)
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'error' => 'Username atau Password salah.'
            ], 401);
        }

        // 4. Pastikan Akun Aktif
        if (!$user->is_active) {
            return response()->json([
                'error' => 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.'
            ], 403);
        }

        // 5. Cari Role User (Sesuai skema DBML Anda)
        $roleData = DB::table('user_roles')
            ->join('roles', 'user_roles.id_role', '=', 'roles.id_role')
            ->where('user_roles.id_user', $user->id_user)
            ->first();
            
        $roleName = $roleData ? $roleData->role_name : 'unknown';

        // 6. Buat Bearer Token (Kekuatan Sanctum)
        $token = $user->createToken('auth_token')->plainTextToken;

        // 7. Kembalikan Response
        return response()->json([
            'message' => 'Login berhasil',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id_user' => $user->id_user,
                'username' => $user->username,
                'role' => $roleName
            ]
        ]);
    }

    public function logout(Request $request)
    {
        // Menghapus token yang sedang dipakai
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout berhasil dan Token telah dihapus'
        ]);
    }
}