/**
 * The shopper's language and currency, and the two helpers every storefront component uses:
 * t() for fixed wording and money() for prices. The server decides the values (see App\Storefront\Locale);
 * with nothing set, everything is English and rupees, which is also what the editor shows.
 */
export type LocaleData = {
    language: string;
    currency: { code: string; symbol: string; perRupee: number };
    languages: { code: string; name: string }[];
    currencies: { code: string; symbol: string }[];
    strings: Record<string, string>;
};

let current: LocaleData | null = null;

/** Called by the page shell each render, before anything below it asks for a translation or a price. */
export const setLocale = (locale?: LocaleData | null) => {
    current = locale ?? null;
};

export const getLocale = () => current;

/** The words in the shopper's language, or the English they were written in. `{name}` marks a value to fill in. */
export function t(text: string, values?: Record<string, string | number>): string {
    const out = current?.strings?.[text] ?? text;

    return values ? out.replace(/\{(\w+)\}/g, (_, key: string) => String(values[key] ?? '')) : out;
}

const formats = new Map<string, Intl.NumberFormat>();

/** Integer paise as a price in the shopper's currency (rupees unless they picked another). */
export function money(paise: number): string {
    const code = current?.currency.code ?? 'INR';

    if (code === 'INR') {
        const key = paise % 100 === 0 ? 'INR0' : 'INR2';

        if (!formats.has(key)) {
            formats.set(key, new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: paise % 100 === 0 ? 0 : 2 }));
        }

        return formats.get(key)!.format(paise / 100);
    }

    if (!formats.has(code)) {
        formats.set(code, new Intl.NumberFormat('en-US', { style: 'currency', currency: code }));
    }

    return formats.get(code)!.format((paise / 100) * (current?.currency.perRupee ?? 1));
}

/** Integer paise in rupees, whatever currency the shopper is looking at: what an order is actually charged in. */
export const inr = (paise: number) => new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR', maximumFractionDigits: paise % 100 === 0 ? 0 : 2 }).format(paise / 100);

/** True when prices are shown in a currency other than the one the order is charged in. */
export const convertedPrices = () => (current?.currency.code ?? 'INR') !== 'INR';
