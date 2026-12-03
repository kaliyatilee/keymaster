import { Head, Link } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/features/classrooms/format';
import { money } from '@/features/billing/format';
import type { PaymentRow } from '@/features/billing/types';
import { billing } from '@/routes';

type Props = {
    payment: PaymentRow & {
        payer: { name: string; email: string | null };
        school: string | null;
        reference: string | null;
    };
    seller: { name: string; url: string };
};

const gatewayNames: Record<PaymentRow['gateway'], string> = {
    paypal: 'PayPal',
    paynow: 'Paynow',
    manual: 'Bank transfer / manual',
};

export default function Receipt({ payment, seller }: Props) {
    return (
        <>
            <Head title={`Receipt ${payment.receiptNumber}`} />
            <div className="mx-auto w-full max-w-2xl p-4 md:p-6">
                <div className="mb-4 flex justify-between print:hidden">
                    <Link
                        href={billing()}
                        className="text-sm text-muted-foreground hover:text-foreground"
                    >
                        ← Billing
                    </Link>
                    <Button variant="outline" onClick={() => window.print()}>
                        <Printer aria-hidden="true" /> Print
                    </Button>
                </div>
                <article className="rounded-2xl border border-border bg-card p-8 print:border-0">
                    <header className="flex justify-between gap-4">
                        <div>
                            <h1 className="text-2xl font-semibold">Receipt</h1>
                            <p className="text-sm text-muted-foreground">
                                No. {payment.receiptNumber}
                            </p>
                        </div>
                        <div className="text-right text-sm">
                            <p className="font-semibold">{seller.name}</p>
                            <p className="text-muted-foreground">
                                {seller.url}
                            </p>
                        </div>
                    </header>
                    <dl className="mt-8 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                        <dt className="text-muted-foreground">Paid by</dt>
                        <dd>
                            {payment.payer.name}
                            {payment.payer.email
                                ? ` (${payment.payer.email})`
                                : ''}
                        </dd>
                        {payment.school && (
                            <>
                                <dt className="text-muted-foreground">
                                    School
                                </dt>
                                <dd>{payment.school}</dd>
                            </>
                        )}
                        <dt className="text-muted-foreground">Date</dt>
                        <dd>
                            {formatDateTime(
                                payment.paidAt ?? payment.createdAt,
                            )}
                        </dd>
                        <dt className="text-muted-foreground">Method</dt>
                        <dd>{gatewayNames[payment.gateway]}</dd>
                        {payment.reference && (
                            <>
                                <dt className="text-muted-foreground">
                                    Reference
                                </dt>
                                <dd className="font-mono text-xs">
                                    {payment.reference}
                                </dd>
                            </>
                        )}
                        <dt className="text-muted-foreground">Status</dt>
                        <dd className="capitalize">{payment.status}</dd>
                    </dl>
                    <div className="mt-8 flex justify-between border-t border-border pt-4">
                        <span>{payment.description}</span>
                        <span className="font-semibold tabular-nums">
                            {money(payment.amountCents, payment.currency)}
                        </span>
                    </div>
                </article>
            </div>
        </>
    );
}

Receipt.layout = {
    breadcrumbs: [{ title: 'Billing', href: billing() }],
};
