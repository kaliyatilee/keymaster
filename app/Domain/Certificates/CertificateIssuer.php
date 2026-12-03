<?php

namespace App\Domain\Certificates;

use App\Models\Certificate;
use App\Models\Payment;
use App\Models\TypingAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Verified typing certificates. Only a validated, completed attempt from a
 * certificate test (a server-issued 2-minute timed test) can be certified,
 * at or above the minimum accuracy, within 7 days, once.
 */
class CertificateIssuer
{
    public const MODE = 'certificate';

    public const DURATION_SECONDS = 120;

    public const CLAIM_DAYS = 7;

    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function minAccuracy(): float
    {
        return (float) config('keymaster.certificates.min_accuracy', 85);
    }

    public static function priceCents(): int
    {
        return (int) config('keymaster.certificates.price_cents', 300);
    }

    /**
     * Attempts the user can still turn into a certificate.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, TypingAttempt>
     */
    public function eligibleAttempts(User $user): \Illuminate\Database\Eloquent\Collection
    {
        return $this->eligibleQuery($user)->orderByDesc('typing_attempts.net_wpm')->limit(10)->get();
    }

    public function eligibleAttempt(User $user, int $attemptId): TypingAttempt
    {
        $attempt = $this->eligibleQuery($user)->where('typing_attempts.id', $attemptId)->first();

        if ($attempt === null) {
            throw ValidationException::withMessages(['attempt' => 'That result cannot be certified. Use a certificate test from the last '.self::CLAIM_DAYS.' days with at least '.self::minAccuracy().'% accuracy.']);
        }

        return $attempt;
    }

    public function issue(TypingAttempt $attempt, ?Payment $payment = null): Certificate
    {
        return DB::transaction(function () use ($attempt, $payment) {
            $existing = Certificate::query()->where('typing_attempt_id', $attempt->id)->lockForUpdate()->first();

            if ($existing !== null) {
                return $existing;
            }

            $user = User::query()->whereKey($attempt->user_id)->firstOrFail();

            $certificate = new Certificate;
            $certificate->forceFill([
                'code' => $this->code(),
                'user_id' => $user->id,
                'typing_attempt_id' => $attempt->id,
                'payment_id' => $payment?->id,
                'name' => $user->name,
                'net_wpm' => $attempt->net_wpm,
                'accuracy' => $attempt->accuracy,
                'duration_seconds' => self::DURATION_SECONDS,
                'issued_at' => now(),
            ])->save();

            return $certificate;
        });
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<TypingAttempt>
     */
    private function eligibleQuery(User $user): \Illuminate\Database\Eloquent\Builder
    {
        return TypingAttempt::query()
            ->select('typing_attempts.*')
            ->join('typing_sessions', 'typing_sessions.id', '=', 'typing_attempts.session_id')
            ->where('typing_attempts.user_id', $user->id)
            ->where('typing_sessions.mode', self::MODE)
            ->where('typing_attempts.validation_status', 'valid')
            ->where('typing_attempts.completed', true)
            ->where('typing_attempts.accuracy', '>=', self::minAccuracy())
            ->where('typing_attempts.created_at', '>=', now()->subDays(self::CLAIM_DAYS))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('certificates')->whereColumn('certificates.typing_attempt_id', 'typing_attempts.id'));
    }

    private function code(): string
    {
        do {
            $code = '';

            for ($i = 0; $i < 10; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (Certificate::query()->where('code', $code)->exists());

        return $code;
    }
}
