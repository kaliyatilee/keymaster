import { Form, Head, Link } from '@inertiajs/react';
import { Building2, UserPlus } from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Progress } from '@/components/ui/progress';
import { formatDate } from '@/features/classrooms/format';
import { PageHeader, Panel } from '@/features/classrooms/components';
import type { CurrentPlan } from '@/features/billing/types';
import { billing } from '@/routes';
import { show, update } from '@/routes/school';
import { destroy, store } from '@/routes/school/teachers';

type Teacher = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    role: 'admin' | 'teacher';
    isOwner: boolean;
    activated: boolean;
    classes: number;
};

type Props = {
    school: {
        id: number;
        name: string;
        country: string | null;
        city: string | null;
        phone: string | null;
        contactEmail: string | null;
    };
    teachers: Teacher[];
    plan: CurrentPlan;
    usage: { teachers: number; students: number };
};

function Usage({
    label,
    used,
    max,
}: {
    label: string;
    used: number;
    max: number | null;
}) {
    return (
        <div>
            <div className="mb-1 flex justify-between text-sm">
                <span>{label}</span>
                <span className="tabular-nums">
                    {used} {max === null ? '(unlimited)' : `of ${max}`}
                </span>
            </div>
            {max !== null && (
                <Progress
                    value={Math.min(100, (used / max) * 100)}
                    label={label}
                />
            )}
        </div>
    );
}

export default function SchoolPage({ school, teachers, plan, usage }: Props) {
    const full =
        plan.limits.max_teachers !== null &&
        usage.teachers >= plan.limits.max_teachers;

    return (
        <>
            <Head title={school.name} />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={school.name}
                    description="Add your teachers here. Each teacher creates their own classes and student logins."
                />

                <Panel
                    title={`Plan · ${plan.planName}`}
                    action={
                        <Button asChild size="sm" variant="outline">
                            <Link href={billing()}>
                                {plan.paid ? 'Renew or upgrade' : 'Upgrade'}
                            </Link>
                        </Button>
                    }
                >
                    <div className="grid gap-4 p-5 sm:grid-cols-2">
                        <Usage
                            label="Teachers"
                            used={usage.teachers}
                            max={plan.limits.max_teachers}
                        />
                        <Usage
                            label="Students"
                            used={usage.students}
                            max={plan.limits.max_students_total}
                        />
                        <p className="text-sm text-muted-foreground sm:col-span-2">
                            {plan.endsAt
                                ? `Paid until ${formatDate(plan.endsAt)}.`
                                : 'Free plan.'}
                        </p>
                    </div>
                </Panel>

                <Panel title="Teachers">
                    <ul className="divide-y divide-border text-sm">
                        {teachers.map((t) => (
                            <li
                                key={t.id}
                                className="flex flex-wrap items-center justify-between gap-3 px-5 py-3"
                            >
                                <span>
                                    <span className="font-medium">
                                        {t.name}
                                    </span>{' '}
                                    <span className="text-muted-foreground">
                                        @{t.username}
                                    </span>
                                    <span className="block text-xs text-muted-foreground">
                                        {t.email} · {t.classes}{' '}
                                        {t.classes === 1 ? 'class' : 'classes'}
                                    </span>
                                </span>
                                <span className="flex items-center gap-2">
                                    {t.role === 'admin' && (
                                        <Badge>Administrator</Badge>
                                    )}
                                    {!t.activated && (
                                        <Badge variant="outline">
                                            Invitation sent
                                        </Badge>
                                    )}
                                    {!t.isOwner && t.role !== 'admin' && (
                                        <Form
                                            {...destroy.form(t.id)}
                                            options={{ preserveScroll: true }}
                                            onBefore={() =>
                                                window.confirm(
                                                    `Remove ${t.name} from the school? Their classes will move to you.`,
                                                )
                                            }
                                        >
                                            <Button
                                                type="submit"
                                                size="sm"
                                                variant="ghost"
                                                className="text-destructive"
                                            >
                                                Remove
                                            </Button>
                                        </Form>
                                    )}
                                </span>
                            </li>
                        ))}
                    </ul>
                    <Form
                        {...store.form()}
                        resetOnSuccess
                        options={{ preserveScroll: true }}
                        className="grid gap-3 border-t border-border p-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="teacher_name">
                                        Teacher's name
                                    </Label>
                                    <Input
                                        id="teacher_name"
                                        name="name"
                                        required
                                        maxLength={255}
                                        disabled={full}
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="teacher_email">Email</Label>
                                    <Input
                                        id="teacher_email"
                                        name="email"
                                        type="email"
                                        required
                                        disabled={full}
                                    />
                                    <InputError message={errors.email} />
                                </div>
                                <Button
                                    type="submit"
                                    disabled={processing || full}
                                >
                                    <UserPlus aria-hidden="true" /> Add teacher
                                </Button>
                                <p className="text-xs text-muted-foreground sm:col-span-3">
                                    {full
                                        ? 'Your plan has no room for more teachers. Upgrade on the Billing page.'
                                        : 'New teachers get an email with a link to choose their password. Teachers who already have an account are linked to the school.'}
                                </p>
                            </>
                        )}
                    </Form>
                </Panel>

                <Panel title="School details">
                    <Form
                        {...update.form()}
                        options={{ preserveScroll: true }}
                        className="grid gap-4 p-5 sm:grid-cols-2"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2 sm:col-span-2">
                                    <Label htmlFor="name">School name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={school.name}
                                        required
                                        maxLength={150}
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="country">
                                        Country code
                                    </Label>
                                    <Input
                                        id="country"
                                        name="country"
                                        defaultValue={school.country ?? ''}
                                        required
                                        maxLength={2}
                                        className="uppercase"
                                    />
                                    <InputError message={errors.country} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="city">City or town</Label>
                                    <Input
                                        id="city"
                                        name="city"
                                        defaultValue={school.city ?? ''}
                                        maxLength={100}
                                    />
                                    <InputError message={errors.city} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="phone">Phone</Label>
                                    <Input
                                        id="phone"
                                        name="phone"
                                        type="tel"
                                        defaultValue={school.phone ?? ''}
                                        maxLength={30}
                                    />
                                    <InputError message={errors.phone} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="contact_email">
                                        Billing email
                                    </Label>
                                    <Input
                                        id="contact_email"
                                        name="contact_email"
                                        type="email"
                                        defaultValue={school.contactEmail ?? ''}
                                    />
                                    <InputError
                                        message={errors.contact_email}
                                    />
                                </div>
                                <div>
                                    <Button type="submit" disabled={processing}>
                                        <Building2 aria-hidden="true" /> Save
                                        details
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                </Panel>
            </div>
        </>
    );
}

SchoolPage.layout = {
    breadcrumbs: [{ title: 'School', href: show() }],
};
