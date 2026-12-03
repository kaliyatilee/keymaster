import { Head, Link } from '@inertiajs/react';
import { Download, Printer, TriangleAlert } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cardsCsv, downloadText } from '@/features/classrooms/import/parse';
import type { ClassroomSummary } from '@/features/classrooms/types';
import { classes, dashboard } from '@/routes/teacher';
import { show } from '@/routes/teacher/classes';

type Card = { name: string; username: string; password: string };

export default function LoginCards({
    classroom,
    cards,
    loginUrl,
}: {
    classroom: ClassroomSummary;
    cards: Card[];
    loginUrl: string;
}) {
    return (
        <>
            <Head title="Login cards" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-end justify-between gap-4 print:hidden">
                    <div>
                        <Link
                            href={show(classroom.id)}
                            className="text-sm text-muted-foreground hover:text-foreground"
                        >
                            ← {classroom.name}
                        </Link>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight">
                            Login cards
                        </h1>
                    </div>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            onClick={() =>
                                downloadText(
                                    `${classroom.name.replace(/[^a-z0-9]+/gi, '-').toLowerCase()}-logins.csv`,
                                    cardsCsv(cards, loginUrl),
                                )
                            }
                        >
                            <Download aria-hidden="true" /> Download spreadsheet
                        </Button>
                        <Button onClick={() => window.print()}>
                            <Printer aria-hidden="true" /> Print cards
                        </Button>
                    </div>
                </div>

                <div
                    role="alert"
                    className="flex gap-3 rounded-2xl border border-amber-500/40 bg-amber-500/10 p-4 text-sm print:hidden"
                >
                    <TriangleAlert
                        className="mt-0.5 size-4 shrink-0 text-amber-600"
                        aria-hidden="true"
                    />
                    <p>
                        These one-time passwords are shown only now. Print or
                        download them before leaving this page. Each student
                        chooses a new password the first time they sign in. If a
                        card is lost, use “Reset password” on the class page.
                    </p>
                </div>

                <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 print:grid-cols-2 print:gap-3">
                    {cards.map((card) => (
                        <li
                            key={card.username}
                            className="break-inside-avoid rounded-2xl border-2 border-dashed border-border bg-card p-5 print:rounded-none"
                        >
                            <p className="text-xs tracking-wide text-muted-foreground uppercase">
                                TypingLeague · {classroom.name}
                            </p>
                            <p className="mt-2 text-lg font-semibold">
                                {card.name}
                            </p>
                            <dl className="mt-3 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
                                <dt className="text-muted-foreground">
                                    Username
                                </dt>
                                <dd className="font-mono font-semibold">
                                    {card.username}
                                </dd>
                                <dt className="text-muted-foreground">
                                    Password
                                </dt>
                                <dd className="font-mono font-semibold">
                                    {card.password}
                                </dd>
                            </dl>
                            <p className="mt-3 text-xs break-all text-muted-foreground">
                                Sign in at {loginUrl}
                            </p>
                        </li>
                    ))}
                </ul>
            </div>
        </>
    );
}

LoginCards.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'My classes', href: classes() },
    ],
};
