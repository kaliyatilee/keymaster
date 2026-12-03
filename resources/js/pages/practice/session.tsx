import { Head } from '@inertiajs/react';
import { TypingSession } from '@/features/typing/ui/typing-session';
import type { SessionRequest } from '@/features/typing/ui/types';
import { practice } from '@/routes';

type Props = {
    title: string;
    request: SessionRequest;
};

export default function PracticeSession({ title, request }: Props) {
    return (
        <>
            <Head title={title} />
            <div className="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6">
                <h1 className="text-2xl font-semibold tracking-tight">
                    {title}
                </h1>
                <TypingSession
                    key={JSON.stringify(request)}
                    mode="saved"
                    request={request}
                />
            </div>
        </>
    );
}

PracticeSession.layout = {
    breadcrumbs: [{ title: 'Practice', href: practice() }],
};
