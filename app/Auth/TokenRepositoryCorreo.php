<?php

namespace App\Auth;

use Illuminate\Auth\Passwords\TokenRepositoryInterface;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Contracts\Hashing\Hasher as HasherContract;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class TokenRepositoryCorreo implements TokenRepositoryInterface
{
    public function __construct(
        protected \Illuminate\Database\ConnectionInterface $connection,
        protected HasherContract $hasher,
        protected string $table,
        protected string $hashKey,
        protected int $expires = 60,
        protected int $throttle = 60,
    ) {
    }

    public function create(CanResetPasswordContract $user): string
    {
        $correo = $user->getEmailForPasswordReset();

        $this->deleteExisting($user);

        $token = hash_hmac('sha256', Str::random(40), $this->hashKey);

        $this->getTable()->insert([
            'correo' => $correo,
            'token' => $this->hasher->make($token),
            'created_at' => Carbon::now(),
        ]);

        return $token;
    }

    public function exists(CanResetPasswordContract $user, $token): bool
    {
        $record = $this->getRecord($user);

        return $record && ! $this->tokenExpired($record->created_at) && $this->hasher->check($token, $record->token);
    }

    public function recentlyCreatedToken(CanResetPasswordContract $user): bool
    {
        $record = $this->getRecord($user);

        return $record && $this->tokenRecentlyCreated($record->created_at);
    }

    public function delete(CanResetPasswordContract $user): void
    {
        $this->deleteExisting($user);
    }

    public function deleteExpired(): void
    {
        $expiredAt = Carbon::now()->subSeconds($this->expires * 60);

        $this->getTable()->where('created_at', '<', $expiredAt)->delete();
    }

    protected function deleteExisting(CanResetPasswordContract $user): int
    {
        return $this->getTable()->where('correo', $user->getEmailForPasswordReset())->delete();
    }

    protected function getRecord(CanResetPasswordContract $user): ?object
    {
        return $this->getTable()->where('correo', $user->getEmailForPasswordReset())->first();
    }

    protected function tokenExpired($createdAt): bool
    {
        return Carbon::parse($createdAt)->addSeconds($this->expires * 60)->isPast();
    }

    protected function tokenRecentlyCreated($createdAt): bool
    {
        if ($this->throttle <= 0) {
            return false;
        }

        return Carbon::parse($createdAt)->addSeconds($this->throttle)->isFuture();
    }

    protected function getTable(): \Illuminate\Database\Query\Builder
    {
        return $this->connection->table($this->table);
    }
}
