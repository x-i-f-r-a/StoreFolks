import { t } from './locale';

/**
 * Client-side checks for storefront forms. They only save the shopper a round trip: every one of these rules is checked again
 * by the server, which is the one that decides. Keep the two in step (the patterns below match the ones in the controllers).
 */
export type Rule = (value: string, all: Record<string, unknown>) => string | null;

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const PHONE = /^[6-9]\d{9}$/;
const PIN = /^[1-9]\d{5}$/;

/** Every rule lets an empty value through except `required`, so optional fields can use the same rules. */
export const rule = {
    required:
        (message?: string): Rule =>
        (v) =>
            v.trim() === '' ? (message ?? t('This field is required.')) : null,
    email: (): Rule => (v) => (v === '' || EMAIL.test(v.trim()) ? null : t('Enter a valid email address.')),
    phone: (): Rule => (v) => (v === '' || PHONE.test(v) ? null : t('Enter a valid 10-digit mobile number.')),
    pin: (): Rule => (v) => (v === '' || PIN.test(v) ? null : t('Enter a valid 6-digit PIN code.')),
    min:
        (n: number): Rule =>
        (v) =>
            v === '' || v.trim().length >= n ? null : t('Use at least {n} characters.', { n }),
    max:
        (n: number): Rule =>
        (v) =>
            v.length <= n ? null : t('Use at most {n} characters.', { n }),
    same:
        (other: string): Rule =>
        (v, all) =>
            v === String(all[other] ?? '') ? null : t('Passwords do not match.'),
    pattern:
        (re: RegExp, message: string): Rule =>
        (v) =>
            v === '' || re.test(v) ? null : message,
    positive:
        (message: string): Rule =>
        (v) =>
            Number(v) > 0 ? null : message,
};

export type Schema = Record<string, Rule[]>;

/** The first message for each field that breaks a rule. */
export function check(data: Record<string, unknown>, schema: Schema): Record<string, string> {
    const errors: Record<string, string> = {};

    for (const [field, rules] of Object.entries(schema)) {
        const value = String(data[field] ?? '');

        for (const r of rules) {
            const message = r(value, data);

            if (message) {
                errors[field] = message;
                break;
            }
        }
    }

    return errors;
}

type FormLike = { data: object; clearErrors: () => void; setError: (errors: Record<string, string>) => void };

/**
 * Check the form's data. When something is wrong, show the messages under the fields, move focus to the first bad field and
 * return false, so the caller does not submit. Fields are found by id `f-<name>` (TextField) or by name.
 */
export function guard(form: FormLike, schema: Schema): boolean {
    form.clearErrors();
    const errors = check(form.data as Record<string, unknown>, schema);
    const bad = Object.keys(schema).find((field) => errors[field]);

    if (!bad) {
        return true;
    }

    form.setError(errors);
    requestAnimationFrame(() => {
        const el = document.getElementById(`f-${bad}`) ?? document.querySelector<HTMLElement>(`[name="${bad}"]`);
        el?.focus();
    });

    return false;
}
