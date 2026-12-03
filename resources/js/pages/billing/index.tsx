import { Head, Link, router } from '@inertiajs/react';
import { CreditCard } from 'lucide-react';
import { useEffect } from 'react';
import { Badge } from '@/components/ui/badge';
import {
    EmptyState,
    PageHeader,
    Panel,
} from '@/features/classrooms/components';
import { formatDate, formatDateTime } from '@/features/classrooms/format';
import { CheckoutForm } from '@/features/billing/checkout-form';
import { limitLines, money } from '@/features/billing/format';
import type {
    CurrentPlan,
    Gateway,
    PaymentRow,
    Plan,
} from '@/features/billing/types';
import { postJson } from '@/lib/http';
import { billing } from '@/routes';
import { checkout, receipt, status as paymentStatus } from '@/routes/billing';

type Props = {
    individual: {
        current: CurrentPlan;
        usage: { classes: number; largestClass: number };
        plans: Plan[];
    } | null;
    school: {
        id: number;
        name: string;
        isAdmin: boolean;
        current: CurrentPlan;
        usage: { teachers: number; students: number };
        plans: Plan[];
    } | null;
    gateways: Gateway[];
    payments: PaymentRow[];
    pendingPayment: string | null;
};

function PlanSummary({
    current,
    audience,
    usage,
}: {
    current: CurrentPlan;
    audience: 'individual' | 'school';
    usage: string;
}) {
    return (
        <div className="grid gap-4 p-5 sm:grid-cols-2">
            <div>
                <p className="flex items-center gap-2 text-lg font-semibold">
                    {current.planName}
                    <Badge variant={current.paid ? 'default' : 'secondary'}>
                        {current.paid ? 'Paid' : 'Free'}
                    </Badge>
                </p>
                <p className="text-sm text-muted-foreground">
                    {current.endsAt
                        ? `Paid until ${formatDate(current.endsAt)}`
                        : 'No end date'}
                </p>
                <p className="mt-3 text-sm">Using: {usage}</p>
            </div>
            <ul className="space-y-1 text-sm text-muted-foreground">
                {limitLines(current.limits, audience).map((line) => (
                    <li key={line}>• {line}</li>
                ))}
            </ul>
        </div>
    );
}

const statusVariant: Record<
    PaymentRow['status'],
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    paid: 'default',
    pending: 'outline',
    failed: 'destructive',
    cancelled: 'secondary',
};

export default function BillingPage({
    individual,
    school,
    gateways,
    payments,
    pendingPayment,
}: Props) {
    // A Paynow payment (e.g. an EcoCash prompt) can confirm a little later.
    useEffect(() => {
        if (!pendingPayment) {
            return;
        }

        let tries = 0;
        const timer = window.setInterval(async () => {
            tries++;

            try {
                const result = await postJson<{ status: string }>(
                    paymentStatus(pendingPayment).url,
                    {},
                );

                if (
                    !result.ok ||
                    result.data.status !== 'pending' ||
                    tries >= 20
                ) {
                    window.clearInterval(timer);
                    router.visit(billing().url, { preserveScroll: true });
                }
            } catch {
                window.clearInterval(timer);
            }
        }, 6000);

        return () => window.clearInterval(timer);
    }, [pendingPayment]);

    return (
        <>
            <Head title="Billing" />
            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Billing"
                    description="Prepaid plans for 1, 3 or 12 months. Nothing renews automatically."
                />

                {pendingPayment && (
                    <div
                        role="status"
                        className="rounded-2xl border border-primary/30 bg-primary/5 p-4 text-sm"
                    >
                        Waiting for the payment provider to confirm your
                        payment. If you are paying with EcoCash or OneMoney,
                        approve the prompt on your phone. This page checks
                        automatically.
                    </div>
                )}

                {school && (
                    <Panel title={`School plan · ${school.name}`}>
                        <PlanSummary
                            current={school.current}
                            audience="school"
                            usage={`${school.usage.teachers} teachers, ${school.usage.students} students`}
                        />
                        {school.isAdmin ? (
                            <div className="border-t border-border p-5">
                                <h3 className="mb-4 font-medium">
                                    {school.current.paid
                                        ? 'Renew or change plan'
                                        : 'Upgrade the school'}
                                </h3>
                                <CheckoutForm
                                    plans={school.plans}
                                    gateways={gateways}
                                    action={checkout.form()}
                                    currentPlanKey={
                                        school.current.paid
                                            ? school.current.plan
                                            : ''
                                    }
                                />
                            </div>
                        ) : (
                            <p className="border-t border-border p-5 text-sm text-muted-foreground">
                                Your classes use your school's plan. Your school
                                administrator manages payments.
                            </p>
                        )}
                    </Panel>
                )}

                {individual && (
                    <Panel title="Your plan">
                        <PlanSummary
                            current={individual.current}
                            audience="individual"
                            usage={`${individual.usage.classes} ${individual.usage.classes === 1 ? 'class' : 'classes'}, largest has ${individual.usage.largestClass} students`}
                        />
                        <div className="border-t border-border p-5">
                            <h3 className="mb-4 font-medium">
                                {individual.current.paid
                                    ? 'Renew or change plan'
                                    : 'Upgrade'}
                            </h3>
                            <CheckoutForm
                                plans={individual.plans}
                                gateways={gateways}
                                action={checkout.form()}
                                currentPlanKey={
                                    individual.current.paid
                                        ? individual.current.plan
                                        : ''
                                }
                            />
                        </div>
                    </Panel>
                )}

                <Panel title="Payments">
                    {payments.length === 0 ? (
                        <EmptyState>No payments yet.</EmptyState>
                    ) : (
                        <ul className="divide-y divide-border text-sm">
                            {payments.map((p) => (
                                <li
                                    key={p.uuid}
                                    className="flex flex-wrap items-center justify-between gap-3 px-5 py-3"
                                >
                                    <span className="flex min-w-0 items-center gap-2">
                                        <CreditCard
                                            className="size-4 shrink-0 text-muted-foreground"
                                            aria-hidden="true"
                                        />
                                        <span className="min-w-0">
                                            <span className="block truncate">
                                                {p.description}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {formatDateTime(p.createdAt)} ·{' '}
                                                {p.gateway}
                                            </span>
                                        </span>
                                    </span>
                                    <span className="flex items-center gap-3">
                                        <span className="tabular-nums">
                                            {money(p.amountCents, p.currency)}
                                        </span>
                                        <Badge
                                            variant={statusVariant[p.status]}
                                            className="capitalize"
                                        >
                                            {p.status}
                                        </Badge>
                                        {p.status === 'paid' && (
                                            <Link
                                                href={receipt(p.uuid)}
                                                className="text-primary hover:underline"
                                            >
                                                Receipt
                                            </Link>
                                        )}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>
        </>
    );
}

BillingPage.layout = {
    breadcrumbs: [{ title: 'Billing', href: billing() }],
};
