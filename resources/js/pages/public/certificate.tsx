import { Head, usePage } from '@inertiajs/react';
import { CircleCheck, Printer, ShieldX } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { CertificateCard } from '@/features/billing/certificate-card';
import type { CertificateData } from '@/features/billing/certificate-card';
import PublicLayout from '@/layouts/public-layout';

export default function CertificateVerification({
    certificate,
}: {
    certificate: CertificateData;
}) {
    const { name } = usePage().props;

    return (
        <PublicLayout>
            <Head title={`Certificate ${certificate.code}`}>
                <meta name="robots" content="noindex" />
            </Head>
            <div className="mx-auto max-w-3xl px-4 py-10 sm:px-6">
                <div
                    role="status"
                    className={
                        certificate.valid
                            ? 'mb-6 flex items-center gap-3 rounded-2xl border border-emerald-500/40 bg-emerald-500/10 p-4 print:hidden'
                            : 'mb-6 flex items-center gap-3 rounded-2xl border border-destructive/40 bg-destructive/10 p-4 print:hidden'
                    }
                >
                    {certificate.valid ? (
                        <CircleCheck
                            className="size-5 shrink-0 text-emerald-600"
                            aria-hidden="true"
                        />
                    ) : (
                        <ShieldX
                            className="size-5 shrink-0 text-destructive"
                            aria-hidden="true"
                        />
                    )}
                    <p className="text-sm">
                        {certificate.valid
                            ? `This is a genuine ${name} certificate. The details below come from our records.`
                            : 'This certificate has been revoked and is no longer valid.'}
                    </p>
                    {certificate.valid && (
                        <Button
                            size="sm"
                            variant="outline"
                            className="ml-auto"
                            onClick={() => window.print()}
                        >
                            <Printer aria-hidden="true" /> Print
                        </Button>
                    )}
                </div>
                <CertificateCard certificate={certificate} appName={name} />
            </div>
        </PublicLayout>
    );
}
