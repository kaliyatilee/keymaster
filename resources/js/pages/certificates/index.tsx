import { Form, Head, Link } from '@inertiajs/react';
import { BadgeCheck, ExternalLink, Timer } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    EmptyState,
    PageHeader,
    Panel,
} from '@/features/classrooms/components';
import { formatDateTime } from '@/features/classrooms/format';
import type { CertificateData } from '@/features/billing/certificate-card';
import { money } from '@/features/billing/format';
import type { Gateway } from '@/features/billing/types';
import { certificates } from '@/routes';
import { checkout, test } from '@/routes/certificates';

type Props = {
    certificates: CertificateData[];
    eligible: {
        id: number;
        netWpm: number;
        accuracy: number;
        takenAt: string;
    }[];
    priceCents: number;
    minAccuracy: number;
    durationSeconds: number;
    claimDays: number;
    gateways: Gateway[];
    nameOnCertificate: string;
};

export default function Certificates(props: Props) {
    const [gateway, setGateway] = useState<Gateway | undefined>(
        props.gateways[0],
    );

    return (
        <>
            <Head title="Certificates" />
            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Typing certificates"
                    description="Prove your typing speed to employers and colleges with a certificate they can check online."
                />

                <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-primary/30 bg-primary/5 p-5">
                    <div className="max-w-xl text-sm">
                        <p className="flex items-center gap-2 text-base font-semibold">
                            <Timer
                                className="size-5 text-primary"
                                aria-hidden="true"
                            />
                            {props.durationSeconds / 60}-minute certificate test
                        </p>
                        <p className="mt-1 text-muted-foreground">
                            Free to take as often as you like. Results with at
                            least {props.minAccuracy}% accuracy can be turned
                            into a certificate within {props.claimDays} days for{' '}
                            {money(props.priceCents)}. The name on the
                            certificate is{' '}
                            <span className="font-medium text-foreground">
                                {props.nameOnCertificate}
                            </span>{' '}
                            (change it in your profile first if needed).
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={test()}>Take the test</Link>
                    </Button>
                </div>

                <Panel title="Results you can certify">
                    {props.eligible.length === 0 ? (
                        <EmptyState>
                            No qualifying results yet. Take the certificate
                            test; results with at least {props.minAccuracy}%
                            accuracy appear here.
                        </EmptyState>
                    ) : props.gateways.length === 0 ? (
                        <EmptyState>
                            Online payment is not set up yet.
                        </EmptyState>
                    ) : (
                        <>
                            <fieldset className="flex flex-wrap gap-4 border-b border-border px-5 py-3 text-sm">
                                <legend className="sr-only">Pay with</legend>
                                <span className="font-medium">Pay with:</span>
                                {props.gateways.map((g) => (
                                    <label
                                        key={g}
                                        className="flex items-center gap-2"
                                    >
                                        <input
                                            type="radio"
                                            checked={gateway === g}
                                            onChange={() => setGateway(g)}
                                        />
                                        {g === 'paynow'
                                            ? 'Paynow (EcoCash, OneMoney, card)'
                                            : 'PayPal'}
                                    </label>
                                ))}
                            </fieldset>
                            <ul className="divide-y divide-border text-sm">
                                {props.eligible.map((a) => (
                                    <li
                                        key={a.id}
                                        className="flex flex-wrap items-center justify-between gap-3 px-5 py-3"
                                    >
                                        <span>
                                            <span className="text-lg font-semibold tabular-nums">
                                                {Math.round(a.netWpm)} WPM
                                            </span>{' '}
                                            <span className="text-muted-foreground">
                                                at {a.accuracy}% ·{' '}
                                                {formatDateTime(a.takenAt)}
                                            </span>
                                        </span>
                                        <Form
                                            {...checkout.form()}
                                            transform={(data) => ({
                                                ...data,
                                                gateway,
                                            })}
                                        >
                                            {({ processing, errors }) => (
                                                <>
                                                    <input
                                                        type="hidden"
                                                        name="attempt_id"
                                                        value={a.id}
                                                    />
                                                    <Button
                                                        type="submit"
                                                        size="sm"
                                                        disabled={
                                                            processing ||
                                                            !gateway
                                                        }
                                                    >
                                                        Get certificate ·{' '}
                                                        {money(
                                                            props.priceCents,
                                                        )}
                                                    </Button>
                                                    <InputError
                                                        message={
                                                            errors.attempt ??
                                                            errors.gateway
                                                        }
                                                    />
                                                </>
                                            )}
                                        </Form>
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}
                </Panel>

                <Panel title="Your certificates">
                    {props.certificates.length === 0 ? (
                        <EmptyState>No certificates yet.</EmptyState>
                    ) : (
                        <ul className="divide-y divide-border text-sm">
                            {props.certificates.map((c) => (
                                <li
                                    key={c.code}
                                    className="flex flex-wrap items-center justify-between gap-3 px-5 py-3"
                                >
                                    <span className="flex items-center gap-2">
                                        <BadgeCheck
                                            className="size-4 text-primary"
                                            aria-hidden="true"
                                        />
                                        <span className="font-semibold tabular-nums">
                                            {Math.round(c.netWpm)} WPM
                                        </span>
                                        <span className="text-muted-foreground">
                                            {c.accuracy}% ·{' '}
                                            {formatDateTime(c.issuedAt)} ·{' '}
                                            {c.code}
                                        </span>
                                    </span>
                                    <a
                                        href={c.verifyUrl}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-1 text-primary hover:underline"
                                    >
                                        View and print{' '}
                                        <ExternalLink
                                            className="size-3.5"
                                            aria-hidden="true"
                                        />
                                    </a>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>
        </>
    );
}

Certificates.layout = {
    breadcrumbs: [{ title: 'Certificates', href: certificates() }],
};
