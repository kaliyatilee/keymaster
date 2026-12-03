import { usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { readAdConsent } from './ad-consent';
import type { AdConsent } from './ad-consent';

declare global {
    interface Window {
        adsbygoogle?: unknown[];
    }
}

function loadScript(clientId: string): void {
    if (document.querySelector('script[data-km-ads]')) {
        return;
    }

    const script = document.createElement('script');
    script.async = true;
    script.dataset.kmAds = 'true';
    script.crossOrigin = 'anonymous';
    script.src = `https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=${encodeURIComponent(clientId)}`;
    document.head.appendChild(script);
}

/**
 * One ad unit. Renders nothing unless the server allowed ads for this
 * user (signed-in adult, no paid plan) and they accepted ad cookies.
 */
export function AdSlot({ className }: { className?: string }) {
    const { ads } = usePage().props;
    const [consent, setConsent] = useState<AdConsent>(() => readAdConsent());
    const pushed = useRef(false);

    useEffect(() => {
        const onChange = () => setConsent(readAdConsent());
        window.addEventListener('km:ad-consent', onChange);

        return () => window.removeEventListener('km:ad-consent', onChange);
    }, []);

    useEffect(() => {
        if (!ads || consent !== 'granted' || pushed.current) {
            return;
        }

        loadScript(ads.clientId);
        pushed.current = true;
        (window.adsbygoogle = window.adsbygoogle || []).push({});
    }, [ads, consent]);

    if (!ads || consent !== 'granted') {
        return null;
    }

    return (
        <aside aria-label="Advertisement" className={className}>
            <p className="mb-1 text-xs text-muted-foreground">Advertisement</p>
            <ins
                className="adsbygoogle block"
                data-ad-client={ads.clientId}
                data-ad-slot={ads.slotId}
                data-ad-format="auto"
                data-full-width-responsive="true"
            />
        </aside>
    );
}
