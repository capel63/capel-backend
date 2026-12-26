<?php

use App\Services\GoogleDrive\TokenCipher;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->convert(fn (string $value) => str_contains($value, '.') ? $value : TokenCipher::fromConfig()->encrypt($value));
    }

    public function down(): void
    {
        $this->convert(fn (string $value) => str_contains($value, '.') ? TokenCipher::fromConfig()->decrypt($value) : $value);
    }

    private function convert(Closure $change): void
    {
        DB::transaction(function () use ($change) {
            foreach (DB::table('users')->lockForUpdate()->get(['id', 'twoFactorSecret', 'twoFactorTempSecret']) as $user) {
                DB::table('users')->where('id', $user->id)->update([
                    'twoFactorSecret' => $user->twoFactorSecret ? $change($user->twoFactorSecret) : $user->twoFactorSecret,
                    'twoFactorTempSecret' => $user->twoFactorTempSecret ? $change($user->twoFactorTempSecret) : $user->twoFactorTempSecret,
                ]);
            }
        });
    }
};
