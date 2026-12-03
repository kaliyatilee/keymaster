import { Head, Link } from '@inertiajs/react';
import { BookOpen, CheckCircle2 } from 'lucide-react';
import { Progress } from '@/components/ui/progress';
import PublicLayout from '@/layouts/public-layout';
import { show } from '@/routes/courses';

type Course = {
    slug: string;
    title: string;
    description: string | null;
    level: string;
    lessonsCount: number;
    lessonsPassed: number | null;
};

const levelLabel: Record<string, string> = {
    fundamentals: 'Start here',
    beginner: 'Beginner',
    intermediate: 'Intermediate',
    advanced: 'Advanced',
};

export default function CoursesIndex({ courses }: { courses: Course[] }) {
    return (
        <PublicLayout>
            <Head title="Typing courses">
                <meta
                    name="description"
                    content="Step-by-step typing courses from the home row to advanced speed and accuracy."
                />
            </Head>
            <section className="mx-auto max-w-5xl px-4 py-12 sm:px-6">
                <h1 className="text-3xl font-semibold tracking-tight">
                    Typing courses
                </h1>
                <p className="mt-2 text-muted-foreground">
                    Work through the courses in order. Each lesson adds a little
                    more.
                </p>
                <ol className="mt-8 grid gap-4 md:grid-cols-2">
                    {courses.map((course, index) => (
                        <li key={course.slug}>
                            <Link
                                href={show(course.slug)}
                                className="flex h-full flex-col rounded-2xl border border-border bg-card p-6 transition-shadow hover:shadow-md"
                            >
                                <div className="flex items-center justify-between gap-3">
                                    <span className="text-xs font-semibold tracking-wide text-primary uppercase">
                                        Course {index + 1} ·{' '}
                                        {levelLabel[course.level] ??
                                            course.level}
                                    </span>
                                    {course.lessonsPassed !== null &&
                                        course.lessonsPassed ===
                                            course.lessonsCount &&
                                        course.lessonsCount > 0 && (
                                            <CheckCircle2
                                                className="size-5 text-success"
                                                aria-label="Completed"
                                            />
                                        )}
                                </div>
                                <h2 className="mt-2 text-xl font-semibold">
                                    {course.title}
                                </h2>
                                <p className="mt-2 flex-1 text-sm text-muted-foreground">
                                    {course.description}
                                </p>
                                <div className="mt-5 flex items-center gap-3 text-sm text-muted-foreground">
                                    <BookOpen
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                    {course.lessonsPassed !== null
                                        ? `${course.lessonsPassed} of ${course.lessonsCount} lessons passed`
                                        : `${course.lessonsCount} lessons`}
                                </div>
                                {course.lessonsPassed !== null && (
                                    <Progress
                                        className="mt-3"
                                        barClassName="bg-success"
                                        value={course.lessonsPassed}
                                        max={course.lessonsCount}
                                        label={`${course.title} progress`}
                                    />
                                )}
                            </Link>
                        </li>
                    ))}
                </ol>
            </section>
        </PublicLayout>
    );
}
