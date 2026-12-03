import { Head, router } from '@inertiajs/react';
import { Download, FileSpreadsheet, Trash2, Upload } from 'lucide-react';
import { useState } from 'react';
import type { ChangeEvent } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { PageHeader, Panel } from '@/features/classrooms/components';
import {
    downloadText,
    rowsFromGrid,
    TEMPLATE_CSV,
} from '@/features/classrooms/import/parse';
import type { ImportRow } from '@/features/classrooms/import/parse';
import { readSpreadsheet } from '@/features/classrooms/import/read-file';
import type { ClassroomSummary } from '@/features/classrooms/types';
import { postJson } from '@/lib/http';
import { classes, dashboard } from '@/routes/teacher';
import { show } from '@/routes/teacher/classes';
import {
    preview as previewRoute,
    store,
} from '@/routes/teacher/classes/upload';

type CheckedRow = {
    line: number;
    name: string;
    username: string | null;
    status: 'ok' | 'warning' | 'error';
    message: string | null;
};

type Analysis = {
    rows: CheckedRow[];
    summary: {
        ok: number;
        warnings: number;
        errors: number;
        room: number | null;
        managedAllowed: boolean;
    };
};

type Props = {
    classroom: ClassroomSummary;
    maxRows: number;
    managedAllowed: boolean;
};

export default function ImportStudents({
    classroom,
    maxRows,
    managedAllowed,
}: Props) {
    const [fileName, setFileName] = useState<string | null>(null);
    const [analysis, setAnalysis] = useState<Analysis | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const [consent, setConsent] = useState(false);
    const [serverErrors, setServerErrors] = useState<Record<string, string>>(
        {},
    );

    const check = async (rows: ImportRow[]) => {
        setBusy(true);
        setError(null);

        const response = await postJson<Analysis & { message?: string }>(
            previewRoute(classroom.id).url,
            { rows },
        );
        setBusy(false);

        if (!response.ok) {
            setAnalysis(null);
            setError(
                response.data?.message ??
                    'Could not check the file. Please try again.',
            );

            return;
        }

        setAnalysis(response.data);
    };

    const onFile = async (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];
        event.target.value = '';

        if (!file) {
            return;
        }

        setFileName(file.name);
        setAnalysis(null);
        setServerErrors({});

        try {
            const parsed = rowsFromGrid(await readSpreadsheet(file), maxRows);

            if (!parsed.ok) {
                setError(parsed.error);

                return;
            }

            await check(parsed.rows);
        } catch (e) {
            setError(
                e instanceof Error ? e.message : 'Could not read that file.',
            );
        }
    };

    const remove = (line: number) => {
        if (!analysis) {
            return;
        }

        const rows = analysis.rows
            .filter((r) => r.line !== line)
            .map(({ line: l, name, username }) => ({
                line: l,
                name,
                username,
            }));

        if (rows.length === 0) {
            setAnalysis(null);
            setFileName(null);

            return;
        }

        void check(rows);
    };

    const create = () => {
        if (!analysis) {
            return;
        }

        router.post(
            store(classroom.id).url,
            {
                rows: analysis.rows.map(({ line, name, username }) => ({
                    line,
                    name,
                    username,
                })),
                school_consent: consent ? 1 : 0,
            },
            {
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
                onError: (errors) => setServerErrors(errors),
            },
        );
    };

    const summary = analysis?.summary;
    const overCapacity =
        summary !== undefined &&
        summary.room !== null &&
        summary.ok > summary.room;
    const canCreate =
        summary !== undefined &&
        summary.errors === 0 &&
        summary.ok > 0 &&
        !overCapacity &&
        consent &&
        !busy;

    return (
        <>
            <Head title={`Import students · ${classroom.name}`} />
            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Import students from a spreadsheet"
                    back={{
                        href: show(classroom.id).url,
                        label: classroom.name,
                    }}
                    description="Each row becomes a student login with a one-time password, printed on login cards."
                />

                {!managedAllowed ? (
                    <p className="rounded-2xl border border-dashed border-border p-6 text-sm text-muted-foreground">
                        Creating student logins needs a paid plan or a school
                        account. Students with their own account can join with
                        the class code.
                    </p>
                ) : (
                    <>
                        <Panel title="1. Choose your file">
                            <div className="grid gap-4 p-5">
                                <ul className="list-disc space-y-1 pl-5 text-sm text-muted-foreground">
                                    <li>
                                        Excel (.xlsx) or CSV, first sheet only,
                                        up to {maxRows} students.
                                    </li>
                                    <li>
                                        Columns:{' '}
                                        <span className="font-medium text-foreground">
                                            First name
                                        </span>{' '}
                                        and{' '}
                                        <span className="font-medium text-foreground">
                                            Last name
                                        </span>{' '}
                                        (or one{' '}
                                        <span className="font-medium text-foreground">
                                            Name
                                        </span>{' '}
                                        column), and an optional{' '}
                                        <span className="font-medium text-foreground">
                                            Username
                                        </span>
                                        . Other columns are ignored.
                                    </li>
                                    <li>
                                        The file is read in your browser; only
                                        names and usernames are sent.
                                    </li>
                                </ul>
                                <div className="flex flex-wrap gap-3">
                                    <Button asChild disabled={busy}>
                                        <label className="cursor-pointer">
                                            <Upload aria-hidden="true" /> Choose
                                            file
                                            <input
                                                type="file"
                                                accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                                                className="sr-only"
                                                onChange={onFile}
                                            />
                                        </label>
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() =>
                                            downloadText(
                                                'typingleague-students-template.csv',
                                                TEMPLATE_CSV,
                                            )
                                        }
                                    >
                                        <Download aria-hidden="true" /> Download
                                        template
                                    </Button>
                                </div>
                                {fileName && (
                                    <p className="flex items-center gap-2 text-sm">
                                        <FileSpreadsheet
                                            className="size-4 text-primary"
                                            aria-hidden="true"
                                        />
                                        {fileName}
                                        {busy && (
                                            <span className="text-muted-foreground">
                                                · checking…
                                            </span>
                                        )}
                                    </p>
                                )}
                                {error && (
                                    <p
                                        role="alert"
                                        className="text-sm text-destructive"
                                    >
                                        {error}
                                    </p>
                                )}
                            </div>
                        </Panel>

                        {analysis && summary && (
                            <Panel
                                title="2. Check the students"
                                action={
                                    <span className="flex gap-2 text-sm">
                                        <Badge>{summary.ok} ready</Badge>
                                        {summary.warnings > 0 && (
                                            <Badge variant="secondary">
                                                {summary.warnings} to check
                                            </Badge>
                                        )}
                                        {summary.errors > 0 && (
                                            <Badge variant="destructive">
                                                {summary.errors} to fix
                                            </Badge>
                                        )}
                                    </span>
                                }
                            >
                                {overCapacity && (
                                    <p
                                        role="alert"
                                        className="border-b border-border px-5 py-3 text-sm text-destructive"
                                    >
                                        Your plan has room for {summary.room}{' '}
                                        more{' '}
                                        {summary.room === 1
                                            ? 'student'
                                            : 'students'}{' '}
                                        in this class. Remove some rows or
                                        upgrade on the Billing page.
                                    </p>
                                )}
                                {summary.errors > 0 && (
                                    <p className="border-b border-border px-5 py-3 text-sm text-muted-foreground">
                                        Fix the rows marked in red in your file
                                        and choose it again, or remove them
                                        here.
                                    </p>
                                )}
                                <div className="max-h-[28rem] overflow-auto">
                                    <table className="w-full text-sm">
                                        <thead className="sticky top-0 bg-card text-left text-muted-foreground">
                                            <tr className="border-b border-border">
                                                <th
                                                    scope="col"
                                                    className="px-5 py-2 font-medium"
                                                >
                                                    Row
                                                </th>
                                                <th
                                                    scope="col"
                                                    className="px-3 py-2 font-medium"
                                                >
                                                    Name
                                                </th>
                                                <th
                                                    scope="col"
                                                    className="px-3 py-2 font-medium"
                                                >
                                                    Username
                                                </th>
                                                <th
                                                    scope="col"
                                                    className="px-3 py-2 font-medium"
                                                >
                                                    Check
                                                </th>
                                                <th
                                                    scope="col"
                                                    className="px-5 py-2"
                                                >
                                                    <span className="sr-only">
                                                        Remove
                                                    </span>
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-border">
                                            {analysis.rows.map((row) => (
                                                <tr
                                                    key={row.line}
                                                    className={
                                                        row.status === 'error'
                                                            ? 'bg-destructive/5'
                                                            : undefined
                                                    }
                                                >
                                                    <td className="px-5 py-2 text-muted-foreground tabular-nums">
                                                        {row.line}
                                                    </td>
                                                    <td className="px-3 py-2">
                                                        {row.name || (
                                                            <em className="text-muted-foreground">
                                                                empty
                                                            </em>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-2 font-mono text-xs">
                                                        {row.username ?? (
                                                            <span className="font-sans text-muted-foreground">
                                                                automatic
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-3 py-2">
                                                        {row.status === 'ok' ? (
                                                            <span className="text-muted-foreground">
                                                                OK
                                                            </span>
                                                        ) : (
                                                            <span
                                                                className={
                                                                    row.status ===
                                                                    'error'
                                                                        ? 'text-destructive'
                                                                        : 'text-amber-700 dark:text-amber-400'
                                                                }
                                                            >
                                                                {row.message}
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-5 py-2 text-right">
                                                        <Button
                                                            type="button"
                                                            size="icon"
                                                            variant="ghost"
                                                            disabled={busy}
                                                            onClick={() =>
                                                                remove(row.line)
                                                            }
                                                            aria-label={`Remove row ${row.line}`}
                                                        >
                                                            <Trash2 aria-hidden="true" />
                                                        </Button>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                                <div className="grid gap-4 border-t border-border p-5">
                                    <div className="flex items-start gap-2">
                                        <Checkbox
                                            id="school_consent"
                                            checked={consent}
                                            onCheckedChange={(v) =>
                                                setConsent(v === true)
                                            }
                                        />
                                        <Label
                                            htmlFor="school_consent"
                                            className="leading-snug font-normal"
                                        >
                                            I confirm my school has permission
                                            (including parental consent where
                                            required) to create accounts for
                                            these students.
                                        </Label>
                                    </div>
                                    <InputError
                                        message={
                                            serverErrors.school_consent ??
                                            serverErrors.rows
                                        }
                                    />
                                    <div>
                                        <Button
                                            type="button"
                                            disabled={!canCreate}
                                            onClick={create}
                                        >
                                            Create {summary.ok} student{' '}
                                            {summary.ok === 1
                                                ? 'login'
                                                : 'logins'}
                                        </Button>
                                    </div>
                                </div>
                            </Panel>
                        )}
                    </>
                )}
            </div>
        </>
    );
}

ImportStudents.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'My classes', href: classes() },
    ],
};
