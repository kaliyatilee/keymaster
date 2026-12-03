import { Head, Link } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    EmptyState,
    FlagBadges,
    PageHeader,
} from '@/features/classrooms/components';
import { formatDate, formatNumber } from '@/features/classrooms/format';
import type { StudentAnalytics } from '@/features/classrooms/types';
import {
    classes,
    dashboard,
    students as studentsRoute,
} from '@/routes/teacher';
import { show } from '@/routes/teacher/students';

type Row = StudentAnalytics & { classId: number; className: string };

export default function TeacherStudents({ students }: { students: Row[] }) {
    const [search, setSearch] = useState('');
    const [onlyFlagged, setOnlyFlagged] = useState(false);

    const filtered = useMemo(() => {
        const term = search.trim().toLowerCase();

        return students.filter(
            (s) =>
                (!onlyFlagged || s.flags.length > 0) &&
                (term === '' ||
                    s.name.toLowerCase().includes(term) ||
                    s.username.toLowerCase().includes(term) ||
                    s.className.toLowerCase().includes(term)),
        );
    }, [students, search, onlyFlagged]);

    return (
        <>
            <Head title="Students" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Students"
                    description="Everyone in your active classes. Figures use validated, completed attempts."
                />

                <div className="flex flex-wrap items-end gap-4">
                    <div className="grid gap-1">
                        <Label htmlFor="search">Search</Label>
                        <Input
                            id="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Name, username or class"
                            className="w-72"
                        />
                    </div>
                    <label className="flex items-center gap-2 pb-2 text-sm">
                        <input
                            type="checkbox"
                            checked={onlyFlagged}
                            onChange={(e) => setOnlyFlagged(e.target.checked)}
                        />
                        Only students who need practice
                    </label>
                </div>

                <div className="rounded-2xl border border-border bg-card">
                    {students.length === 0 ? (
                        <EmptyState>
                            No students yet. Add students from{' '}
                            <Link href={classes()} className="underline">
                                My classes
                            </Link>
                            .
                        </EmptyState>
                    ) : filtered.length === 0 ? (
                        <EmptyState>No students match.</EmptyState>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="text-left text-muted-foreground">
                                    <tr className="border-b border-border">
                                        <th
                                            scope="col"
                                            className="px-5 py-2 font-medium"
                                        >
                                            Student
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 font-medium"
                                        >
                                            Class
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right font-medium"
                                        >
                                            Avg WPM
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 text-right font-medium"
                                        >
                                            Accuracy
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-3 py-2 font-medium"
                                        >
                                            Last active
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-5 py-2 font-medium"
                                        >
                                            Needs practice
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {filtered.map((s) => (
                                        <tr key={`${s.classId}-${s.id}`}>
                                            <td className="px-5 py-2.5">
                                                <Link
                                                    href={show(s.id)}
                                                    className="font-medium hover:underline"
                                                >
                                                    {s.name}
                                                </Link>
                                                <span className="block text-xs text-muted-foreground">
                                                    @{s.username}
                                                </span>
                                            </td>
                                            <td className="px-3 py-2.5">
                                                {s.className}
                                            </td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {formatNumber(s.averageWpm)}
                                            </td>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {formatNumber(
                                                    s.averageAccuracy,
                                                    '%',
                                                )}
                                            </td>
                                            <td className="px-3 py-2.5 whitespace-nowrap">
                                                {formatDate(s.lastActiveAt)}
                                            </td>
                                            <td className="px-5 py-2.5">
                                                <FlagBadges flags={s.flags} />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            </div>
        </>
    );
}

TeacherStudents.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Students', href: studentsRoute() },
    ],
};
