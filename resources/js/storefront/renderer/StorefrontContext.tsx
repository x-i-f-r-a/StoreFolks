import { createContext, useContext } from 'react';
import type { ReactNode } from 'react';

import { setLocale } from '../locale';
import type { LocaleData } from '../locale';
import type { CartData, PageContext, SfLinkValue } from '../types';

type Value = {
    cartCount: number;
    cartQuote: CartData | null;
    context: PageContext;
    /** The header menu and store name, so the footer can reuse them when it has no links of its own. */
    menu?: { label: string; link: SfLinkValue }[];
    brand?: string;
    customer?: { accounts: 'optional' | 'required' | 'off'; name: string | null };
    /** The store's name and contact details, for the footer. */
    store?: { name: string; phone?: string | null; email?: string | null; city?: string | null };
    /** The shopper's language and currency. */
    locale?: LocaleData;
    /** Small facts apps share with every page, by app id (the wishlist: which products are saved). */
    apps?: Record<string, unknown>;
};

const StorefrontContext = createContext<Value>({ cartCount: 0, cartQuote: null, context: {} });

/** Page-level data that commerce sections and the header read (cart, product, order...). */
export const useStorefront = () => useContext(StorefrontContext);

export function StorefrontProvider({ value, children }: { value: Value; children: ReactNode }) {
    // Set before the page below renders, so every price and label on it already speaks the shopper's language.
    setLocale(value.locale);

    return <StorefrontContext.Provider value={value}>{children}</StorefrontContext.Provider>;
}
