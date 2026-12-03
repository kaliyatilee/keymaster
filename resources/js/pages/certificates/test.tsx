import { Head, Link } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { PageHeader } from '@/features/classrooms/components';
import { TypingSession } from '@/features/typing/ui/typing-session';
import type { SessionRequest } from '@/features/typing/ui/types';
import { certificates } from '@/routes';

export default function CertificateTest({
    request,
    durationSeconds,
    minAccuracy,
}: {
    request: SessionRequest;
    durationSeconds: number;
    minAccuracy: number;
}) {
    return (
        <>
            <Head title="Certificate test" />
            <div className="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Certificate test"
                    back={{ href: certificates().url, label: 'Certificates' }}
                />
                <div className="flex gap-3 rounded-2xl border border-border bg-muted/40 p-4 text-sm">
                    <Info
                        className="mt-0.5 size-4 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <p>
                        Type for {durationSeconds / 60} minutes. Backspace is
                        allowed, and you cannot pause. Results with at least{' '}
                        {minAccuracy}% accuracy that pass our checks can become
                        a certificate on the{' '}
                        <Link href={certificates()} className="underline">
                            Certificates page
                        </Link>
                        .
                    </p>
                </div>
                <TypingSession mode="saved" request={request} />
            </div>
        </>
    );
}

CertificateTest.layout = {
    breadcrumbs: [{ title: 'Certificates', href: certificates() }],
};
