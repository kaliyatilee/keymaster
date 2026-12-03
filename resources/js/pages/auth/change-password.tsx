import { Form, Head, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { update } from '@/routes/password/change';

export default function ChangePassword({ username }: { username: string }) {
    return (
        <>
            <Head title="Choose your password" />
            <Form {...update.form()} resetOnError className="space-y-6">
                {({ processing, errors }) => (
                    <>
                        <p className="text-sm text-muted-foreground">
                            Signed in as{' '}
                            <span className="font-medium text-foreground">
                                {username}
                            </span>
                            .
                        </p>
                        <div className="grid gap-2">
                            <Label htmlFor="current_password">
                                Password from your login card
                            </Label>
                            <PasswordInput
                                id="current_password"
                                name="current_password"
                                autoComplete="current-password"
                                autoFocus
                                required
                            />
                            <InputError message={errors.current_password} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password">New password</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                required
                            />
                            <InputError message={errors.password} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Type the new password again
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                                required
                            />
                        </div>
                        <Button
                            className="w-full"
                            disabled={processing}
                            data-test="change-password-button"
                        >
                            {processing && <Spinner />}
                            Save my password
                        </Button>
                        <p className="text-center text-sm">
                            <Link
                                href={logout()}
                                as="button"
                                className="text-muted-foreground underline"
                            >
                                Sign out
                            </Link>
                        </p>
                    </>
                )}
            </Form>
        </>
    );
}

ChangePassword.layout = {
    title: 'Choose your own password',
    description:
        'Your teacher gave you a one-time password. Pick a new one that only you know.',
};
