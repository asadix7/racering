<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Http\Resources\AuthenticatedUserResource;
use Tymon\JWTAuth\Facades\JWTAuth;

class LoginController extends Controller
{
    /**
     * Login user and return JWT token
     */
    public function login(Request $request)
    {
        $login = $request->input('username');

        $credentials = [];
        $validations = [];

        if (is_numeric($login)) {
            $credentials['phone'] = $login;
            $validations['phone'] = ['required', 'string', 'max:255'];
        } elseif (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $credentials['email'] = $login;
            $validations['email'] = ['required', 'email:rfc,dns', 'max:255'];
        } else {
            $credentials['username'] = $login;
            $validations['username'] = ['required', 'string', 'max:255'];
        }

        $validations['password'] = ['required', 'string'];

        $validator = Validator::make($credentials + ['password' => $request->input('password')], $validations);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->messages()], 422);
        }

        $credentials['password'] = $request->password;

        if (User::isLegacyOtpPassword($request->password) || !Auth::once($credentials)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        $user = Auth::user();
        if ($user->isFullyBlocked()) {
            return response()->json(['error' => 'Account is blocked'], 403);
        }

        return response()->json([
            'access_token' => JWTAuth::fromUser($user),
            'token_type'   => 'bearer',
            'user'         => new AuthenticatedUserResource($user),
        ]);
    }

    /**
     * Logout user (invalidate token)
     */
    public function logout()
    {
        JWTAuth::invalidate(JWTAuth::getToken());
        return response()->json(['message' => 'Successfully logged out']);
    }

    /**
     * Get currently authenticated user
     */
    public function me()
    {
        return response()->json(new AuthenticatedUserResource(auth()->user()));
    }
}
