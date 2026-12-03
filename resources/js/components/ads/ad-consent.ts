/**
 * Advertising-cookie consent, remembered in a first-party cookie for a
 * year. Nothing from the ad network loads until the user says yes.
 */
export type AdConsent = 'granted' | 'denied' | null;

const COOKIE = 'km_ad_consent';

export function readAdConsent(): AdConsent {
    if (typeof document === 'undefined') {
        return null;
    }

    const match = document.cookie.match(
        new RegExp(`(?:^|;\\s*)${COOKIE}=(granted|denied)`),
    );

    return match ? (match[1] as AdConsent) : null;
}

export function writeAdConsent(value: Exclude<AdConsent, null>): void {
    document.cookie = `${COOKIE}=${value}; Max-Age=${60 * 60 * 24 * 365}; Path=/; SameSite=Lax`;
    window.dispatchEvent(new CustomEvent('km:ad-consent', { detail: value }));
}
