import { Head } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { TypingSession } from '@/features/typing/ui/typing-session';
import type { SessionRequest } from '@/features/typing/ui/types';
import { practice } from '@/routes';
import { custom } from '@/routes/practice';

const MIN = 20;
const MAX = 3000;

export default function CustomPractice() {
    const [draft, setDraft] = useState('');
    const [request, setRequest] = useState<SessionRequest | null>(null);
    const length = draft.trim().length;
    const error =
        length > 0 && length < MIN
            ? `Please enter at least ${MIN} characters.`
            : length > MAX
              ? `Please keep it under ${MAX} characters.`
              : null;

    return (
        <>
            <Head title="Custom text" />
            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6">
                <h1 className="text-2xl font-semibold tracking-tight">
                    Custom text
                </h1>

                {request ? (
                    <>
                        <TypingSession mode="saved" request={request} />
                        <Button
                            variant="link"
                            className="self-start px-0"
                            onClick={() => setRequest(null)}
                        >
                            Use different text
                        </Button>
                    </>
                ) : (
                    <form
                        className="space-y-4"
                        onSubmit={(event) => {
                            event.preventDefault();

                            if (!error && length >= MIN) {
                                setRequest({ type: 'custom', text: draft });
                            }
                        }}
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="custom-text">
                                Text to practise
                            </Label>
                            <textarea
                                id="custom-text"
                                value={draft}
                                onChange={(event) =>
                                    setDraft(event.target.value)
                                }
                                rows={8}
                                maxLength={MAX + 500}
                                className="w-full rounded-xl border border-input bg-transparent p-4 text-base shadow-xs focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                                placeholder="Paste or type the text you want to practise…"
                                aria-describedby="custom-text-hint"
                            />
                            <p
                                id="custom-text-hint"
                                className="text-xs text-muted-foreground"
                            >
                                {length} / {MAX} characters. Custom text is
                                saved to your history but does not count towards
                                rankings.
                            </p>
                            <InputError message={error ?? undefined} />
                        </div>
                        <Button
                            type="submit"
                            disabled={Boolean(error) || length < MIN}
                        >
                            Start typing
                        </Button>
                    </form>
                )}
            </div>
        </>
    );
}

CustomPractice.layout = {
    breadcrumbs: [
        { title: 'Practice', href: practice() },
        { title: 'Custom text', href: custom() },
    ],
};
