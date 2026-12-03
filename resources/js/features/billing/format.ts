import type { Limits, PlanPrice } from './types';

export function money(cents: number, currency = 'USD'): string {
    return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency,
        minimumFractionDigits: cents % 100 === 0 ? 0 : 2,
    }).format(cents / 100);
}

/** Price per month, for comparing 1, 3 and 12-month options. */
export function perMonth(price: PlanPrice): string {
    return money(Math.round(price.amountCents / price.months), price.currency);
}

/** Saving against paying monthly, as a whole percentage, or null. */
export function saving(
    price: PlanPrice,
    monthly: PlanPrice | undefined,
): number | null {
    if (!monthly || price.months === 1) {
        return null;
    }

    const full = monthly.amountCents * price.months;
    const percent = Math.round(((full - price.amountCents) / full) * 100);

    return percent > 0 ? percent : null;
}

function limit(value: number | null, unit: string): string {
    return value === null ? `Unlimited ${unit}` : `${value} ${unit}`;
}

/** Human-readable plan features, in a fixed order. */
export function limitLines(
    limits: Limits,
    audience: 'individual' | 'school',
): string[] {
    const lines =
        audience === 'school'
            ? [
                  limit(limits.max_teachers, 'teachers'),
                  limit(limits.max_students_total, 'students'),
                  limits.max_classes === null
                      ? 'Unlimited classes'
                      : limit(limits.max_classes, 'classes'),
              ]
            : [
                  limit(
                      limits.max_classes,
                      limits.max_classes === 1 ? 'class' : 'classes',
                  ),
                  limit(limits.max_students_per_class, 'students per class'),
              ];

    lines.push(
        limits.managed_accounts
            ? 'Student logins for children without email'
            : 'Students join with a code (own accounts)',
    );
    lines.push(limits.ad_free ? 'No ads' : 'Ads for adult users');

    return lines;
}
