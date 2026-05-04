<?php

namespace App\Http\Controllers\Auth;

use App\Models\Role;
use App\Models\User;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $token = $user->createToken('token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token
        ]);
    }

    public function register(Request $request)
    {
        // 1. Tambahkan Validasi di sini agar tidak error SQL Duplikat
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users', // Ini yang mencegah duplikat
            'password' => 'required|string|min:8',
        ], [
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'email.email' => 'Format email tidak valid.',
        ]);

        // 2. Jika validasi gagal, kirim pesan error yang rapi ke Flutter
        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first()
            ], 422);
        }

        // 3. Proses pembuatan user
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // 4. Cari role 'user'
        $role = Role::where('name', 'user')->first();

        // Jika role tidak ada di database, buat otomatis agar tidak error 404
        if (!$role) {
            $role = Role::create(['name' => 'user']);
        }

        $user->roles()->attach($role->id);

        $token = $user->createToken('token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
            'message' => 'Registrasi berhasil'
        ], 201);
    }

    public function logout(Request $request)
    {
        if (!$request->user()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $request->user()
            ->currentAccessToken()
            ->delete();

        return response()->json([
            'message' => 'Logout berhasil'
        ]);

        dd($request->user());
    }
}
