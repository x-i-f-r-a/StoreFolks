import { router, useForm } from '@inertiajs/react';
import { Banknote, Check, ChevronDown, Copy, Gift, Landmark, MapPin, Percent, Smartphone, Tag, WalletCards, ChevronLeft, ChevronRight, RotateCcw, ShieldCheck, Truck } from 'lucide-react';
import { Fragment, useEffect, useMemo, useRef, useState } from 'react';
import type { ReactNode } from 'react';

import { ErrorBanner, QtyStepper } from '../../components/commerce';
import { Container, cx, Heading, Img, rupees, SfLink } from '../../components/ui';
import { useStorefront } from '../../renderer/StorefrontContext';
import type { BlockProps, ProductContext } from '../../types';
import { DEFAULT_PARTS } from './index';
import type { ProductMainProps, ProductPart } from './index';
import { Stars } from '../../components/stars';
import { t } from '../../locale';
import { WishlistHeart } from '../../components/wishlist';

type Variant = ProductContext['variants'][number];

/** Chosen option values and the variant they point to. */
function useSelection(product: ProductContext) {
    const firstSellable = product.variants.find((v) => v.inStock) ?? product.variants[0];
    const [values, setValues] = useState<(string | null)[]>(firstSellable?.options ?? [null, null, null]);

    const variant: Variant | undefined = useMemo(() => product.variants.find((v) => product.options.every((_, i) => v.options[i] === values[i])) ?? (product.options.length === 0 ? product.variants[0] : undefined), [product, values]);

    /** A value is available if some in-stock variant has it together with the other current choices. */
    const available = (optionIndex: number, value: string) => product.variants.some((v) => v.inStock && v.options[optionIndex] === value && product.options.every((_, i) => i === optionIndex || v.options[i] === values[i]));

    return { values, variant, available, choose: (i: number, value: string) => setValues(values.map((x, idx) => (idx === i ? value : x))) };
}

function Price({ variant, taxIncluded, per100 }: { variant?: Variant; taxIncluded: boolean; per100?: number }) {
    if (!variant) {
        return <p className="text-sf-muted">{t('This combination is not available.')}</p>;
    }

    const onSale = variant.compareAt !== null && variant.compareAt > variant.price;

    return (
        <div>
            <p className="flex flex-wrap items-center gap-x-3 gap-y-1">
                <span className="text-3xl font-bold tracking-tight tabular-nums">{rupees(variant.price)}</span>
                {onSale && <span className="text-lg text-sf-muted line-through tabular-nums">{rupees(variant.compareAt as number)}</span>}
                {onSale && <span className="sf-chip bg-sf-brand text-sf-brand-contrast">{t('Save {n}%', { n: Math.round((1 - variant.price / (variant.compareAt as number)) * 100) })}</span>}
            </p>
            {taxIncluded && <p className="mt-1 text-xs text-sf-muted">{t('Inclusive of all taxes')}</p>}
            {per100 && Math.floor((variant.price * per100) / 10000) > 0 && (
                <p className="mt-2 inline-flex items-center gap-1.5 text-sm font-medium text-sf-brand-text">
                    <Gift className="size-4" aria-hidden="true" />
                    {t('Earn {n} coins', { n: Math.floor((variant.price * per100) / 10000) })}
                </p>
            )}
        </div>
    );
}

type DeliveryResult = { pin: string; shipping: { name: string; price: number }[]; cod: { available: boolean; fee: number; reason: string | null } | null };

/** "Can you deliver to me?" Asks the store's own rules: shipping cost for the PIN code and whether cash on delivery works there. */
function DeliveryCheck({ product, variant }: { product: ProductContext; variant?: Variant }) {
    const [pin, setPin] = useState('');
    const [status, setStatus] = useState<'idle' | 'loading' | 'done' | 'error'>('idle');
    const [result, setResult] = useState<DeliveryResult | null>(null);

    const check = async () => {
        if (!/^[1-9]\d{5}$/.test(pin)) {
            setStatus('error');
            setResult(null);

            return;
        }

        setStatus('loading');

        try {
            const response = await fetch(`/delivery-check?pin=${pin}&amount=${variant?.price ?? 0}&product=${product.id}`, { headers: { Accept: 'application/json' } });

            if (!response.ok) {
                throw new Error('failed');
            }

            setResult((await response.json()) as DeliveryResult);
            setStatus('done');
        } catch {
            setStatus('error');
            setResult(null);
        }
    };

    return (
        <div className="rounded-sf-lg border border-current/10 p-4">
            <p className="flex items-center gap-2 text-sm font-semibold">
                <MapPin className="size-4 text-sf-brand-text" aria-hidden="true" /> {t('Delivery options')}
            </p>
            <form
                className="mt-3 flex gap-2"
                onSubmit={(e) => {
                    e.preventDefault();
                    void check();
                }}
            >
                <label htmlFor="delivery-pin" className="sr-only">
                    {t('PIN code')}
                </label>
                <input
                    id="delivery-pin"
                    inputMode="numeric"
                    autoComplete="postal-code"
                    maxLength={6}
                    value={pin}
                    onChange={(e) => setPin(e.target.value.replace(/\D/g, ''))}
                    placeholder={t('Enter PIN code')}
                    className="h-11 min-w-0 flex-1 rounded-sf border border-current/20 bg-sf-surface px-3.5 text-sm text-sf-ink outline-none placeholder:text-sf-muted/70 focus-visible:border-sf-ink focus-visible:ring-2 focus-visible:ring-sf-ink/15"
                />
                <button type="submit" disabled={status === 'loading'} className="min-h-11 cursor-pointer rounded-sf bg-sf-ink px-5 text-sm font-semibold text-sf-surface transition-opacity hover:opacity-90 disabled:opacity-50">
                    {t('Check')}
                </button>
            </form>
            <div aria-live="polite" className="mt-3 text-sm">
                {status === 'error' && <p className="text-red-600">{t('Enter a valid 6-digit PIN code.')}</p>}
                {status === 'done' && result && (
                    <ul className="grid gap-1.5">
                        <li className="flex items-start gap-2">
                            <Check className="mt-0.5 size-4 shrink-0 text-emerald-600" aria-hidden="true" />
                            <span>
                                {result.shipping.length === 0
                                    ? t('Delivery to {pin}', { pin: result.pin })
                                    : result.shipping.map((s, i) => (
                                          <span key={i} className="block">
                                              {t('Delivery to {pin}', { pin: result.pin })}: {s.name} · {s.price === 0 ? t('Free') : rupees(s.price)}
                                          </span>
                                      ))}
                            </span>
                        </li>
                        {result.cod && (
                            <li className="flex items-start gap-2">
                                <Banknote className={cx('mt-0.5 size-4 shrink-0', result.cod.available ? 'text-emerald-600' : 'text-sf-muted')} aria-hidden="true" />
                                <span className={result.cod.available ? undefined : 'text-sf-muted'}>
                                    {result.cod.available ? t('Cash on delivery is available') + (result.cod.fee > 0 ? ` (+${rupees(result.cod.fee)})` : '') : (result.cod.reason ?? t('Cash on delivery is not available here'))}
                                </span>
                            </li>
                        )}
                    </ul>
                )}
            </div>
        </div>
    );
}

const offerIcon = { bank: Landmark, upi: Smartphone, emi: WalletCards, coupon: Percent, general: Tag } as const;

/** "Best offers": what the merchant wants shoppers to know about before they buy (bank offers, cashback, EMI, codes). Display only. */
function Offers({ product }: { product: ProductContext }) {
    const [all, setAll] = useState(false);
    const [copied, setCopied] = useState<string | null>(null);
    const offers = product.offers ?? [];

    if (offers.length === 0) {
        return null;
    }

    const shown = all ? offers : offers.slice(0, 3);

    return (
        <section aria-label={t('Best offers')} className="rounded-sf-lg border border-current/10 p-4">
            <p className="flex items-center gap-2 text-sm font-semibold">
                <Tag className="size-4 text-sf-brand-text" aria-hidden="true" /> {t('Best offers')}
            </p>
            <ul className="mt-3 divide-y divide-current/10">
                {shown.map((o, i) => {
                    const Icon = offerIcon[o.kind as keyof typeof offerIcon] ?? Tag;

                    return (
                        <li key={i} className="flex gap-3 py-3 first:pt-0 last:pb-0">
                            <Icon className="mt-0.5 size-5 shrink-0 text-sf-brand-text" aria-hidden="true" />
                            <div className="min-w-0 text-sm">
                                <p className="text-[11px] font-semibold tracking-wider text-sf-muted uppercase">{o.label}</p>
                                <p className="font-semibold">{o.title}</p>
                                {o.text && <p className="text-sf-muted">{o.text}</p>}
                                {o.code && (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            void navigator.clipboard?.writeText(o.code as string);
                                            setCopied(o.code);
                                            setTimeout(() => setCopied(null), 1500);
                                        }}
                                        className="mt-1.5 inline-flex cursor-pointer items-center gap-1.5 rounded-sf border border-dashed border-current/30 px-2.5 py-1 text-xs font-semibold tracking-wider hover:bg-sf-subtle"
                                    >
                                        <Copy className="size-3" aria-hidden="true" /> {copied === o.code ? t('Copied') : o.code}
                                    </button>
                                )}
                                {o.terms && (
                                    <details className="mt-1">
                                        <summary className="cursor-pointer text-xs font-semibold text-sf-brand-text">{t('T&C')}</summary>
                                        <p className="mt-1 text-xs text-sf-muted">{o.terms}</p>
                                    </details>
                                )}
                            </div>
                        </li>
                    );
                })}
            </ul>
            {offers.length > 3 && (
                <button type="button" onClick={() => setAll(!all)} className="mt-3 cursor-pointer text-sm font-semibold text-sf-brand-text hover:underline">
                    {all ? t('Show fewer offers') : t('View {n} more offers', { n: offers.length - 3 })}
                </button>
            )}
        </section>
    );
}

function Stock({ variant }: { variant?: Variant }) {
    if (!variant) {
        return null;
    }

    const low = variant.available !== null && variant.available > 0 && variant.available <= 5;
    const tone = !variant.inStock ? 'bg-red-500' : low ? 'bg-amber-500' : 'bg-emerald-500';
    const text = !variant.inStock ? t('Sold out') : low ? t('Only {n} left', { n: variant.available ?? 0 }) : t('In stock');

    return (
        <p className="flex items-center gap-2 text-sm font-medium">
            <span className={cx('size-2 rounded-full', tone)} aria-hidden="true" />
            {text}
        </p>
    );
}

/**
 * The promises shoppers look for beside the buy button: delivery, paying on delivery, returns and safe payment. Each line
 * appears only when it is true for this store (a free delivery rate, the cash on delivery app, the returns app).
 */
function Assurances({ product }: { product: ProductContext }) {
    const items = [
        product.freeShippingAt ? { icon: Truck, title: t('Free delivery'), text: t('On orders above {amount}', { amount: rupees(product.freeShippingAt) }) } : { icon: Truck, title: t('Delivered to your door'), text: t('Shipping across India') },
        product.cod ? { icon: Banknote, title: t('Cash on delivery'), text: t('Pay when it arrives') } : null,
        product.returns
            ? {
                  icon: RotateCcw,
                  title: product.returns.kinds.length > 1 ? t('Easy returns') : product.returns.kinds[0] === 'replacement' ? t('Easy replacement') : t('Easy returns'),
                  text: t('Within {n} days of delivery', { n: product.returns.days }),
              }
            : null,
        { icon: ShieldCheck, title: t('Secure payment'), text: t('UPI, cards and netbanking') },
    ].filter((i): i is { icon: typeof Truck; title: string; text: string } => i !== null);

    return (
        <ul className="grid grid-cols-2 gap-px overflow-hidden rounded-sf-lg border border-current/10 bg-current/10">
            {items.map((i) => (
                <li key={i.title} className="flex items-start gap-3 bg-sf-surface p-3.5">
                    <i.icon className="mt-0.5 size-5 shrink-0 text-sf-brand-text" aria-hidden="true" />
                    <span className="min-w-0">
                        <span className="block text-sm font-semibold leading-snug">{i.title}</span>
                        <span className="block text-xs text-sf-muted">{i.text}</span>
                    </span>
                </li>
            ))}
        </ul>
    );
}

function Accordion({ title, children, open = false }: { title: string; children: ReactNode; open?: boolean }) {
    return (
        <details open={open} className="group border-b border-current/10 py-4 first:border-t">
            <summary className="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-semibold tracking-wide uppercase [&::-webkit-details-marker]:hidden">
                {title}
                <ChevronDown className="size-4 transition-transform group-open:rotate-180" aria-hidden="true" />
            </summary>
            <div className="pt-3 text-[15px] leading-relaxed text-sf-muted">{children}</div>
        </details>
    );
}

function Info({ props, sticky = false }: { props: ProductMainProps; sticky?: boolean }) {
    const { context } = useStorefront();
    const product = context.product;
    const form = useForm({ variant_id: 0, quantity: 1 });
    const [added, setAdded] = useState(false);
    const buttonRef = useRef<HTMLButtonElement>(null);
    const [buttonVisible, setButtonVisible] = useState(true);
    const selection = useSelection(product ?? { id: 0, title: '', description: null, vendor: null, options: [], images: [], category: null, taxIncluded: false, variants: [] });

    useEffect(() => {
        const el = buttonRef.current;

        if (!el || typeof IntersectionObserver === 'undefined') {
            return;
        }

        const io = new IntersectionObserver(([entry]) => setButtonVisible(entry.isIntersecting));
        io.observe(el);

        return () => io.disconnect();
    }, []);

    if (!product) {
        return null;
    }

    const { variant } = selection;
    const canBuy = !!variant && variant.inStock;
    const max = variant?.available ?? 20;

    const addToCart = () => {
        if (!variant) {
            return;
        }

        setAdded(false);
        form.transform(() => ({ variant_id: variant.id, quantity: form.data.quantity }));
        form.post('/cart/add', { preserveScroll: true, onSuccess: () => setAdded(true) });
    };

    // Buy it now: into the cart and straight on to checkout, the quickest way to pay.
    const buyNow = () => {
        if (!variant) {
            return;
        }

        form.transform(() => ({ variant_id: variant.id, quantity: form.data.quantity }));
        form.post('/cart/add', { preserveScroll: true, onSuccess: () => router.visit('/checkout') });
    };

    // The parts the merchant chose, in their order. The buy buttons are the one part a product page cannot lose.
    const parts: ProductPart[] = props.parts?.length ? props.parts : DEFAULT_PARTS;
    const ordered = parts.some((p) => p.part === 'buy_buttons') ? parts : [...parts, { part: 'buy_buttons' }];

    const render = (p: ProductPart, i: number): ReactNode => {
        switch (p.part) {
            case 'breadcrumbs':
                return (
                    <nav aria-label={t('Breadcrumb')} className="flex flex-wrap items-center gap-1.5 text-xs text-sf-muted">
                        <SfLink link={{ kind: 'home', href: '/' }} className="hover:text-sf-ink">
                            {t('Home')}
                        </SfLink>
                        {product.category && (
                            <>
                                <ChevronRight className="size-3" aria-hidden="true" />
                                <SfLink link={{ kind: 'category', href: product.category.href }} className="hover:text-sf-ink">
                                    {product.category.title}
                                </SfLink>
                            </>
                        )}
                    </nav>
                );
            case 'title':
                return (
                    <div>
                        {props.showVendor !== false && product.vendor && <p className="mb-2 text-xs font-semibold tracking-[0.16em] text-sf-muted uppercase">{product.vendor}</p>}
                        <div className="flex items-start justify-between gap-3">
                            <Heading level={1} className="!text-[1.75rem] sm:!text-4xl">
                                {product.title}
                            </Heading>
                            <WishlistHeart productId={product.id} title={product.title} className="mt-1 shrink-0 !bg-transparent ring-current/15" />
                        </div>
                        {product.rating && product.rating.count > 0 && (
                            <a href="#reviews" className="mt-2 inline-flex items-center gap-2 text-sm hover:underline">
                                <Stars value={product.rating.avg} />
                                <span className="font-semibold tabular-nums">{product.rating.avg.toFixed(1)}</span>
                                <span className="text-sf-muted">({product.rating.count})</span>
                            </a>
                        )}
                    </div>
                );
            case 'price':
                return (
                    <div className="flex flex-col gap-2">
                        <Price variant={variant} taxIncluded={product.taxIncluded} per100={product.rewards?.per100} />
                        <Stock variant={variant} />
                    </div>
                );
            case 'options':
                return product.options.length ? (
                    <div className="flex flex-col gap-6">
                        {product.options.map((option, i) => (
                            <fieldset key={option.name}>
                                <legend className="mb-3 text-sm font-semibold">
                                    {option.name}: <span className="font-normal text-sf-muted">{selection.values[i]}</span>
                                </legend>
                                <div className="flex flex-wrap gap-2">
                                    {option.values.map((value) => {
                                        const selected = selection.values[i] === value;
                                        const ok = selection.available(i, value);

                                        return (
                                            <button
                                                key={value}
                                                type="button"
                                                aria-pressed={selected}
                                                onClick={() => selection.choose(i, value)}
                                                className={cx(
                                                    'min-h-11 min-w-12 cursor-pointer rounded-sf border px-4 text-sm font-medium transition-all',
                                                    selected ? 'border-sf-ink bg-sf-ink text-sf-surface shadow-sm' : 'border-current/20 bg-sf-surface hover:border-current/60',
                                                    !ok && !selected && 'text-sf-muted line-through opacity-50',
                                                )}
                                            >
                                                {value}
                                            </button>
                                        );
                                    })}
                                </div>
                            </fieldset>
                        ))}
                    </div>
                ) : null;
            case 'buy_buttons':
                return (
                    <div className="flex flex-col gap-3">
                        <div className="flex items-stretch gap-3">
                            <QtyStepper label={t('Quantity')} value={form.data.quantity} max={max} disabled={!canBuy} onChange={(q) => form.setData('quantity', Math.max(1, q))} />
                            <button ref={buttonRef} type="button" disabled={!canBuy || form.processing} onClick={addToCart} className="sf-btn sf-btn-secondary sf-btn-solid min-h-12 flex-1 text-[15px] disabled:cursor-not-allowed disabled:opacity-50">
                                {!variant ? t('Unavailable') : variant.inStock ? (form.processing ? t('Adding...') : t('Add to cart')) : t('Sold out')}
                            </button>
                        </div>
                        {canBuy && (
                            <button type="button" disabled={form.processing} onClick={buyNow} className="sf-btn sf-btn-primary sf-btn-solid min-h-12 w-full text-[15px] disabled:opacity-60">
                                {t('Buy it now')}
                            </button>
                        )}
                        <ErrorBanner>{(form.errors as Record<string, string>).cart}</ErrorBanner>
                        {added && !(form.errors as Record<string, string>).cart && (
                            <p role="status" className="flex items-center gap-2 rounded-sf bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                                <Check className="size-4" />
                                {t('Added to your cart.')}
                                <SfLink link={{ kind: 'url', href: '/cart' }} className="ml-auto font-semibold underline">
                                    {t('View cart')}
                                </SfLink>
                            </p>
                        )}
                    </div>
                );
            case 'delivery':
                return <DeliveryCheck product={product} variant={variant} />;
            case 'offers':
                return <Offers product={product} />;
            case 'promises':
                return <Assurances product={product} />;
            case 'description':
                return props.showDescription !== false && product.description ? (
                    <Accordion title={t('Description')} open>
                        <p className="whitespace-pre-line">{product.description}</p>
                    </Accordion>
                ) : null;
            case 'details':
                return (
                    <Accordion title={t('Product details')}>
                        <dl className="grid grid-cols-[auto_1fr] gap-x-6 gap-y-1.5">
                            {product.vendor && (
                                <>
                                    <dt className="font-medium text-sf-ink">{t('Brand')}</dt>
                                    <dd>{product.vendor}</dd>
                                </>
                            )}
                            {product.category && (
                                <>
                                    <dt className="font-medium text-sf-ink">{t('Category')}</dt>
                                    <dd>{product.category.title}</dd>
                                </>
                            )}
                            {variant?.sku && (
                                <>
                                    <dt className="font-medium text-sf-ink">{t('SKU')}</dt>
                                    <dd>{variant.sku}</dd>
                                </>
                            )}
                        </dl>
                    </Accordion>
                );
            case 'text':
                return p.title || p.text ? (
                    <div>
                        {p.title && <p className="mb-1 text-sm font-semibold">{p.title}</p>}
                        {p.text && <p className="text-[15px] leading-relaxed whitespace-pre-line text-sf-muted">{p.text}</p>}
                    </div>
                ) : null;
            case 'collapsible':
                return p.title && p.text ? (
                    <Accordion title={p.title}>
                        <p className="whitespace-pre-line">{p.text}</p>
                    </Accordion>
                ) : null;
            case 'divider':
                return <hr className="border-current/10" />;
            default:
                return null;
        }
    };

    return (
        <div className={cx('flex flex-col gap-6', sticky && 'md:sticky md:top-24')}>
            {ordered.map((p, i) => (
                <Fragment key={i}>{render(p, i)}</Fragment>
            ))}

            {props.stickyBar !== false && !buttonVisible && canBuy && (
                <div
                    data-sticky-buy
                    className="fixed inset-x-0 bottom-0 z-40 animate-sf-fade border-t border-current/10 bg-sf-surface/95 text-sf-ink shadow-[0_-8px_24px_rgba(0,0,0,0.08)] backdrop-blur md:top-0 md:bottom-auto md:border-t-0 md:border-b md:shadow-[0_8px_24px_rgba(0,0,0,0.06)]"
                >
                    <div className="sf-container flex items-center gap-3 py-2.5 sm:gap-4">
                        {product.images[0] && <img src={product.images[0].url} alt="" className="hidden size-11 shrink-0 rounded-sf object-cover sm:block" />}
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-sm font-semibold">{product.title}</p>
                            <p className="flex items-baseline gap-2 text-sm">
                                <span className="font-bold tabular-nums">{variant && rupees(variant.price)}</span>
                                {variant && variant.compareAt !== null && variant.compareAt > variant.price && <span className="text-xs text-sf-muted line-through tabular-nums">{rupees(variant.compareAt)}</span>}
                            </p>
                        </div>
                        <button type="button" onClick={addToCart} disabled={form.processing} className="sf-btn sf-btn-primary sf-btn-solid !min-h-11">
                            {form.processing ? t('Adding...') : t('Add to cart')}
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}

/** Main photo with hover zoom on desktop, arrows and a counter when there are several photos. */
function Stage({ images, current, onSelect, ratio }: { images: ProductContext['images']; current: number; onSelect: (i: number) => void; ratio: string }) {
    const [origin, setOrigin] = useState('50% 50%');
    const img = images[current];
    const step = (d: number) => onSelect((current + d + images.length) % images.length);
    const arrow = 'absolute top-1/2 z-10 flex size-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-sf-surface/90 text-sf-ink shadow-md backdrop-blur transition hover:bg-sf-surface';

    return (
        <div
            className="group relative overflow-hidden rounded-sf-lg bg-sf-subtle"
            onMouseMove={(e) => {
                const r = e.currentTarget.getBoundingClientRect();
                setOrigin(`${((e.clientX - r.left) / r.width) * 100}% ${((e.clientY - r.top) / r.height) * 100}%`);
            }}
        >
            <div className="transition-transform duration-300 ease-out [@media(hover:hover)]:group-hover:scale-[1.7]" style={{ transformOrigin: origin }}>
                <Img image={img ? { url: img.url, alt: img.alt } : null} ratio={ratio} priority />
            </div>
            {images.length > 1 && (
                <>
                    <button type="button" className={cx(arrow, 'left-3')} aria-label={t('Previous photo')} onClick={() => step(-1)}>
                        <ChevronLeft className="size-5" />
                    </button>
                    <button type="button" className={cx(arrow, 'right-3')} aria-label={t('Next photo')} onClick={() => step(1)}>
                        <ChevronRight className="size-5" />
                    </button>
                    <span className="pointer-events-none absolute right-3 bottom-3 rounded-full bg-black/55 px-2.5 py-1 text-xs font-medium text-white tabular-nums">
                        {current + 1} / {images.length}
                    </span>
                </>
            )}
        </div>
    );
}

function Thumbs({ images, current, onSelect, className }: { images: ProductContext['images']; current: number; onSelect: (i: number) => void; className?: string }) {
    if (images.length < 2) {
        return null;
    }

    return (
        <ul className={cx('sf-scroller flex gap-2.5 overflow-x-auto', className)}>
            {images.map((img, i) => (
                <li key={img.url} className="shrink-0">
                    <button
                        type="button"
                        onClick={() => onSelect(i)}
                        aria-label={`Show photo ${i + 1}`}
                        aria-current={i === current}
                        className={cx('block cursor-pointer overflow-hidden rounded-sf ring-2 ring-offset-2 ring-offset-sf-surface transition', i === current ? 'ring-sf-ink' : 'opacity-70 ring-transparent hover:opacity-100')}
                    >
                        <img src={img.url} alt="" loading="lazy" className="size-16 object-cover sm:size-20" />
                    </button>
                </li>
            ))}
        </ul>
    );
}

function useGallery() {
    const { context } = useStorefront();
    const images = context.product?.images ?? [];
    const [current, setCurrent] = useState(0);

    return { images, current, setCurrent };
}

export function GalleryLeft({ props }: BlockProps<ProductMainProps>) {
    const g = useGallery();

    return (
        <Container className="grid gap-8 md:grid-cols-[1.25fr_1fr] md:gap-14">
            <div className="flex flex-col gap-4 md:flex-row-reverse">
                <div className="md:flex-1">
                    <Stage images={g.images} current={g.current} onSelect={g.setCurrent} ratio="aspect-[4/5]" />
                </div>
                <Thumbs images={g.images} current={g.current} onSelect={g.setCurrent} className="p-1 md:max-h-[36rem] md:flex-col md:overflow-y-auto" />
            </div>
            <Info props={props} sticky />
        </Container>
    );
}

export function GalleryBelow({ props }: BlockProps<ProductMainProps>) {
    const g = useGallery();

    return (
        <Container className="grid gap-8 md:grid-cols-2 md:gap-14">
            <div className="flex flex-col gap-4">
                <Stage images={g.images} current={g.current} onSelect={g.setCurrent} ratio="aspect-square" />
                <Thumbs images={g.images} current={g.current} onSelect={g.setCurrent} className="p-1" />
            </div>
            <Info props={props} sticky />
        </Container>
    );
}

export function GalleryStack({ props }: BlockProps<ProductMainProps>) {
    const { images } = useGallery();

    return (
        <Container className="grid gap-8 md:grid-cols-[1.3fr_1fr] md:gap-14">
            <div className="grid gap-3 sm:grid-cols-2">
                {(images.length ? images : [null]).map((img, i) => (
                    <Img key={img?.url ?? 'placeholder'} image={img ? { url: img.url, alt: img.alt } : null} ratio="aspect-[4/5]" priority={i === 0} className={cx('rounded-sf-lg', i === 0 && images.length % 2 === 1 && 'sm:col-span-2')} />
                ))}
            </div>
            <Info props={props} sticky />
        </Container>
    );
}
