import { Head, Link } from '@inertiajs/react';
import { BookOpen, Gauge, Target } from 'lucide-react';
import { StatCard } from '@/components/dashboard/stat-card';
import { Badge } from '@/components/ui/badge';
import {
    EmptyState,
    PageHeader,
    Panel,
} from '@/features/classrooms/components';
import { formatDateTime } from '@/features/classrooms/format';
import { dashboard, students } from '@/routes/teacher';
import { show as classShow } from '@/routes/teacher/classes';

type Attempt = {
    id: number;
    context: string;
    netWpm: number;
    accuracy: number | null;
    endedAt: string;
};

type Props = {
    student: {
        id: number;
        name: string;
        username: string;
        schoolManaged: boolean;
        lastLoginAt: string | null;
    };
    classes: { id: number; name: string }[];
    attempts: Attempt[];
    weakKeys: { key: string; misses: number }[];
    lessonsPassed: number;
};

function average(values: number[]): string {
    return values.length === 0
        ? '—'
        : String(
              Math.round(
                  (values.reduce((a, b) => a + b, 0) / values.length) * 10,
              ) / 10,
          );
}

function keyLabel(key: string): string {
    return key === ' ' ? 'Space' : key === '\n' ? 'Enter' : key;
}

export default function TeacherStudentShow({
    student,
    classes,
    attempts,
    weakKeys,
    lessonsPassed,
}: Props) {
    const max = Math.max(1, ...attempts.map((a) => a.netWpm));
    const recent = attempts.slice(-10);

    return (
        <>
            <Head title={student.name} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title={student.name}
                    back={{ href: students().url, label: 'Students' }}
                    description={
                        <span className="flex flex-wrap items-center gap-2">
                            @{student.username}
                            {student.schoolManaged && (
                                <Badge variant="secondary">
                                    School-managed
                                </Badge>
                            )}
                            {classes.map((c) => (
                                <Link
                                    key={c.id}
                                    href={classShow(c.id)}
                                    className="underline"
                                >
                                    {c.name}
                                </Link>
                            ))}
                            <span>
                                · last sign-in{' '}
                                {formatDateTime(student.lastLoginAt)}
                            </span>
                        </span>
                    }
                />

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        icon={Gauge}
                        label="Average net WPM (last 10)"
                        value={average(recent.map((a) => a.netWpm))}
                    />
                    <StatCard
                        icon={Target}
                        label="Average accuracy (last 10)"
                        value={(() => {
                            const v = average(
                                recent.flatMap((a) =>
                                    a.accuracy === null ? [] : [a.accuracy],
                                ),
                            );

                            return v === '—' ? v : `${v}%`;
                        })()}
                    />
                    <StatCard
                        icon={BookOpen}
                        label="Lessons passed"
                        value={String(lessonsPassed)}
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-[1fr_18rem]">
                    <Panel title="Recent speed">
                        {attempts.length === 0 ? (
                            <EmptyState>No completed attempts yet.</EmptyState>
                        ) : (
                            <div className="p-5">
                                <div
                                    className="flex h-40 items-end gap-1"
                                    role="img"
                                    aria-label={`Net WPM over the last ${attempts.length} attempts, from ${attempts[0].netWpm} to ${attempts[attempts.length - 1].netWpm}`}
                                >
                                    {attempts.map((a) => (
                                        <div
                                            key={a.id}
                                            className="flex-1 rounded-t bg-primary/70"
                                            style={{
                                                height: `${Math.max(4, (a.netWpm / max) * 100)}%`,
                                            }}
                                            title={`${a.netWpm} WPM · ${a.accuracy ?? '—'}% · ${formatDateTime(a.endedAt)}`}
                                        />
                                    ))}
                                </div>
                                <p className="mt-2 text-xs text-muted-foreground">
                                    Oldest on the left, newest on the right.
                                    Hover a bar for details.
                                </p>
                            </div>
                        )}
                    </Panel>

                    <Panel title="Weakest keys">
                        {weakKeys.length === 0 ? (
                            <EmptyState>
                                No missed keys recorded yet.
                            </EmptyState>
                        ) : (
                            <ul className="divide-y divide-border text-sm">
                                {weakKeys.map((k) => (
                                    <li
                                        key={k.key}
                                        className="flex items-center justify-between px-5 py-2"
                                    >
                                        <kbd className="rounded border border-border bg-muted px-2 py-0.5 font-mono">
                                            {keyLabel(k.key)}
                                        </kbd>
                                        <span className="text-muted-foreground tabular-nums">
                                            {k.misses} missed
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </div>
            </div>
        </>
    );
}

TeacherStudentShow.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Students', href: students() },
    ],
};
