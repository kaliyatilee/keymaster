import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import { readAdConsent, writeAdConsent } from './ad-consent';
import { Button } from '@/components/ui/button';

/**
 * Asks adults who may see ads whether to allow advertising cookies.
 * Shown only when the server allows ads for this user and they haven't
 * answered yet.
 */
export function AdConsentBanner() {
    const { ads } = usePage().props;
    const [answered, setAnswered] = useState(() => readAdConsent() !== null);

    if (!ads || answered) {
        return null;
    }

    const answer = (value: 'granted' | 'denied') => {
        writeAdConsent(value);
        setAnswered(true);
    };

    return (
        <div
            role="dialog"
            aria-labelledby="ad-consent-title"
            className="fixed inset-x-4 bottom-4 z-50 mx-auto max-w-xl rounded-2xl border border-border bg-card p-4 shadow-lg"
        >
            <p id="ad-consent-title" className="font-medium">
                Allow advertising cookies?
            </p>
            <p className="mt-1 text-sm text-muted-foreground">
                Free accounts for adults show a few ads, which help keep
                TypingLeague free for schools. The ad provider uses cookies to
                choose them. Children and paid plans never see ads.
            </p>
            <div className="mt-3 flex gap-2">
                <Button size="sm" onClick={() => answer('granted')}>
                    Allow
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => answer('denied')}
                >
                    No thanks
                </Button>
            </div>
        </div>
    );
}
