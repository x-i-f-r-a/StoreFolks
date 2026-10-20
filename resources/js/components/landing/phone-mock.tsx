import { Heart, Menu, Plus, Search, ShoppingBag, Star } from 'lucide-react';
import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export type MockProduct = { name: string; price: string; tone: string; note?: string };

export type MockTheme = {
    layout: 'editorial' | 'soft' | 'tech' | 'market' | 'bento' | 'luxe';
    store: string;
    tagline: string;
    headline: string;
    cta: string;
    hero: string;
    accent: string;
    products: MockProduct[];
};

/**
 * Six storefronts that differ in structure, not just colour: an editorial lookbook, a soft rounded kit builder, a dark spec
 * sheet, a market-style list, an asymmetric tile board and a gold-edged luxe layout. They stand for the kinds of layout the
 * blocks and themes can make, so a visitor sees range, not one template in six paints.
 */
export const mockThemes: Record<string, MockTheme> = {
    fashion: {
        layout: 'editorial',
        store: 'Kora & Co.',
        tagline: 'Autumn lookbook',
        headline: 'Quiet colours, loud craft',
        cta: 'Shop the edit',
        hero: 'from-rose-400 via-orange-300 to-amber-200',
        accent: 'bg-rose-600',
        products: [
            { name: 'Linen kurta', price: '₹1,299', tone: 'bg-rose-200' },
            { name: 'Block-print dupatta', price: '₹799', tone: 'bg-amber-200' },
            { name: 'Cotton co-ord', price: '₹1,899', tone: 'bg-orange-200' },
        ],
    },
    beauty: {
        layout: 'soft',
        store: 'Glow Ritual',
        tagline: 'Skin that feels cared for',
        headline: 'Build your own kit',
        cta: 'Start the quiz',
        hero: 'from-fuchsia-200 via-pink-100 to-violet-100',
        accent: 'bg-fuchsia-700',
        products: [
            { name: 'Vitamin C serum', price: '₹649', tone: 'bg-pink-200' },
            { name: 'Kumkumadi oil', price: '₹899', tone: 'bg-fuchsia-200' },
            { name: 'SPF 50 gel', price: '₹449', tone: 'bg-violet-200' },
            { name: 'Rose lip balm', price: '₹199', tone: 'bg-rose-200' },
        ],
    },
    electronics: {
        layout: 'tech',
        store: 'Volt Hub',
        tagline: 'New in',
        headline: '65W. Pocket sized.',
        cta: 'View specs',
        hero: 'from-sky-500 via-cyan-400 to-indigo-500',
        accent: 'bg-cyan-400',
        products: [
            { name: 'ANC earbuds', price: '₹2,499', tone: 'bg-sky-500', note: '40h battery' },
            { name: '65W GaN charger', price: '₹1,299', tone: 'bg-cyan-500', note: '3 ports' },
            { name: 'Smart band', price: '₹1,799', tone: 'bg-indigo-500', note: 'AMOLED' },
            { name: 'Power bank', price: '₹1,499', tone: 'bg-blue-500', note: '20,000 mAh' },
        ],
    },
    food: {
        layout: 'market',
        store: 'Masala Mandi',
        tagline: 'Fresh batch today',
        headline: 'Small-batch, straight from home',
        cta: 'Order today',
        hero: 'from-amber-300 via-yellow-200 to-orange-100',
        accent: 'bg-amber-700',
        products: [
            { name: 'Mango pickle', price: '₹249', tone: 'bg-amber-300', note: '350 g' },
            { name: 'Millet cookies', price: '₹329', tone: 'bg-yellow-300', note: 'Box of 12' },
            { name: 'Filter coffee', price: '₹399', tone: 'bg-orange-300', note: '250 g' },
            { name: 'Podi trio', price: '₹449', tone: 'bg-lime-300', note: '3 jars' },
        ],
    },
    home: {
        layout: 'bento',
        store: 'Ghar Studio',
        tagline: 'Handmade for every corner',
        headline: 'Things that make a house a home',
        cta: 'Explore',
        hero: 'from-emerald-300 via-teal-200 to-lime-100',
        accent: 'bg-emerald-800',
        products: [
            { name: 'Jute planter', price: '₹599', tone: 'bg-emerald-300' },
            { name: 'Brass diya set', price: '₹749', tone: 'bg-lime-300' },
            { name: 'Cane lamp', price: '₹1,699', tone: 'bg-teal-300' },
            { name: 'Cushion cover', price: '₹499', tone: 'bg-green-200' },
        ],
    },
    jewellery: {
        layout: 'luxe',
        store: 'ZARI & ZINC',
        tagline: 'Everyday heirlooms',
        headline: 'Worn daily. Kept forever.',
        cta: 'Discover',
        hero: 'from-yellow-200 via-amber-100 to-stone-200',
        accent: 'bg-stone-900',
        products: [
            { name: 'Jhumka earrings', price: '₹899', tone: 'bg-yellow-200' },
            { name: 'Kundan choker', price: '₹1,499', tone: 'bg-amber-200' },
            { name: 'Silver anklet', price: '₹1,099', tone: 'bg-stone-200' },
            { name: 'Temple ring', price: '₹699', tone: 'bg-orange-200' },
        ],
    },
};

const Cart = ({ dark = false }: { dark?: boolean }) => (
    <div className={cn('absolute inset-x-3 bottom-3 flex items-center justify-between rounded-full px-4 py-2 text-[8px] font-bold', dark ? 'bg-white text-neutral-900' : 'bg-ink text-white')}>
        <span>2 items · ₹2,098</span>
        <span className={cn('rounded-full px-2 py-0.5', dark ? 'bg-neutral-900 text-white' : 'bg-white text-ink')}>Checkout</span>
    </div>
);

/** Editorial: a tall picture with the words over it, then a row of tall cards you swipe. */
function Editorial({ t }: { t: MockTheme }) {
    return (
        <>
            <div className="flex items-center justify-between px-4 pt-7 pb-2">
                <Menu className="size-3.5" />
                <span className="font-serif text-[12px] font-bold tracking-tight italic">{t.store}</span>
                <ShoppingBag className="size-3.5" />
            </div>
            <div className={cn('relative mx-0 h-[44%] bg-gradient-to-b', t.hero)}>
                <div className="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/55 to-transparent p-4 pt-10 text-white">
                    <p className="text-[7px] font-bold tracking-[0.2em] uppercase opacity-80">{t.tagline}</p>
                    <p className="mt-1 font-serif text-[17px] leading-[1.05] font-bold">{t.headline}</p>
                    <span className="mt-2 inline-block border-b border-white pb-0.5 text-[8px] font-bold">{t.cta}</span>
                </div>
            </div>
            <div className="mt-3 flex gap-2 overflow-hidden pl-4">
                {t.products.map((p) => (
                    <div key={p.name} className="w-[46%] shrink-0">
                        <div className={cn('aspect-[3/4] rounded-sm', p.tone)} />
                        <p className="mt-1 truncate font-serif text-[8px] italic">{p.name}</p>
                        <p className="text-[8px] font-bold">{p.price}</p>
                    </div>
                ))}
            </div>
            <Cart />
        </>
    );
}

/** Soft: round things, centred words, a row of concerns to shop by, and pill-shaped product cards. */
function Soft({ t }: { t: MockTheme }) {
    return (
        <div className="bg-pink-50/60">
            <div className="flex items-center justify-between px-4 pt-7 pb-2">
                <Search className="size-3.5" />
                <span className="text-[11px] font-extrabold tracking-tight">{t.store}</span>
                <ShoppingBag className="size-3.5" />
            </div>
            <div className={cn('mx-3 rounded-[1.6rem] bg-gradient-to-br p-4 text-center', t.hero)}>
                <p className="text-[7px] font-bold tracking-widest uppercase opacity-60">{t.tagline}</p>
                <p className="mx-auto mt-1 max-w-[75%] text-[14px] leading-tight font-extrabold">{t.headline}</p>
                <span className={cn('mt-2.5 inline-block rounded-full px-3.5 py-1 text-[8px] font-bold text-white', t.accent)}>{t.cta}</span>
            </div>
            <div className="mt-3 flex justify-center gap-1.5 px-3">
                {['Glow', 'Calm', 'Repair', 'Sun'].map((c) => (
                    <span key={c} className="rounded-full bg-white px-2 py-1 text-[7px] font-semibold shadow-xs">
                        {c}
                    </span>
                ))}
            </div>
            <div className="mt-3 grid grid-cols-2 gap-x-2 gap-y-3 px-3">
                {t.products.map((p) => (
                    <div key={p.name} className="text-center">
                        <div className={cn('relative mx-auto aspect-square w-[82%] rounded-full', p.tone)}>
                            <Heart className="absolute top-1 right-1 size-2.5 text-neutral-600" />
                        </div>
                        <p className="mt-1 truncate text-[8px] font-semibold">{p.name}</p>
                        <p className="text-[8px] font-bold text-fuchsia-700">{p.price}</p>
                    </div>
                ))}
            </div>
            <Cart />
        </div>
    );
}

/** Tech: dark, a big number as the headline, and products as spec rows rather than tiles. */
function Tech({ t }: { t: MockTheme }) {
    return (
        <div className="h-full bg-neutral-950 text-white">
            <div className="flex items-center justify-between px-4 pt-7 pb-2">
                <span className="font-mono text-[10px] font-bold tracking-tight">
                    {t.store}
                    <span className="text-cyan-400">_</span>
                </span>
                <div className="flex gap-2">
                    <Search className="size-3.5" />
                    <ShoppingBag className="size-3.5" />
                </div>
            </div>
            <div className={cn('mx-3 overflow-hidden rounded-xl bg-gradient-to-br p-3.5', t.hero)}>
                <p className="font-mono text-[7px] tracking-widest uppercase opacity-80">{t.tagline}</p>
                <p className="mt-1 text-[19px] leading-none font-black tracking-tight">{t.headline}</p>
                <span className="mt-2.5 inline-block rounded-md bg-white px-2.5 py-1 text-[8px] font-bold text-neutral-900">{t.cta}</span>
            </div>
            <div className="mt-2.5 space-y-1.5 px-3">
                {t.products.map((p) => (
                    <div key={p.name} className="flex items-center gap-2 rounded-lg bg-white/[0.07] p-1.5">
                        <div className={cn('size-9 shrink-0 rounded-md', p.tone)} />
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-[8px] font-bold">{p.name}</p>
                            <span className="rounded bg-white/10 px-1 py-px font-mono text-[6px] text-cyan-300">{p.note}</span>
                        </div>
                        <span className="text-[8px] font-bold">{p.price}</span>
                    </div>
                ))}
            </div>
            <Cart dark />
        </div>
    );
}

/** Market: warm, a sticker on the hero, and one wide card per product with an obvious add button. */
function Market({ t }: { t: MockTheme }) {
    return (
        <div className="h-full bg-amber-50">
            <div className="flex items-center justify-between px-4 pt-7 pb-2">
                <span className="text-[11px] font-black tracking-tight text-amber-900">{t.store}</span>
                <div className="flex items-center gap-2 text-amber-900">
                    <Search className="size-3.5" />
                    <ShoppingBag className="size-3.5" />
                </div>
            </div>
            <div className={cn('relative mx-3 rounded-xl bg-gradient-to-br p-3.5', t.hero)}>
                <span className="absolute -top-1.5 right-3 rotate-6 rounded-md bg-red-600 px-1.5 py-0.5 text-[7px] font-black text-white">{t.tagline}</span>
                <p className="max-w-[78%] text-[14px] leading-tight font-black text-amber-950">{t.headline}</p>
                <span className={cn('mt-2 inline-block rounded-md px-2.5 py-1 text-[8px] font-bold text-white', t.accent)}>{t.cta}</span>
            </div>
            <div className="mt-2.5 space-y-1.5 px-3">
                {t.products.slice(0, 3).map((p) => (
                    <div key={p.name} className="flex items-center gap-2 rounded-xl bg-white p-1.5 shadow-xs">
                        <div className={cn('size-10 shrink-0 rounded-full', p.tone)} />
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-[8px] font-bold">{p.name}</p>
                            <p className="text-[7px] text-neutral-500">{p.note}</p>
                            <p className="text-[8px] font-black text-amber-800">{p.price}</p>
                        </div>
                        <span className="flex size-5 items-center justify-center rounded-full bg-amber-700 text-white">
                            <Plus className="size-3" />
                        </span>
                    </div>
                ))}
            </div>
            <Cart />
        </div>
    );
}

/** Bento: one large tile and smaller ones around it, in earthy tones, with the shop's words set serif. */
function Bento({ t }: { t: MockTheme }) {
    return (
        <div className="h-full bg-stone-100">
            <div className="flex items-center justify-between px-4 pt-7 pb-2">
                <Menu className="size-3.5" />
                <span className="font-serif text-[12px] font-bold">{t.store}</span>
                <ShoppingBag className="size-3.5" />
            </div>
            <div className="px-3">
                <p className="font-serif text-[16px] leading-[1.1] font-bold text-emerald-950">{t.headline}</p>
                <p className="mt-1 text-[7px] tracking-widest text-emerald-900/70 uppercase">{t.tagline}</p>
            </div>
            <div className="mt-2.5 grid grid-cols-2 grid-rows-[auto_auto] gap-2 px-3">
                <div className={cn('row-span-2 flex flex-col justify-end rounded-2xl bg-gradient-to-br p-2.5', t.hero)} style={{ minHeight: '9.5rem' }}>
                    <p className="text-[9px] font-bold">{t.products[0].name}</p>
                    <p className="text-[8px]">{t.products[0].price}</p>
                </div>
                {t.products.slice(1, 3).map((p) => (
                    <div key={p.name} className={cn('flex flex-col justify-end rounded-2xl p-2', p.tone)} style={{ minHeight: '4.5rem' }}>
                        <p className="truncate text-[8px] font-bold">{p.name}</p>
                        <p className="text-[7px]">{p.price}</p>
                    </div>
                ))}
                <div className={cn('col-span-2 flex items-center justify-between rounded-2xl p-2.5 text-white', t.accent)}>
                    <span className="font-serif text-[9px] font-bold">New: {t.products[3].name}</span>
                    <span className="rounded-full bg-white px-2 py-0.5 text-[7px] font-bold text-emerald-900">{t.cta}</span>
                </div>
            </div>
            <Cart />
        </div>
    );
}

/** Luxe: centred and quiet. An arched picture, gold lines and small capitals. */
function Luxe({ t }: { t: MockTheme }) {
    return (
        <div className="h-full bg-stone-50">
            <div className="border-b border-amber-300/70 px-4 pt-7 pb-2 text-center">
                <span className="font-serif text-[11px] tracking-[0.3em]">{t.store}</span>
            </div>
            <div className="px-6 pt-3 text-center">
                <div className={cn('mx-auto h-24 w-[62%] rounded-t-full bg-gradient-to-b', t.hero)} />
                <p className="mt-2 font-serif text-[13px] leading-tight italic">{t.headline}</p>
                <p className="mt-0.5 text-[6px] tracking-[0.25em] text-amber-700 uppercase">{t.tagline}</p>
                <span className="mt-2 inline-block border border-stone-900 px-3 py-1 text-[7px] font-bold tracking-widest uppercase">{t.cta}</span>
            </div>
            <div className="mt-3 grid grid-cols-2 gap-2 px-3">
                {t.products.slice(0, 2).map((p) => (
                    <div key={p.name} className="border border-amber-300/80 p-1.5 text-center">
                        <div className={cn('aspect-square', p.tone)} />
                        <p className="mt-1 truncate font-serif text-[8px] italic">{p.name}</p>
                        <p className="text-[8px] font-bold text-amber-700">{p.price}</p>
                    </div>
                ))}
            </div>
            <Cart />
        </div>
    );
}

const layouts: Record<MockTheme['layout'], (p: { t: MockTheme }) => ReactNode> = { editorial: Editorial, soft: Soft, tech: Tech, market: Market, bento: Bento, luxe: Luxe };

/** A pure-CSS mini storefront inside a phone frame, laid out the way its kind of store would be. */
export default function PhoneMock({ theme, className }: { theme: MockTheme; className?: string }) {
    const Layout = layouts[theme.layout];

    return (
        <div aria-hidden="true" className={cn('relative aspect-[9/18.5] w-full overflow-hidden rounded-[2.2rem] border-[7px] border-ink bg-white text-neutral-900 shadow-2xl', className)}>
            <div className="absolute top-1.5 left-1/2 z-10 h-4 w-16 -translate-x-1/2 rounded-full bg-ink" />
            <Layout t={theme} />
        </div>
    );
}
