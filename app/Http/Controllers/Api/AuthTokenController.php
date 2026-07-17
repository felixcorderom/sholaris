<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_number' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $user = User::where('id_number', $validated['id_number'])
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['admin', 'super_admin', 'teacher']))
            ->first();

        // Always hash, even when no user is found, so a missing id_number and a
        // wrong password take the same amount of time and can't be told apart.
        $hash = $user?->password ?? '$2y$12$MCBM0f9sYY3ska.XlxubheOiThXBnQ5bauEQvS2EbSDppQAVrxGPC';

        if (! $user || ! Hash::check($validated['password'], $hash)) {
            throw ValidationException::withMessages([
                'id_number' => 'Las credenciales no coinciden con nuestros registros.',
            ]);
        }

        return response()->json([
            'token' => $user->createToken($validated['device_name'])->plainTextToken,
        ], 201);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Token revocado correctamente.']);
    }
}
