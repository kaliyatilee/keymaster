import { describe, expect, it } from 'vitest';
import { limitLines, money, perMonth, saving } from './format';

const monthly = {
    id: 1,
    months: 1,
    label: '1 month',
    amountCents: 500,
    currency: 'USD',
};
const quarterly = {
    id: 2,
    months: 3,
    label: '3 months',
    amountCents: 1350,
    currency: 'USD',
};
const yearly = {
    id: 3,
    months: 12,
    label: '1 year',
    amountCents: 4800,
    currency: 'USD',
};

describe('billing formatting', () => {
    it('formats money and monthly equivalents', () => {
        expect(money(500)).toMatch(/5/);
        expect(money(1350)).toMatch(/13[.,]50/);
        expect(perMonth(yearly)).toMatch(/4/);
    });

    it('works out savings against monthly', () => {
        expect(saving(monthly, monthly)).toBeNull();
        expect(saving(quarterly, monthly)).toBe(10);
        expect(saving(yearly, monthly)).toBe(20);
        expect(saving(yearly, undefined)).toBeNull();
    });

    it('describes limits for each audience', () => {
        const free = {
            max_classes: 1,
            max_students_per_class: 5,
            max_students_total: null,
            max_teachers: 1,
            managed_accounts: false,
            ad_free: false,
        };

        expect(limitLines(free, 'individual')).toEqual([
            '1 class',
            '5 students per class',
            'Students join with a code (own accounts)',
            'Ads for adult users',
        ]);
        expect(
            limitLines(
                {
                    ...free,
                    max_teachers: 10,
                    max_students_total: 300,
                    max_classes: null,
                    managed_accounts: true,
                    ad_free: true,
                },
                'school',
            ),
        ).toEqual([
            '10 teachers',
            '300 students',
            'Unlimited classes',
            'Student logins for children without email',
            'No ads',
        ]);
    });
});
