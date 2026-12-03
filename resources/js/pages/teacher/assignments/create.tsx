import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PageHeader } from '@/features/classrooms/components';
import {
    isoToLocalInput,
    localInputToIso,
    selectClass,
    textareaClass,
} from '@/features/classrooms/format';
import { assignments, dashboard } from '@/routes/teacher';
import { store } from '@/routes/teacher/assignments';

type Props = {
    classes: { id: number; name: string }[];
    selectedClassId: number | null;
    courses: { title: string; lessons: { id: number; title: string }[] }[];
    passages: { id: number; title: string; chars: number; mine: boolean }[];
};

type ContentType = 'lesson' | 'passage' | 'custom';

export default function CreateAssignment({
    classes,
    selectedClassId,
    courses,
    passages,
}: Props) {
    const [contentType, setContentType] = useState<ContentType>('lesson');
    const now = new Date();
    const nextWeek = new Date(now.getTime() + 7 * 86_400_000);
    nextWeek.setHours(17, 0, 0, 0);

    return (
        <>
            <Head title="New assignment" />
            <div className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="New assignment"
                    back={{ href: assignments().url, label: 'Assignments' }}
                />

                <Form
                    {...store.form()}
                    transform={(data) => ({
                        ...data,
                        opens_at: localInputToIso(String(data.opens_at ?? '')),
                        due_at: localInputToIso(String(data.due_at ?? '')),
                        // Unchecked boxes are not sent; send an explicit 0.
                        allow_late: data.allow_late ? 1 : 0,
                        publish: data.publish ? 1 : 0,
                    })}
                    className="grid gap-5 rounded-2xl border border-border bg-card p-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="class_id">Class</Label>
                                <select
                                    id="class_id"
                                    name="class_id"
                                    defaultValue={
                                        selectedClassId ?? classes[0]?.id
                                    }
                                    className={selectClass}
                                    required
                                >
                                    {classes.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.name}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.class_id} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="title">Title</Label>
                                <Input
                                    id="title"
                                    name="title"
                                    required
                                    maxLength={150}
                                    placeholder="Home row practice"
                                />
                                <InputError message={errors.title} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="instructions">
                                    Instructions (optional)
                                </Label>
                                <textarea
                                    id="instructions"
                                    name="instructions"
                                    rows={3}
                                    maxLength={2000}
                                    className={textareaClass}
                                />
                                <InputError message={errors.instructions} />
                            </div>

                            <fieldset className="grid gap-3">
                                <legend className="mb-2 text-sm font-medium">
                                    What should students type?
                                </legend>
                                <div className="flex flex-wrap gap-4 text-sm">
                                    {(
                                        [
                                            ['lesson', 'A lesson'],
                                            ['passage', 'A saved text'],
                                            ['custom', 'My own text'],
                                        ] as const
                                    ).map(([value, label]) => (
                                        <label
                                            key={value}
                                            className="flex items-center gap-2"
                                        >
                                            <input
                                                type="radio"
                                                name="content_type"
                                                value={value}
                                                checked={contentType === value}
                                                onChange={() =>
                                                    setContentType(value)
                                                }
                                            />
                                            {label}
                                        </label>
                                    ))}
                                </div>

                                {contentType === 'lesson' && (
                                    <div className="grid gap-2">
                                        <Label htmlFor="lesson_id">
                                            Lesson
                                        </Label>
                                        <select
                                            id="lesson_id"
                                            name="lesson_id"
                                            className={selectClass}
                                            required
                                        >
                                            {courses.map((course) => (
                                                <optgroup
                                                    key={course.title}
                                                    label={course.title}
                                                >
                                                    {course.lessons.map((l) => (
                                                        <option
                                                            key={l.id}
                                                            value={l.id}
                                                        >
                                                            {l.title}
                                                        </option>
                                                    ))}
                                                </optgroup>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errors.lesson_id}
                                        />
                                    </div>
                                )}

                                {contentType === 'passage' && (
                                    <div className="grid gap-2">
                                        <Label htmlFor="text_passage_id">
                                            Text
                                        </Label>
                                        <select
                                            id="text_passage_id"
                                            name="text_passage_id"
                                            className={selectClass}
                                            required
                                        >
                                            {passages.map((p) => (
                                                <option key={p.id} value={p.id}>
                                                    {p.title} ({p.chars}{' '}
                                                    characters)
                                                    {p.mine ? ' · yours' : ''}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errors.text_passage_id}
                                        />
                                    </div>
                                )}

                                {contentType === 'custom' && (
                                    <div className="grid gap-2">
                                        <Label htmlFor="custom_text">
                                            Text (20–3000 characters)
                                        </Label>
                                        <textarea
                                            id="custom_text"
                                            name="custom_text"
                                            rows={6}
                                            required
                                            minLength={20}
                                            maxLength={3000}
                                            className={textareaClass}
                                        />
                                        <p className="text-xs text-muted-foreground">
                                            Saved to your texts so you can reuse
                                            it. Smart quotes and unusual
                                            characters are simplified.
                                        </p>
                                        <InputError
                                            message={errors.custom_text}
                                        />
                                    </div>
                                )}
                            </fieldset>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="target_wpm">
                                        Target net WPM (0 for any)
                                    </Label>
                                    <Input
                                        id="target_wpm"
                                        name="target_wpm"
                                        type="number"
                                        min={0}
                                        max={200}
                                        defaultValue={20}
                                        required
                                    />
                                    <InputError message={errors.target_wpm} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="min_accuracy">
                                        Minimum accuracy (%)
                                    </Label>
                                    <Input
                                        id="min_accuracy"
                                        name="min_accuracy"
                                        type="number"
                                        min={0}
                                        max={100}
                                        step="0.5"
                                        defaultValue={90}
                                        required
                                    />
                                    <InputError message={errors.min_accuracy} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="time_limit_seconds">
                                        Time limit in seconds (optional)
                                    </Label>
                                    <Input
                                        id="time_limit_seconds"
                                        name="time_limit_seconds"
                                        type="number"
                                        min={15}
                                        max={1800}
                                    />
                                    <InputError
                                        message={errors.time_limit_seconds}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="max_attempts">
                                        Attempt limit (optional)
                                    </Label>
                                    <Input
                                        id="max_attempts"
                                        name="max_attempts"
                                        type="number"
                                        min={1}
                                        max={100}
                                    />
                                    <InputError message={errors.max_attempts} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="opens_at">Opens</Label>
                                    <Input
                                        id="opens_at"
                                        name="opens_at"
                                        type="datetime-local"
                                        defaultValue={isoToLocalInput(now)}
                                        required
                                    />
                                    <InputError message={errors.opens_at} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="due_at">Due</Label>
                                    <Input
                                        id="due_at"
                                        name="due_at"
                                        type="datetime-local"
                                        defaultValue={isoToLocalInput(nextWeek)}
                                        required
                                    />
                                    <InputError message={errors.due_at} />
                                </div>
                            </div>

                            <div className="grid gap-3 text-sm">
                                <label className="flex items-center gap-2">
                                    <Checkbox
                                        name="allow_late"
                                        value="1"
                                        defaultChecked
                                    />
                                    Accept late work (marked as late)
                                </label>
                                <label className="flex items-center gap-2">
                                    <Checkbox
                                        name="publish"
                                        value="1"
                                        defaultChecked
                                    />
                                    Publish now (otherwise save as a draft)
                                </label>
                            </div>

                            <div>
                                <Button type="submit" disabled={processing}>
                                    Save assignment
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CreateAssignment.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Assignments', href: assignments() },
    ],
};
