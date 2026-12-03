import { Form, Head } from '@inertiajs/react';
import { useMemo } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { selectClass } from '@/features/classrooms/format';
import { login, register } from '@/routes';
import { privacy, terms } from '@/routes/pages';
import { store } from '@/routes/schools/register';

const countries: [string, string][] = [
    ['ZW', 'Zimbabwe'],
    ['ZA', 'South Africa'],
    ['ZM', 'Zambia'],
    ['BW', 'Botswana'],
    ['MZ', 'Mozambique'],
    ['MW', 'Malawi'],
    ['NA', 'Namibia'],
    ['KE', 'Kenya'],
    ['NG', 'Nigeria'],
    ['GH', 'Ghana'],
    ['GB', 'United Kingdom'],
    ['US', 'United States'],
];

export default function RegisterSchool() {
    const timezone = useMemo(
        () => Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
        [],
    );

    return (
        <>
            <Head title="Register your school" />
            <Form
                {...store.form()}
                resetOnSuccess={['password', 'password_confirmation']}
                disableWhileProcessing
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <input type="hidden" name="timezone" value={timezone} />

                        <fieldset className="grid gap-4">
                            <legend className="mb-1 text-sm font-semibold">
                                Your school
                            </legend>
                            <div className="grid gap-2">
                                <Label htmlFor="school_name">School name</Label>
                                <Input
                                    id="school_name"
                                    name="school_name"
                                    required
                                    maxLength={150}
                                    autoFocus
                                />
                                <InputError message={errors.school_name} />
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="country">Country</Label>
                                    <select
                                        id="country"
                                        name="country"
                                        defaultValue="ZW"
                                        className={selectClass}
                                    >
                                        {countries.map(([code, name]) => (
                                            <option key={code} value={code}>
                                                {name}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.country} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="city">City or town</Label>
                                    <Input
                                        id="city"
                                        name="city"
                                        maxLength={100}
                                    />
                                    <InputError message={errors.city} />
                                </div>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="phone">
                                    School phone (optional)
                                </Label>
                                <Input
                                    id="phone"
                                    name="phone"
                                    type="tel"
                                    maxLength={30}
                                    autoComplete="tel"
                                />
                                <InputError message={errors.phone} />
                            </div>
                        </fieldset>

                        <fieldset className="grid gap-4">
                            <legend className="mb-1 text-sm font-semibold">
                                You (school administrator)
                            </legend>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Full name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    autoComplete="name"
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="username">Username</Label>
                                <Input
                                    id="username"
                                    name="username"
                                    required
                                    autoComplete="username"
                                    autoCapitalize="none"
                                    pattern="[a-z0-9_]{3,30}"
                                />
                                <InputError message={errors.username} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Work email</Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    required
                                    autoComplete="email"
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="date_of_birth">
                                    Date of birth
                                </Label>
                                <Input
                                    id="date_of_birth"
                                    name="date_of_birth"
                                    type="date"
                                    required
                                />
                                <p className="text-xs text-muted-foreground">
                                    School administrators must be 18 or older.
                                </p>
                                <InputError message={errors.date_of_birth} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password">Password</Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    autoComplete="new-password"
                                />
                                <InputError message={errors.password} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    Confirm password
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    required
                                    autoComplete="new-password"
                                />
                            </div>
                        </fieldset>

                        <div className="grid gap-2">
                            <div className="flex items-start gap-3">
                                <Checkbox id="terms" name="terms" value="1" />
                                <Label
                                    htmlFor="terms"
                                    className="leading-snug font-normal"
                                >
                                    I accept the{' '}
                                    <TextLink href={terms()}>Terms</TextLink>{' '}
                                    and{' '}
                                    <TextLink href={privacy()}>
                                        Privacy Policy
                                    </TextLink>
                                    , and I am authorised to register this
                                    school.
                                </Label>
                            </div>
                            <InputError message={errors.terms} />
                        </div>

                        <Button
                            type="submit"
                            className="w-full"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            Register school
                        </Button>

                        <p className="text-center text-sm text-muted-foreground">
                            Your school starts on the free plan (2 teachers, 30
                            students). Upgrade any time from Billing.
                            <span className="mt-2 block">
                                Just for you?{' '}
                                <TextLink href={register()}>
                                    Create a personal account
                                </TextLink>{' '}
                                · <TextLink href={login()}>Log in</TextLink>
                            </span>
                        </p>
                    </>
                )}
            </Form>
        </>
    );
}

RegisterSchool.layout = {
    title: 'Register your school',
    description: 'Create a school account, then add your teachers',
};
