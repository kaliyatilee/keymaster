import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, Info } from 'lucide-react';
import { TypingSession } from '@/features/typing/ui/typing-session';
import type { SessionRequest } from '@/features/typing/ui/types';
import { show as showCourse } from '@/routes/courses';
import { courses } from '@/routes/pages';

type Props = {
    course: { slug: string; title: string };
    lesson: {
        id: number;
        slug: string;
        title: string;
        description: string | null;
        instructions: string | null;
        passingAccuracy: number;
        targetWpm: number;
        timeLimitSeconds: number | null;
        backspaceMode: 'allowed' | 'blocked' | 'errors_only';
    };
    progress: {
        status: string;
        bestWpm: number | null;
        bestAccuracy: number | null;
        attempts: number;
    } | null;
    request: SessionRequest;
};

export default function LessonShow({
    course,
    lesson,
    progress,
    request,
}: Props) {
    return (
        <>
            <Head title={`${lesson.title} · ${course.title}`} />
            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <Link
                        href={showCourse(course.slug)}
                        className="text-sm text-muted-foreground hover:text-foreground"
                    >
                        ← {course.title}
                    </Link>
                    <h1 className="mt-2 flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        {lesson.title}
                        {progress?.status === 'passed' && (
                            <CheckCircle2
                                className="size-6 text-success"
                                aria-label="Passed"
                            />
                        )}
                    </h1>
                    <p className="mt-1 text-muted-foreground">
                        {lesson.description}
                    </p>
                </div>

                {lesson.instructions && (
                    <div className="flex gap-3 rounded-2xl border border-border bg-muted/40 p-4 text-sm">
                        <Info
                            className="mt-0.5 size-4 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        <div>
                            <p>{lesson.instructions}</p>
                            <p className="mt-2 text-muted-foreground">
                                To pass: finish the text with at least{' '}
                                {lesson.passingAccuracy}% accuracy
                                {lesson.targetWpm > 0 &&
                                    ` and ${lesson.targetWpm} WPM`}
                                {lesson.timeLimitSeconds !== null &&
                                    ` within ${lesson.timeLimitSeconds} seconds`}
                                .
                                {progress &&
                                    progress.bestWpm !== null &&
                                    ` Your best so far: ${progress.bestWpm} WPM at ${progress.bestAccuracy}% accuracy.`}
                            </p>
                        </div>
                    </div>
                )}

                <TypingSession key={lesson.id} mode="saved" request={request} />
            </div>
        </>
    );
}

LessonShow.layout = {
    breadcrumbs: [{ title: 'Courses', href: courses() }],
};
