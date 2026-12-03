import { usePage } from '@inertiajs/react';
import { Clock, Info } from 'lucide-react';

/**
 * Tells someone who asked for a teacher account where their request stands.
 * The status comes from the server (shared auth.user.teacher_request).
 */
export function TeacherRequestBanner() {
    const { auth } = usePage().props;
    const status = auth.user?.teacher_request ?? null;

    if (status === null) {
        return null;
    }

    const pending = status === 'pending';
    const Icon = pending ? Clock : Info;

    return (
        <div
            role="status"
            className="mx-4 mt-4 flex gap-3 rounded-2xl border border-primary/30 bg-primary/5 p-4 text-sm md:mx-6"
        >
            <Icon
                className="mt-0.5 size-4 shrink-0 text-primary"
                aria-hidden="true"
            />
            <p>
                {pending ? (
                    <>
                        <span className="font-medium">
                            Your teacher account is waiting for approval.
                        </span>{' '}
                        An administrator will review it soon
                        {auth.user?.email_verified_at
                            ? ''
                            : ' (please verify your email address first)'}
                        . You can practise as a student in the meantime, and we
                        will email you when it is approved.
                    </>
                ) : (
                    <>
                        <span className="font-medium">
                            Your teacher request was not approved.
                        </span>{' '}
                        Your student account works as before. Check your email
                        for details.
                    </>
                )}
            </p>
        </div>
    );
}
