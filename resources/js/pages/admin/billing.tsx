import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { StatCard } from '@/components/dashboard/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { money } from '@/features/billing/format';
import type { PaymentRow } from '@/features/billing/types';
import {
    EmptyState,
    PageHeader,
    Panel,
} from '@/features/classrooms/components';
import {
    formatDate,
    formatDateTime,
    selectClass,
} from '@/features/classrooms/format';
import { billing, dashboard } from '@/routes/admin';
import { record } from '@/routes/admin/billing';
import { receipt } from '@/routes/billing';
import { CreditCard, Users } from 'lucide-react';

type Props = {
    payments: (PaymentRow & { payer: string; school: string | null })[];
    status: string | null;
    totals: { paidThisMonthCents: number; activeSubscriptions: number };
    expiringSoon: { id: number; plan: string; owner: string; endsAt: string }[];
    prices: { id: number; label: string; audience: 'individual' | 'school' }[];
};

const filters = [null, 'paid', 'pending', 'failed', 'cancelled'] as const;

export default function AdminBilling({
    payments,
    status,
    totals,
    expiringSoon,
    prices,
}: Props) {
    const [priceId, setPriceId] = useState<number | undefined>(prices[0]?.id);
    const audience =
        prices.find((p) => p.id === priceId)?.audience ?? 'individual';

    return (
        <>
            <Head title="Billing" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Billing"
                    description="Payments from PayPal, Paynow and manual records."
                />

                <div className="grid gap-4 sm:grid-cols-2">
                    <StatCard
                        icon={CreditCard}
                        label="Paid this month"
                        value={money(totals.paidThisMonthCents)}
                    />
                    <StatCard
                        icon={Users}
                        label="Active paid plans"
                        value={String(totals.activeSubscriptions)}
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Panel title="Record a manual payment">
                        <Form
                            {...record.form()}
                            resetOnSuccess
                            className="grid gap-4 p-5"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <p className="text-sm text-muted-foreground">
                                        For bank transfers, cash or invoices.
                                        The plan is applied straight away and
                                        the payment is audited.
                                    </p>
                                    <div className="grid gap-2">
                                        <Label htmlFor="plan_price_id">
                                            Plan and period
                                        </Label>
                                        <select
                                            id="plan_price_id"
                                            name="plan_price_id"
                                            className={selectClass}
                                            value={priceId}
                                            onChange={(e) =>
                                                setPriceId(
                                                    Number(e.target.value),
                                                )
                                            }
                                        >
                                            {prices.map((p) => (
                                                <option key={p.id} value={p.id}>
                                                    {p.label}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errors.plan_price_id}
                                        />
                                    </div>
                                    {audience === 'school' ? (
                                        <div className="grid gap-2">
                                            <Label htmlFor="school_id">
                                                School ID
                                            </Label>
                                            <Input
                                                id="school_id"
                                                name="school_id"
                                                type="number"
                                                min={1}
                                                required
                                            />
                                            <InputError
                                                message={errors.school_id}
                                            />
                                        </div>
                                    ) : (
                                        <div className="grid gap-2">
                                            <Label htmlFor="username">
                                                Username
                                            </Label>
                                            <Input
                                                id="username"
                                                name="username"
                                                required
                                            />
                                            <InputError
                                                message={errors.username}
                                            />
                                        </div>
                                    )}
                                    <div className="grid grid-cols-2 gap-3">
                                        <div className="grid gap-2">
                                            <Label htmlFor="method">
                                                Method
                                            </Label>
                                            <select
                                                id="method"
                                                name="method"
                                                className={selectClass}
                                            >
                                                <option value="bank_transfer">
                                                    Bank transfer
                                                </option>
                                                <option value="cash">
                                                    Cash
                                                </option>
                                                <option value="other">
                                                    Other
                                                </option>
                                            </select>
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="amount">
                                                Amount (USD, optional)
                                            </Label>
                                            <Input
                                                id="amount"
                                                name="amount"
                                                type="number"
                                                step="0.01"
                                                min={0}
                                            />
                                            <InputError
                                                message={errors.amount}
                                            />
                                        </div>
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="reference">
                                            Reference
                                        </Label>
                                        <Input
                                            id="reference"
                                            name="reference"
                                            required
                                            maxLength={100}
                                            placeholder="Bank reference or invoice number"
                                        />
                                        <InputError
                                            message={errors.reference}
                                        />
                                    </div>
                                    <div>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Record payment
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </Panel>

                    <Panel title="Ending in the next 14 days">
                        {expiringSoon.length === 0 ? (
                            <EmptyState>Nothing ending soon.</EmptyState>
                        ) : (
                            <ul className="divide-y divide-border text-sm">
                                {expiringSoon.map((s) => (
                                    <li
                                        key={s.id}
                                        className="flex justify-between gap-3 px-5 py-2.5"
                                    >
                                        <span>
                                            {s.owner}{' '}
                                            <span className="text-muted-foreground">
                                                · {s.plan}
                                            </span>
                                        </span>
                                        <span className="text-muted-foreground">
                                            {formatDate(s.endsAt)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>

                <Panel
                    title="Payments"
                    action={
                        <span className="flex gap-1">
                            {filters.map((f) => (
                                <Link
                                    key={f ?? 'all'}
                                    href={`${billing().url}${f ? `?status=${f}` : ''}`}
                                    className={`rounded-md px-2 py-1 text-xs capitalize ${status === f ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'}`}
                                >
                                    {f ?? 'all'}
                                </Link>
                            ))}
                        </span>
                    }
                >
                    {payments.length === 0 ? (
                        <EmptyState>No payments.</EmptyState>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="text-left text-muted-foreground">
                                    <tr className="border-b border-border">
                                        <th
                                            scope="col"
                                            className="px-5 py-2 font-medium"
                                        >
                                            Date
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 font-medium"
                                        >
                                            Payer
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 font-medium"
                                        >
                                            For
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 font-medium"
                                        >
                                            Method
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right font-medium"
                                        >
                                            Amount
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-5 py-2 font-medium"
                                        >
                                            Status
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {payments.map((p) => (
                                        <tr key={p.uuid}>
                                            <td className="px-5 py-2.5 whitespace-nowrap">
                                                {formatDateTime(p.createdAt)}
                                            </td>
                                            <td className="px-3 py-2.5">
                                                @{p.payer}
                                                {p.school && (
                                                    <span className="block text-xs text-muted-foreground">
                                                        {p.school}
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-3 py-2.5">
                                                {p.description}
                                            </td>
                                            <td className="px-3 py-2.5 capitalize">
                                                {p.gateway}
                                            </td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {money(
                                                    p.amountCents,
                                                    p.currency,
                                                )}
                                            </td>
                                            <td className="px-5 py-2.5">
                                                {p.status === 'paid' ? (
                                                    <Link
                                                        href={receipt(p.uuid)}
                                                    >
                                                        <Badge>Paid</Badge>
                                                    </Link>
                                                ) : (
                                                    <Badge
                                                        variant="outline"
                                                        className="capitalize"
                                                    >
                                                        {p.status}
                                                    </Badge>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </Panel>
            </div>
        </>
    );
}

AdminBilling.layout = {
    breadcrumbs: [
        { title: 'Admin', href: dashboard() },
        { title: 'Billing', href: billing() },
    ],
};
