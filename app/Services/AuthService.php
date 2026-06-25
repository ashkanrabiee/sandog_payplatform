<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\RoscaException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function __construct(private readonly AuditService $auditService) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name'        => $data['name'],
                'national_id' => $data['national_id'],
                'phone'       => $data['phone'],
                'email'       => $data['email'],
                'role'        => UserRole::Member,
                'is_active'   => true,
                'password'    => $data['password'],
            ]);

            $this->auditService->log('user.registered', $user, $user, [
                'role' => $user->role->value,
            ]);

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $credentials
     * @return array{user: User, token: string}
     */
    public function login(array $credentials): array
    {
        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw new RoscaException('ایمیل یا رمز عبور اشتباه است.', 'INVALID_CREDENTIALS', 401);
        }

        if (! $user->is_active) {
            throw new RoscaException('حساب کاربری شما غیرفعال است.', 'ACCOUNT_INACTIVE', 403);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return ['user' => $user, 'token' => $token];
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();

        if ($token !== null && method_exists($token, 'delete')) {
            $token->delete();
        }
    }
}
