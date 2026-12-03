export type Limits = {
    max_classes: number | null;
    max_students_per_class: number | null;
    max_students_total: number | null;
    max_teachers: number | null;
    managed_accounts: boolean;
    ad_free: boolean;
};

export type CurrentPlan = {
    plan: string;
    planName: string;
    paid: boolean;
    endsAt: string | null;
    limits: Limits;
};

export type PlanPrice = {
    id: number;
    months: number;
    label: string;
    amountCents: number;
    currency: string;
};

export type Plan = {
    key: string;
    name: string;
    description: string | null;
    free: boolean;
    limits: Limits;
    prices: PlanPrice[];
};

export type Gateway = 'paypal' | 'paynow';

export type PaymentRow = {
    uuid: string;
    receiptNumber: string;
    description: string;
    amountCents: number;
    currency: string;
    gateway: 'paypal' | 'paynow' | 'manual';
    status: 'pending' | 'paid' | 'failed' | 'cancelled';
    createdAt: string;
    paidAt: string | null;
};
