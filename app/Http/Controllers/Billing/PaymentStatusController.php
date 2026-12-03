<?php

namespace App\Http\Controllers\Billing;

use App\Domain\Billing\Checkout;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Lets the billing page check a pending payment (e.g. an EcoCash prompt
 * the payer is still confirming on their phone).
 */
class PaymentStatusController extends Controller
{
    public function __invoke(Request $request, Payment $payment, Checkout $checkout): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($payment->user_id === $user->id, 404);

        return response()->json(['status' => $checkout->confirm($payment)]);
    }
}
