import QRCode from 'qrcode';
import { useEffect, useState } from 'react';

export type CertificateData = {
    code: string;
    name: string;
    netWpm: number;
    accuracy: number;
    durationSeconds: number;
    issuedAt: string;
    valid: boolean;
    verifyUrl: string;
};

/** The printable certificate, with a QR code pointing at its public page. */
export function CertificateCard({
    certificate,
    appName,
}: {
    certificate: CertificateData;
    appName: string;
}) {
    const [qr, setQr] = useState<string | null>(null);

    useEffect(() => {
        QRCode.toDataURL(certificate.verifyUrl, { margin: 1, width: 160 })
            .then(setQr)
            .catch(() => setQr(null));
    }, [certificate.verifyUrl]);

    return (
        <article className="relative overflow-hidden rounded-2xl border-4 border-double border-primary/40 bg-card p-8 text-center sm:p-12 print:border-primary">
            <p className="text-sm tracking-[0.3em] text-muted-foreground uppercase">
                {appName}
            </p>
            <h1 className="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">
                Certificate of Typing Speed
            </h1>
            <p className="mt-6 text-muted-foreground">This certifies that</p>
            <p className="mt-2 text-2xl font-semibold sm:text-3xl">
                {certificate.name}
            </p>
            <p className="mt-6 text-muted-foreground">
                typed at a verified speed of
            </p>
            <p className="mt-2 text-5xl font-semibold text-primary tabular-nums">
                {Math.round(certificate.netWpm)}{' '}
                <span className="text-2xl">WPM</span>
            </p>
            <p className="mt-2 text-lg">
                with {certificate.accuracy}% accuracy in a{' '}
                {certificate.durationSeconds / 60}-minute test
            </p>
            <div className="mt-8 flex flex-wrap items-end justify-between gap-6 text-left text-sm">
                <div>
                    <p className="text-muted-foreground">Issued</p>
                    <p className="font-medium">
                        {new Date(certificate.issuedAt).toLocaleDateString(
                            undefined,
                            { dateStyle: 'long' },
                        )}
                    </p>
                    <p className="mt-2 text-muted-foreground">
                        Certificate code
                    </p>
                    <p className="font-mono font-semibold tracking-wider">
                        {certificate.code}
                    </p>
                </div>
                <div className="text-center">
                    {qr && (
                        <img
                            src={qr}
                            alt={`QR code to verify certificate ${certificate.code}`}
                            className="mx-auto size-28"
                        />
                    )}
                    <p className="mt-1 max-w-48 text-xs break-all text-muted-foreground">
                        {certificate.verifyUrl}
                    </p>
                </div>
            </div>
            <p className="mt-6 text-xs text-muted-foreground">
                Net WPM counts only correctly typed words. The test was timed
                and checked by {appName}'s anti-cheating rules.
            </p>
        </article>
    );
}
