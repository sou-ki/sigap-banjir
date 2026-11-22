<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends BackendController
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($request->user()->only(['id', 'name', 'email', 'phone', 'role', 'is_active']));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^\+?[0-9\s().-]{8,20}$/', 'max:20'],
            'current_password' => ['required_with:password', 'current_password'],
            'password' => ['sometimes', 'required', 'confirmed', Password::min(8)],
        ]);
        $user = DB::transaction(function () use ($request, $validated) {
            unset($validated['current_password'], $validated['password_confirmation']);
            if (isset($validated['password'])) {
                $validated['password'] = Hash::make($validated['password']);
            }
            $request->user()->update($validated);
            $this->activityLogger->log($request, 'profile', 'updated', $request->user(), [
                'changed_fields' => array_keys($validated),
            ]);

            return $request->user()->fresh();
        });

        return $this->respond($request, $user->only(['id', 'name', 'email', 'phone', 'role']), 'Profil berhasil diperbarui.');
    }
}
