<?php

namespace App\Http\Controllers\Public;

use App\Domain\Billing\BillingPresenter;
use App\Domain\Certificates\CertificateIssuer;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class PricingController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/pricing', [
            'individualPlans' => BillingPresenter::plans('individual'),
            'schoolPlans' => BillingPresenter::plans('school'),
            'certificatePriceCents' => CertificateIssuer::priceCents(),
        ]);
    }
}
