<?php

namespace App\Services;

use App\Models\QrCode;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QrCodeTokenService
{
    public function generateForToday(User $user, ?CarbonInterface $now = null): QrCode
    {
        $now ??= now();

        return DB::transaction(function () use ($user, $now) {
            QrCode::whereDate('expires_at', $now->toDateString())
                ->where('generated_by_user_id', $user->id)
                ->where('uses_remaining', '>', 0)
                ->update(['uses_remaining' => 0]);

            $payload = sprintf(
                'QR|%s|%s|%s',
                $now->format('Ymd'),
                $user->getKey(),
                hash('sha256', Str::uuid()->toString() . Str::random(32))
            );

            return QrCode::create([
                'generated_by_user_id' => $user->id,
                'payload' => $payload,
                'expires_at' => $now->copy()->endOfDay(),
                'uses_remaining' => config('attendance.qr_max_uses', 500),
            ]);
        });
    }

    public function findValidByPayload(string $payload, ?CarbonInterface $now = null): ?QrCode
    {
        $now ??= now();

        return QrCode::query()
            ->where('payload', $payload)
            ->where('expires_at', '>=', $now)
            ->where('uses_remaining', '>', 0)
            ->first();
    }

    public function consume(QrCode $qrCode): void
    {
        $qrCode->decrement('uses_remaining');
    }
}
