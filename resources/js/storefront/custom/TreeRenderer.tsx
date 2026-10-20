import { BadgeCheck, Check, Clock, Gift, Heart, Leaf, Mail, MapPin, Phone, ShieldCheck, Sparkles, Star, Truck } from 'lucide-react';
import type { ComponentType } from 'react';
import type * as React from 'react';

import { Heading, Img, SfButton } from '../components/ui';
import { cx } from '../components/ui';
import type { SfImageValue, SfLinkValue } from '../types';

/**
 * Draws a declarative block. The block's layout is data (see BlockManifest in PHP): a tree of a few
 * safe pieces. Nothing in it is ever evaluated, so a block from anyone can only arrange what is
 * listed here, in the store's own colours and fonts. Class names are written out in full so the
 * stylesheet builder can see them.
 */

export type Node = { t: string; show?: string; children?: Node[]; [option: string]: unknown };
type Values = Record<string, unknown>;
type Ctx = { values: Values; item?: Values };

const gap: Record<string, string> = { none: 'gap-0', sm: 'gap-2', md: 'gap-4', lg: 'gap-8' };
const align: Record<string, string> = { stretch: 'items-stretch', start: 'items-start', center: 'items-center', end: 'items-end' };
const justify: Record<string, string> = { start: 'justify-start', center: 'justify-center', between: 'justify-between', end: 'justify-end' };
const cols: Record<number, string> = { 1: 'grid-cols-1', 2: 'md:grid-cols-2', 3: 'md:grid-cols-3', 4: 'md:grid-cols-2 lg:grid-cols-4' };
const tone: Record<string, string> = {
    surface: 'bg-sf-surface text-sf-ink',
    subtle: 'bg-sf-subtle text-sf-ink',
    brand: 'bg-sf-brand text-sf-brand-contrast',
    dark: 'bg-sf-dark text-sf-dark-ink',
};
const textSize: Record<string, string> = { sm: 'text-sm', md: 'text-base', lg: 'text-lg sm:text-xl' };
const headingSize: Record<string, string> = { sm: 'text-lg', md: 'text-xl sm:text-2xl', lg: 'text-2xl sm:text-3xl', xl: 'text-3xl sm:text-5xl' };
const ratio: Record<string, string> = { square: 'aspect-square', portrait: 'aspect-[3/4]', landscape: 'aspect-[4/3]', wide: 'aspect-[21/9]' };
const iconSize: Record<string, string> = { sm: 'size-4', md: 'size-6', lg: 'size-8' };

const icons: Record<string, ComponentType<{ className?: string }>> = {
    truck: Truck,
    shield: ShieldCheck,
    heart: Heart,
    star: Star,
    gift: Gift,
    clock: Clock,
    check: Check,
    mail: Mail,
    phone: Phone,
    'map-pin': MapPin,
    sparkles: Sparkles,
    leaf: Leaf,
};

/** Replaces {{field}} and {{item.field}} with the merchant's text. Anything else stays as written. */
function fill(text: unknown, ctx: Ctx): string {
    return String(text ?? '').replace(/\{\{\s*([^}]*?)\s*\}\}/g, (_, ref: string) => {
        const value = ref.startsWith('item.') ? ctx.item?.[ref.slice(5)] : ctx.values[ref];

        return typeof value === 'string' || typeof value === 'number' ? String(value) : '';
    });
}

/** A "{{field}}" or "{{item.field}}" that is the whole value: the field's value itself (an image or a link), not text. */
function wholeRef(value: unknown, ctx: Ctx): unknown {
    const m = typeof value === 'string' ? /^\{\{\s*([a-z][a-z0-9_.]*)\s*\}\}$/.exec(value) : null;

    return m ? (m[1].startsWith('item.') ? ctx.item?.[m[1].slice(5)] : ctx.values[m[1]]) : undefined;
}

/** HTML attribute names React spells differently. */
const reactAttr: Record<string, string> = {
    class: 'className',
    tabindex: 'tabIndex',
    colspan: 'colSpan',
    rowspan: 'rowSpan',
    datetime: 'dateTime',
    'stroke-width': 'strokeWidth',
    'stroke-linecap': 'strokeLinecap',
    'stroke-linejoin': 'strokeLinejoin',
    'fill-rule': 'fillRule',
    'clip-rule': 'clipRule',
};

const VOID = new Set(['img', 'br', 'hr', 'col', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse']);

/** An HTML element from a designer's layout. Tags and attributes were checked when the block was published. */
function ElementView({ node, ctx, children }: { node: Node; ctx: Ctx; children: React.ReactNode }) {
    const Tag = String(node.tag) as React.ElementType;
    const attrs = (node.attrs ?? {}) as Record<string, string>;
    const props: Record<string, unknown> = {};

    if (node.class) {
        props.className = String(node.class);
    }

    for (const [name, raw] of Object.entries(attrs)) {
        if (name === 'src' || name === 'href' || name === 'data-sf-fallback') {
            continue;
        }

        props[reactAttr[name] ?? name] = name === 'open' ? true : fill(raw, ctx);
    }

    if (node.tag === 'a') {
        const bound = wholeRef(attrs.href, ctx) as SfLinkValue | undefined;
        props.href = bound ? (bound.href ?? '#') : (attrs.href ?? '#');
    }

    if (node.tag === 'img') {
        const bound = wholeRef(attrs.src, ctx) as SfImageValue | undefined;
        const src = bound?.url || attrs['data-sf-fallback'] || (typeof attrs.src === 'string' && !attrs.src.startsWith('{{') ? attrs.src : '');

        if (!src) {
            return null;
        }

        props.src = src;
        props.loading = props.loading ?? 'lazy';
        props.decoding = 'async';

        if (!props.alt && bound?.alt) {
            props.alt = bound.alt;
        }
    }

    if (node.tag === 'button') {
        props.type = 'button';
    }

    return VOID.has(String(node.tag)) ? <Tag {...props} /> : <Tag {...props}>{children}</Tag>;
}

const pick = (ctx: Ctx, key: unknown) => (typeof key === 'string' ? (ctx.item?.[key] ?? ctx.values[key]) : undefined);

/** A piece with a "show" option only appears when that field has something in it. */
const visible = (node: Node, ctx: Ctx) => {
    if (!node.show) {
        return true;
    }

    const v = pick(ctx, node.show);

    return Array.isArray(v) ? v.length > 0 : typeof v === 'string' ? v.trim() !== '' : !!v;
};

export function NodeView({ node, ctx }: { node: Node; ctx: Ctx }) {
    if (!visible(node, ctx)) {
        return null;
    }

    const kids = (inner: Ctx = ctx) => (node.children ?? []).map((child, i) => <NodeView key={i} node={child} ctx={inner} />);
    const str = (key: string, map: Record<string, string>, fallback: string) => map[String(node[key])] ?? map[fallback];

    switch (node.t) {
        case 'stack':
            return <div className={cx('flex min-w-0 flex-col', str('gap', gap, 'md'), str('align', align, 'stretch'))}>{kids()}</div>;
        case 'row':
            return (
                <div className={cx('flex min-w-0', node.wrap === false ? 'flex-nowrap' : 'flex-wrap', str('gap', gap, 'md'), str('align', align, 'center'), str('justify', justify, 'start'))}>{kids()}</div>
            );
        case 'grid':
            return <div className={cx('grid grid-cols-1', cols[Number(node.cols)] ?? cols[2], str('gap', gap, 'md'), 'items-center')}>{kids()}</div>;
        case 'card':
            return <div className={cx('flex min-w-0 flex-col gap-3 rounded-sf-lg', str('tone', tone, 'surface'), (node.padded !== false ? 'p-6 sm:p-8' : ''))} data-bg={String(node.tone ?? 'surface')}>{kids()}</div>;
        case 'repeat': {
            const items = pick(ctx, node.of);

            return <>{Array.isArray(items) ? items.map((item, i) => (node.children ?? []).map((child, j) => <NodeView key={`${i}-${j}`} node={child} ctx={{ values: ctx.values, item: item as Values }} />)) : null}</>;
        }
        case 'heading': {
            const text = fill(node.text, ctx);

            return text ? (
                <Heading level={node.level === 3 ? 3 : 2} className={cx(str('size', headingSize, 'md'), (node.align === 'center' ? 'text-center' : ''))}>
                    {text}
                </Heading>
            ) : null;
        }
        case 'text': {
            const text = fill(node.text, ctx);

            return text ? <p className={cx('whitespace-pre-line', str('size', textSize, 'md'), (node.muted ? 'text-sf-muted' : ''), (node.align === 'center' ? 'text-center' : ''))}>{text}</p> : null;
        }
        case 'image': {
            const image = pick(ctx, node.src) as SfImageValue | undefined;

            return <Img image={image} ratio={str('ratio', ratio, 'landscape')} alt={fill(node.alt, ctx)} className={node.rounded ? 'rounded-sf-lg' : ''} />;
        }
        case 'button': {
            const label = fill(node.label, ctx);
            const link = pick(ctx, node.link) as SfLinkValue | undefined;

            return label ? (
                <SfButton link={link ?? { kind: 'url', href: '#' }} variant={node.variant === 'secondary' ? 'secondary' : 'primary'}>
                    {label}
                </SfButton>
            ) : null;
        }
        case 'icon': {
            const raw = String(node.name ?? '');
            const name = raw.startsWith('@') ? String(pick(ctx, raw.slice(1)) ?? '') : raw;
            const Icon = icons[name] ?? BadgeCheck;

            return <Icon className={cx('shrink-0 text-sf-brand-text', str('size', iconSize, 'md'))} aria-hidden="true" />;
        }
        case 'badge': {
            const text = fill(node.text, ctx);

            return text ? <span className={cx('sf-chip', str('tone', tone, 'brand'))}>{text}</span> : null;
        }
        case 'divider':
            return <hr className="border-current/15" />;
        case 'el':
            return (
                <ElementView node={node} ctx={ctx}>
                    {kids()}
                </ElementView>
            );
        case 'txt':
            return <>{fill(node.text, ctx)}</>;
        default:
            // A piece this version does not know is skipped, never guessed at.
            return null;
    }
}
