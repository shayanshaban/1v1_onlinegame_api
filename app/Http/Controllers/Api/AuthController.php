<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AuthController extends Controller
{
    /**
     * User login
     */
   public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (!$token = Auth::guard('api')->attempt($credentials)) {
            return response()->json([
                'message' => 'شما وارد نشدید',
            ], 401);
        }

        return response()->json([
            'message' => 'ورود موفق',
            'user' => Auth::guard('api')->user(),
            'token' => $token,
        ]);
    }

    /**
     * User register
     */
    
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
        ]);

        // Create profile for the user
        $user->profile()->create([
            'username' => $user->name,
        ]);

        // Generate JWT token
        $token = Auth::guard('api')->login($user);

        return response()->json([
            'message' => 'ایجاد کاربر موفق',
            'user' => $user,
            'profile' => $user->profile,
            'token' => $token,
            'token_type' => 'bearer',
        ], 201);
    }


    /**
     * Logout user
     */
    public function logout(Request $request)
    {
        Auth::guard('api')->logout();

        return response()->json([
            'message' => 'خروج موفق',
        ]);
    }

    /**
     * Get authenticated user
     */
    public function me(Request $request)
    {
        return response()->json([
            'user' => $request->user(),
        ]);
    }
}