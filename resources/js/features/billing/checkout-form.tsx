import { Form } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { money, perMonth, saving } from './format';
import type { Gateway, Plan } from './types';

const gatewayLabels: Record<Gateway, { name: string; hint: string }> = {
    paynow: { name: 'Paynow', hint: 'EcoCash, OneMoney or bank card' },
    paypal: { name: 'PayPal', hint: 'PayPal balance or card' },
};

/**
 * Pick a plan, a period (1, 3 or 12 months) and a payment method, then
 * go to the gateway. Posting returns an external redirect.
 */
export function CheckoutForm({
    plans,
    gateways,
    action,
    currentPlanKey,
}: {
    plans: Plan[];
    gateways: Gateway[];
    /** A Wayfinder form definition, e.g. checkout.form(). */
    action: { action: string; method: 'post' };
    currentPlanKey: string;
}) {
    const paid = plans.filter((p) => !p.free && p.prices.length > 0);
    const [planKey, setPlanKey] = useState(
        paid.find((p) => p.key === currentPlanKey)?.key ?? paid[0]?.key,
    );
    const plan = paid.find((p) => p.key === planKey);
    const [priceId, setPriceId] = useState<number | undefined>(
        plan?.prices[plan.prices.length - 1]?.id,
    );
    const [gateway, setGateway] = useState<Gateway | undefined>(gateways[0]);

    if (paid.length === 0) {
        return null;
    }

    if (gateways.length === 0) {
        return (
            <p className="rounded-xl border border-dashed border-border p-4 text-sm text-muted-foreground">
                Online payment is not set up yet. Contact us to pay by bank
                transfer.
            </p>
        );
    }

    const monthly = plan?.prices.find((p) => p.months === 1);
    const switching = plan !== undefined && plan.key !== currentPlanKey;

    return (
        <Form {...action} className="grid gap-5">
            {({ processing, errors }) => (
                <>
                    {paid.length > 1 && (
                        <fieldset>
                            <legend className="mb-2 text-sm font-medium">
                                Plan
                            </legend>
                            <div className="grid gap-2 sm:grid-cols-2">
                                {paid.map((p) => (
                                    <label
                                        key={p.key}
                                        className={cn(
                                            'cursor-pointer rounded-xl border p-3 text-sm',
                                            p.key === planKey
                                                ? 'border-primary bg-primary/5'
                                                : 'border-border',
                                        )}
                                    >
                                        <input
                                            type="radio"
                                            className="sr-only"
                                            checked={p.key === planKey}
                                            onChange={() => {
                                                setPlanKey(p.key);
                                                setPriceId(
                                                    p.prices[
                                                        p.prices.length - 1
                                                    ]?.id,
                                                );
                                            }}
                                        />
                                        <span className="font-medium">
                                            {p.name}
                                        </span>
                                        {p.description && (
                                            <span className="block text-muted-foreground">
                                                {p.description}
                                            </span>
                                        )}
                                    </label>
                                ))}
                            </div>
                        </fieldset>
                    )}

                    {plan && (
                        <fieldset>
                            <legend className="mb-2 text-sm font-medium">
                                Pay for
                            </legend>
                            <div className="grid gap-2 sm:grid-cols-3">
                                {plan.prices.map((price) => {
                                    const off = saving(price, monthly);

                                    return (
                                        <label
                                            key={price.id}
                                            className={cn(
                                                'cursor-pointer rounded-xl border p-3 text-sm',
                                                price.id === priceId
                                                    ? 'border-primary bg-primary/5'
                                                    : 'border-border',
                                            )}
                                        >
                                            <input
                                                type="radio"
                                                name="plan_price_id"
                                                value={price.id}
                                                className="sr-only"
                                                checked={price.id === priceId}
                                                onChange={() =>
                                                    setPriceId(price.id)
                                                }
                                            />
                                            <span className="font-medium">
                                                {price.label}
                                            </span>
                                            <span className="block text-lg font-semibold">
                                                {money(
                                                    price.amountCents,
                                                    price.currency,
                                                )}
                                            </span>
                                            <span className="text-muted-foreground">
                                                {perMonth(price)}/month
                                                {off !== null
                                                    ? ` · save ${off}%`
                                                    : ''}
                                            </span>
                                        </label>
                                    );
                                })}
                            </div>
                            <InputError message={errors.plan_price_id} />
                        </fieldset>
                    )}

                    <fieldset>
                        <legend className="mb-2 text-sm font-medium">
                            Pay with
                        </legend>
                        <div className="grid gap-2 sm:grid-cols-2">
                            {gateways.map((g) => (
                                <label
                                    key={g}
                                    className={cn(
                                        'cursor-pointer rounded-xl border p-3 text-sm',
                                        g === gateway
                                            ? 'border-primary bg-primary/5'
                                            : 'border-border',
                                    )}
                                >
                                    <input
                                        type="radio"
                                        name="gateway"
                                        value={g}
                                        className="sr-only"
                                        checked={g === gateway}
                                        onChange={() => setGateway(g)}
                                    />
                                    <span className="font-medium">
                                        {gatewayLabels[g].name}
                                    </span>
                                    <span className="block text-muted-foreground">
                                        {gatewayLabels[g].hint}
                                    </span>
                                </label>
                            ))}
                        </div>
                        <InputError message={errors.gateway} />
                    </fieldset>

                    {switching && currentPlanKey !== '' && (
                        <p className="text-sm text-muted-foreground">
                            Switching plans starts the new plan today; any time
                            left on your current paid plan is not carried over.
                        </p>
                    )}

                    <div>
                        <Button
                            type="submit"
                            disabled={processing || !priceId || !gateway}
                        >
                            Continue to payment
                        </Button>
                        <p className="mt-2 text-xs text-muted-foreground">
                            Prepaid: nothing renews automatically. We email you
                            7 days before it ends.
                        </p>
                    </div>
                </>
            )}
        </Form>
    );
}
