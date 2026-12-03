import { Head } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { EmptyState, PageHeader } from '@/features/classrooms/components';
import { dashboard, reports } from '@/routes/teacher';
import { report as assignmentReport } from '@/routes/teacher/assignments';
import { report as classReport } from '@/routes/teacher/classes';

type ClassRow = {
    id: number;
    name: string;
    archived: boolean;
    studentCount: number;
    assignments: { id: number; title: string }[];
};

export default function TeacherReports({ classes }: { classes: ClassRow[] }) {
    return (
        <>
            <Head title="Reports" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Reports"
                    description="CSV files open in Excel, Google Sheets or Numbers. Times are in UTC."
                />
                {classes.length === 0 ? (
                    <div className="rounded-2xl border border-border bg-card">
                        <EmptyState>No classes yet.</EmptyState>
                    </div>
                ) : (
                    <ul className="grid gap-4 md:grid-cols-2">
                        {classes.map((c) => (
                            <li
                                key={c.id}
                                className="rounded-2xl border border-border bg-card p-5"
                            >
                                <div className="flex items-start justify-between gap-2">
                                    <div>
                                        <h2 className="font-semibold">
                                            {c.name}
                                        </h2>
                                        <p className="text-sm text-muted-foreground">
                                            {c.studentCount} students
                                        </p>
                                    </div>
                                    {c.archived && (
                                        <Badge variant="secondary">
                                            Archived
                                        </Badge>
                                    )}
                                </div>
                                <a
                                    href={classReport(c.id).url}
                                    className="mt-4 inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline"
                                >
                                    <Download
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                    Class progress (CSV)
                                </a>
                                {c.assignments.length > 0 && (
                                    <ul className="mt-3 space-y-1 border-t border-border pt-3 text-sm">
                                        {c.assignments.map((a) => (
                                            <li key={a.id}>
                                                <a
                                                    href={
                                                        assignmentReport(a.id)
                                                            .url
                                                    }
                                                    className="inline-flex items-center gap-2 hover:underline"
                                                >
                                                    <Download
                                                        className="size-3.5 text-muted-foreground"
                                                        aria-hidden="true"
                                                    />
                                                    {a.title}
                                                </a>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

TeacherReports.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Reports', href: reports() },
    ],
};
