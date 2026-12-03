import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PageHeader } from '@/features/classrooms/components';
import {
    isoToLocalInput,
    localInputToIso,
    selectClass,
} from '@/features/classrooms/format';
import { competitions, dashboard } from '@/routes/teacher';
import { store } from '@/routes/teacher/competitions';

type Props = {
    classes: { id: number; name: string }[];
    selectedClassId: number | null;
    passages: { id: number; title: string; chars: number }[];
    durations: number[];
};

export default function CreateCompetition({
    classes,
    selectedClassId,
    passages,
    durations,
}: Props) {
    const start = new Date(Date.now() + 10 * 60_000);
    start.setSeconds(0, 0);
    const end = new Date(start.getTime() + 60 * 60_000);

    return (
        <>
            <Head title="New competition" />
            <div className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="New competition"
                    back={{ href: competitions().url, label: 'Competitions' }}
                    description="Students can try as many times as they like while the competition is open; their best score counts. Winners are decided when it closes."
                />

                <Form
                    {...store.form()}
                    transform={(data) => ({
                        ...data,
                        starts_at: localInputToIso(
                            String(data.starts_at ?? ''),
                        ),
                        ends_at: localInputToIso(String(data.ends_at ?? '')),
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
                                    placeholder="Friday speed showdown"
                                />
                                <InputError message={errors.title} />
                            </div>
                            <div className="grid gap-2">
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
                            <div className="grid gap-2">
                                <Label htmlFor="text_passage_id">Passage</Label>
                                <select
                                    id="text_passage_id"
                                    name="text_passage_id"
                                    className={selectClass}
                                    required
                                >
                                    {passages.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.title} ({p.chars} characters)
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.text_passage_id} />
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="duration_seconds">
                                        Test length
                                    </Label>
                                    <select
                                        id="duration_seconds"
                                        name="duration_seconds"
                                        defaultValue={60}
                                        className={selectClass}
                                    >
                                        {durations.map((d) => (
                                            <option key={d} value={d}>
                                                {d} seconds
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={errors.duration_seconds}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="min_accuracy">
                                        Minimum accuracy (%)
                                    </Label>
                                    <Input
                                        id="min_accuracy"
                                        name="min_accuracy"
                                        type="number"
                                        min={50}
                                        max={100}
                                        step="0.5"
                                        defaultValue={90}
                                        required
                                    />
                                    <InputError message={errors.min_accuracy} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="starts_at">Opens</Label>
                                    <Input
                                        id="starts_at"
                                        name="starts_at"
                                        type="datetime-local"
                                        defaultValue={isoToLocalInput(start)}
                                        required
                                    />
                                    <InputError message={errors.starts_at} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="ends_at">Closes</Label>
                                    <Input
                                        id="ends_at"
                                        name="ends_at"
                                        type="datetime-local"
                                        defaultValue={isoToLocalInput(end)}
                                        required
                                    />
                                    <InputError message={errors.ends_at} />
                                </div>
                            </div>
                            <div>
                                <Button type="submit" disabled={processing}>
                                    Schedule competition
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CreateCompetition.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Competitions', href: competitions() },
    ],
};
