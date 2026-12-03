import { Head, Link } from '@inertiajs/react';
import { BadgeCheck, Check, School, User } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { limitLines, money, perMonth, saving } from '@/features/billing/format';
import type { Plan } from '@/features/billing/types';
import PublicLayout from '@/layouts/public-layout';
import { cn } from '@/lib/utils';
import { register } from '@/routes';
import { register as registerSchool } from '@/routes/schools';

type Props = {
    individualPlans: Plan[];
    schoolPlans: Plan[];
    certificatePriceCents: number;
};

const periods = [
    { months: 1, label: 'Monthly' },
    { months: 3, label: '3 months' },
    { months: 12, label: 'Yearly' },
];

function PlanCard({
    plan,
    months,
    audience,
    cta,
}: {
    plan: Plan;
    months: number;
    audience: 'individual' | 'school';
    cta: { href: string; label: string };
}) {
    const price = plan.prices.find((p) => p.months === months);
    const monthly = plan.prices.find((p) => p.months === 1);
    const off = price ? saving(price, monthly) : null;

    return (
        <li className="flex flex-col rounded-2xl border border-border bg-card p-6">
            <h3 className="text-lg font-semibold">{plan.name}</h3>
            {plan.description && (
                <p className="mt-1 text-sm text-muted-foreground">
                    {plan.description}
                </p>
            )}
            <p className="mt-4">
                {plan.free ? (
                    <span className="text-3xl font-semibold">Free</span>
                ) : price ? (
                    <>
                        <span className="text-3xl font-semibold">
                            {money(price.amountCents, price.currency)}
                        </span>{' '}
                        <span className="text-sm text-muted-foreground">
                            for {price.label}
                        </span>
                        {price.months > 1 && (
                            <span className="mt-1 flex items-center gap-2 text-sm text-muted-foreground">
                                {perMonth(price)} a month
                                {off !== null && (
                                    <Badge variant="secondary">
                                        Save {off}%
                                    </Badge>
                                )}
                            </span>
                        )}
                    </>
                ) : (
                    <span className="text-muted-foreground">
                        Not available for this period
                    </span>
                )}
            </p>
            <ul className="mt-5 flex-1 space-y-2 text-sm">
                {limitLines(plan.limits, audience).map((line) => (
                    <li key={line} className="flex gap-2">
                        <Check
                            className="mt-0.5 size-4 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        {line}
                    </li>
                ))}
            </ul>
            <Button
                asChild
                className="mt-6"
                variant={plan.free ? 'outline' : 'default'}
            >
                <Link href={cta.href}>{cta.label}</Link>
            </Button>
        </li>
    );
}

export default function Pricing({
    individualPlans,
    schoolPlans,
    certificatePriceCents,
}: Props) {
    const [months, setMonths] = useState(12);

    return (
        <PublicLayout>
            <Head title="Pricing">
                <meta
                    name="description"
                    content="TypingLeague is free for learners. Plans for tutors and schools, paid monthly, every 3 months or yearly with PayPal or Paynow."
                />
            </Head>
            <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6">
                <div className="mx-auto max-w-2xl text-center">
                    <h1 className="text-4xl font-semibold tracking-tight">
                        Free to learn. Simple plans to teach.
                    </h1>
                    <p className="mt-4 text-lg text-muted-foreground">
                        Lessons, tests, challenges and leaderboards are free for
                        every learner. Teachers and schools pay only for bigger
                        classes and school tools. Pay with PayPal or Paynow
                        (EcoCash, OneMoney or card); plans are prepaid and never
                        renew without you.
                    </p>
                </div>

                <div
                    role="radiogroup"
                    aria-label="Billing period"
                    className="mx-auto mt-10 flex w-fit rounded-full border border-border bg-card p-1"
                >
                    {periods.map((period) => (
                        <button
                            key={period.months}
                            type="button"
                            role="radio"
                            aria-checked={months === period.months}
                            onClick={() => setMonths(period.months)}
                            className={cn(
                                'rounded-full px-4 py-1.5 text-sm font-medium transition-colors',
                                months === period.months
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {period.label}
                        </button>
                    ))}
                </div>

                <section aria-labelledby="teachers-heading" className="mt-12">
                    <h2
                        id="teachers-heading"
                        className="flex items-center gap-2 text-xl font-semibold"
                    >
                        <User
                            className="size-5 text-primary"
                            aria-hidden="true"
                        />
                        Tutors and independent teachers
                    </h2>
                    <ul className="mt-4 grid gap-4 md:grid-cols-2">
                        {individualPlans.map((plan) => (
                            <PlanCard
                                key={plan.key}
                                plan={plan}
                                months={months}
                                audience="individual"
                                cta={{
                                    href: register().url,
                                    label: plan.free
                                        ? 'Start free'
                                        : `Get ${plan.name}`,
                                }}
                            />
                        ))}
                    </ul>
                </section>

                <section aria-labelledby="schools-heading" className="mt-12">
                    <h2
                        id="schools-heading"
                        className="flex items-center gap-2 text-xl font-semibold"
                    >
                        <School
                            className="size-5 text-primary"
                            aria-hidden="true"
                        />
                        Schools
                    </h2>
                    <ul className="mt-4 grid gap-4 md:grid-cols-3">
                        {schoolPlans.map((plan) => (
                            <PlanCard
                                key={plan.key}
                                plan={plan}
                                months={months}
                                audience="school"
                                cta={{
                                    href: registerSchool().url,
                                    label: plan.free
                                        ? 'Register your school'
                                        : `Choose ${plan.name}`,
                                }}
                            />
                        ))}
                    </ul>
                    <p className="mt-3 text-sm text-muted-foreground">
                        Register your school free, add your teachers, then
                        upgrade from the Billing page when you need more. Paying
                        by bank transfer? Contact us for an invoice.
                    </p>
                </section>

                <section
                    aria-labelledby="certificates-heading"
                    className="mt-12 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-primary/30 bg-primary/5 p-6"
                >
                    <div>
                        <h2
                            id="certificates-heading"
                            className="flex items-center gap-2 text-xl font-semibold"
                        >
                            <BadgeCheck
                                className="size-5 text-primary"
                                aria-hidden="true"
                            />
                            Verified typing certificate
                        </h2>
                        <p className="mt-1 max-w-xl text-sm text-muted-foreground">
                            Take a 2-minute test and get a certificate with a QR
                            code employers can scan to check your speed and
                            accuracy. {money(certificatePriceCents)} per
                            certificate; the test is free.
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={register().url}>Create a free account</Link>
                    </Button>
                </section>
            </div>
        </PublicLayout>
    );
}
