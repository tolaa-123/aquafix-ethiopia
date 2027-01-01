<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BootstrapAdministratorController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $configuredToken = (string) env('AQUAFIX_ADMIN_BOOTSTRAP_TOKEN', '');
        $providedToken = (string) $request->bearerToken();

        if ($configuredToken === '' || $providedToken === '' || !hash_equals($configuredToken, $providedToken)) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $email = strtolower(trim($validated['email']));

        try {
            $user = DB::transaction(function () use ($email): User {
                DB::statement('LOCK TABLE users IN EXCLUSIVE MODE');

                if (User::query()->where('role', 'administrator')->exists()) {
                    throw new \RuntimeException('An administrator already exists. Bootstrap is permanently closed.');
                }

                $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();

                if (!$user) {
                    throw new \RuntimeException('No existing account was found for this email.');
                }

                if ($user->role !== 'community' || !$user->is_active || !$user->email_verified_at) {
                    throw new \RuntimeException('The matching account must be an active, email-verified Community account.');
                }

                $user->forceFill(['role' => 'administrator'])->save();

                return $user;
            });
        } catch (\Throwable $exception) {
            report($exception);
            return response()->json(['message' => $exception instanceof \RuntimeException ? $exception->getMessage() : 'Administrator bootstrap failed.'], 409);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'The existing verified Community account has been promoted to the first Administrator.',
            'account' => ['name' => $user->name, 'email' => $user->email, 'role' => $user->role],
        ]);
    }
}
