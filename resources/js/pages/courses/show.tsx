import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, Circle, CircleDot, Clock, Timer } from 'lucide-react';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/public-layout';
import { register } from '@/routes';
import { show as showLesson } from '@/routes/lessons';
import { courses } from '@/routes/pages';

type Lesson = {
    slug: string;
    title: string;
    description: string | null;
    difficulty: number;
    estimatedMinutes: number;
    passingAccuracy: number;
    targetWpm: number;
    timed: boolean;
    status: 'not_started' | 'in_progress' | 'passed';
    bestWpm: number | null;
};

type Props = {
    course: {
        slug: string;
        title: string;
        description: string | null;
        level: string;
    };
    lessons: Lesson[];
    signedIn: boolean;
};

export default function CourseShow({ course, lessons, signedIn }: Props) {
    const nextIndex = lessons.findIndex((lesson) => lesson.status !== 'passed');

    return (
        <PublicLayout>
            <Head title={course.title}>
                <meta
                    name="description"
                    content={course.description ?? course.title}
                />
            </Head>
            <section className="mx-auto max-w-3xl px-4 py-12 sm:px-6">
                <Link
                    href={courses()}
                    className="text-sm text-muted-foreground hover:text-foreground"
                >
                    ← All courses
                </Link>
                <h1 className="mt-3 text-3xl font-semibold tracking-tight">
                    {course.title}
                </h1>
                <p className="mt-2 text-muted-foreground">
                    {course.description}
                </p>

                {!signedIn && (
                    <div className="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-primary/30 bg-primary/5 p-4 text-sm">
                        <span>
                            Create a free account to start lessons and save your
                            progress.
                        </span>
                        <Button asChild size="sm">
                            <Link href={register()}>Sign up free</Link>
                        </Button>
                    </div>
                )}

                <ol className="mt-8 space-y-3">
                    {lessons.map((lesson, index) => {
                        const Icon =
                            lesson.status === 'passed'
                                ? CheckCircle2
                                : lesson.status === 'in_progress'
                                  ? CircleDot
                                  : Circle;
                        const isNext = index === nextIndex;

                        return (
                            <li
                                key={lesson.slug}
                                className={
                                    isNext && signedIn
                                        ? 'rounded-2xl border border-primary/50 bg-card p-5 ring-4 ring-primary/10'
                                        : 'rounded-2xl border border-border bg-card p-5'
                                }
                            >
                                <div className="flex items-start gap-4">
                                    <Icon
                                        className={
                                            lesson.status === 'passed'
                                                ? 'mt-0.5 size-5 shrink-0 text-success'
                                                : 'mt-0.5 size-5 shrink-0 text-muted-foreground'
                                        }
                                        aria-label={lesson.status.replace(
                                            '_',
                                            ' ',
                                        )}
                                    />
                                    <div className="min-w-0 flex-1">
                                        <h2 className="font-semibold">
                                            {index + 1}. {lesson.title}
                                        </h2>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {lesson.description}
                                        </p>
                                        <p className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                            <span className="inline-flex items-center gap-1">
                                                <Clock
                                                    className="size-3.5"
                                                    aria-hidden="true"
                                                />{' '}
                                                {lesson.estimatedMinutes} min
                                            </span>
                                            <span>
                                                Pass: {lesson.passingAccuracy}%
                                                accuracy
                                                {lesson.targetWpm > 0 &&
                                                    `, ${lesson.targetWpm} WPM`}
                                            </span>
                                            {lesson.timed && (
                                                <span className="inline-flex items-center gap-1">
                                                    <Timer
                                                        className="size-3.5"
                                                        aria-hidden="true"
                                                    />{' '}
                                                    Timed
                                                </span>
                                            )}
                                            {lesson.bestWpm !== null && (
                                                <span>
                                                    Best: {lesson.bestWpm} WPM
                                                </span>
                                            )}
                                        </p>
                                    </div>
                                    {signedIn && (
                                        <Button
                                            asChild
                                            size="sm"
                                            variant={
                                                isNext ? 'default' : 'outline'
                                            }
                                        >
                                            <Link
                                                href={showLesson({
                                                    course: course.slug,
                                                    lesson: lesson.slug,
                                                })}
                                            >
                                                {lesson.status === 'passed'
                                                    ? 'Practise'
                                                    : lesson.status ===
                                                        'in_progress'
                                                      ? 'Continue'
                                                      : 'Start'}
                                            </Link>
                                        </Button>
                                    )}
                                </div>
                            </li>
                        );
                    })}
                </ol>
            </section>
        </PublicLayout>
    );
}
