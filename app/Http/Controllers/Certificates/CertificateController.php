<?php

namespace App\Http\Controllers\Certificates;

use App\Domain\Billing\Checkout;
use App\Domain\Billing\PaymentService;
use App\Domain\Certificates\CertificateIssuer;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\TypingAttempt;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CertificateController extends Controller
{
    public function index(Request $request, CertificateIssuer $issuer, Checkout $checkout): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('certificates/index', [
            'certificates' => $user->certificates()->latest('issued_at')->get()
                ->map(fn (Certificate $c) => self::present($c))->values()->all(),
            'eligible' => $issuer->eligibleAttempts($user)->map(fn (TypingAttempt $a) => [
                'id' => $a->id,
                'netWpm' => (float) $a->net_wpm,
                'accuracy' => (float) $a->accuracy,
                'takenAt' => $a->created_at->toISOString(),
            ])->values()->all(),
            'priceCents' => CertificateIssuer::priceCents(),
            'minAccuracy' => CertificateIssuer::minAccuracy(),
            'durationSeconds' => CertificateIssuer::DURATION_SECONDS,
            'claimDays' => CertificateIssuer::CLAIM_DAYS,
            'gateways' => $checkout->availableGateways(),
            'nameOnCertificate' => $user->name,
        ]);
    }

    public function test(): Response
    {
        return Inertia::render('certificates/test', [
            'request' => ['type' => 'certificate'],
            'durationSeconds' => CertificateIssuer::DURATION_SECONDS,
            'minAccuracy' => CertificateIssuer::minAccuracy(),
        ]);
    }

    public function checkout(Request $request, CertificateIssuer $issuer, PaymentService $payments, Checkout $checkout): HttpResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validate([
            'attempt_id' => ['required', 'integer'],
            'gateway' => ['required', Rule::in(['paypal', 'paynow'])],
        ]);

        $attempt = $issuer->eligibleAttempt($user, (int) $data['attempt_id']);
        $payment = $payments->forCertificate($user, $attempt, (string) $data['gateway']);

        return Inertia::location($checkout->start($payment));
    }

    /** Public verification page, linked from the certificate's QR code. */
    public function verify(Certificate $certificate): Response
    {
        return Inertia::render('public/certificate', [
            'certificate' => self::present($certificate),
            'verifyUrl' => route('certificates.verify', $certificate),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function present(Certificate $certificate): array
    {
        return [
            'code' => $certificate->code,
            'name' => $certificate->name,
            'netWpm' => (float) $certificate->net_wpm,
            'accuracy' => (float) $certificate->accuracy,
            'durationSeconds' => $certificate->duration_seconds,
            'issuedAt' => $certificate->issued_at->toISOString(),
            'valid' => $certificate->isValid(),
            'verifyUrl' => route('certificates.verify', $certificate),
        ];
    }
}
