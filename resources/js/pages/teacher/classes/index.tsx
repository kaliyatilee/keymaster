import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PageHeader } from '@/features/classrooms/components';
import { limitLines } from '@/features/billing/format';
import type { CurrentPlan } from '@/features/billing/types';
import type { ClassroomSummary } from '@/features/classrooms/types';
import { billing } from '@/routes';
import { classes as classesRoute, dashboard } from '@/routes/teacher';
import { show, store } from '@/routes/teacher/classes';

export default function TeacherClasses({
    classes,
    defaultTimezone,
    plan,
    schoolName,
}: {
    classes: ClassroomSummary[];
    defaultTimezone: string;
    plan: CurrentPlan;
    schoolName: string | null;
}) {
    const activeClasses = classes.filter((c) => !c.archived).length;
    const atLimit =
        plan.limits.max_classes !== null &&
        activeClasses >= plan.limits.max_classes;
    const [creating, setCreating] = useState(classes.length === 0);
    const timezone =
        Intl.DateTimeFormat().resolvedOptions().timeZone || defaultTimezone;

    return (
        <>
            <Head title="My classes" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="My classes"
                    description="Each class has a join code. Students with their own account join with the code; you can also create logins for students without email."
                    actions={
                        !creating && (
                            <Button onClick={() => setCreating(true)}>
                                <Plus aria-hidden="true" /> New class
                            </Button>
                        )
                    }
                />

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border bg-muted/40 px-5 py-3 text-sm">
                    <span>
                        {schoolName ? `${schoolName} · ` : ''}
                        <span className="font-medium">
                            {plan.planName}
                        </span>{' '}
                        plan:{' '}
                        {limitLines(
                            plan.limits,
                            schoolName ? 'school' : 'individual',
                        )
                            .slice(0, 3)
                            .join(', ')}
                    </span>
                    {!plan.paid && (
                        <Link
                            href={billing()}
                            className="font-medium text-primary hover:underline"
                        >
                            Upgrade
                        </Link>
                    )}
                </div>

                {creating && atLimit && (
                    <p className="text-sm text-muted-foreground">
                        You have reached your plan's class limit. Archive a
                        class or upgrade to create another.
                    </p>
                )}

                {creating && !atLimit && (
                    <Form
                        {...store.form()}
                        className="grid gap-4 rounded-2xl border border-border bg-card p-5 md:grid-cols-2"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Class name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        required
                                        maxLength={100}
                                        placeholder="Grade 6 Keyboarding"
                                        autoFocus
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="grade_level">
                                        Grade or year (optional)
                                    </Label>
                                    <Input
                                        id="grade_level"
                                        name="grade_level"
                                        maxLength={30}
                                        placeholder="Grade 6"
                                    />
                                    <InputError message={errors.grade_level} />
                                </div>
                                <div className="grid gap-2 md:col-span-2">
                                    <Label htmlFor="description">
                                        Description (optional)
                                    </Label>
                                    <Input
                                        id="description"
                                        name="description"
                                        maxLength={500}
                                    />
                                    <InputError message={errors.description} />
                                </div>
                                <input
                                    type="hidden"
                                    name="timezone"
                                    value={timezone}
                                />
                                <InputError message={errors.timezone} />
                                <div className="flex gap-2 md:col-span-2">
                                    <Button type="submit" disabled={processing}>
                                        Create class
                                    </Button>
                                    {classes.length > 0 && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => setCreating(false)}
                                        >
                                            Cancel
                                        </Button>
                                    )}
                                </div>
                            </>
                        )}
                    </Form>
                )}

                {classes.length > 0 && (
                    <ul className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {classes.map((c) => (
                            <li key={c.id}>
                                <Link
                                    href={show(c.id)}
                                    className="block h-full rounded-2xl border border-border bg-card p-5 transition-colors hover:border-primary/50"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <h2 className="font-semibold">
                                            {c.name}
                                        </h2>
                                        {c.archived && (
                                            <Badge variant="secondary">
                                                Archived
                                            </Badge>
                                        )}
                                    </div>
                                    {c.gradeLevel && (
                                        <p className="text-sm text-muted-foreground">
                                            {c.gradeLevel}
                                        </p>
                                    )}
                                    <p className="mt-4 text-sm">
                                        {c.studentCount}{' '}
                                        {c.studentCount === 1
                                            ? 'student'
                                            : 'students'}
                                    </p>
                                    {!c.archived && (
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            Join code{' '}
                                            <span className="font-mono font-semibold tracking-wider text-foreground">
                                                {c.joinCode}
                                            </span>
                                        </p>
                                    )}
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

TeacherClasses.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'My classes', href: classesRoute() },
    ],
};
