import type { ComponentData, Data } from '@puckeditor/core';

import { getBlock } from '../storefront/registry';
import type { Section } from '../storefront/types';
import type { Regions } from './types';

/**
 * The only place that knows how our canonical page JSON maps to Puck's data.
 * If Puck is ever replaced, this file and the rest of ./editor go; stored pages
 * and the storefront renderer do not change.
 *
 * Editor-only values live in props with a leading underscore (_variant,
 * _background ...) and in "__" scratch keys that are never saved.
 */

const REGION_TYPES = ['announcement_bar', 'header', 'footer'];

export function sectionToItem(section: Section): ComponentData {
    const style = section.style ?? {};

    return {
        type: section.type,
        props: {
            // Blocks fill in defaults for anything an older page never set, so the panel shows real values.
            ...structuredClone((getBlock(section.type)?.defaultProps ?? {}) as Record<string, unknown>),
            ...section.props,
            id: section.id,
            _variant: section.variant,
            _background: style.background ?? 'surface',
            _align: style.align ?? 'left',
            _spacing: style.spacing ?? 'normal',
            _hideMobile: section.visibility?.mobile === false,
            _hideDesktop: section.visibility?.desktop === false,
        },
    };
}

/**
 * Puck names a dragged-in block "type-<uuid>", which is longer than the 40 characters a section id
 * may have, so saving was refused. Shorten it the same way every time, so a block keeps one id
 * across saves.
 */
export function safeId(id: unknown): string {
    const raw = String(id ?? '');

    if (/^[A-Za-z0-9_-]{1,40}$/.test(raw)) {
        return raw;
    }

    let hash = 5381;

    for (const ch of raw) {
        hash = ((hash << 5) + hash + ch.charCodeAt(0)) >>> 0;
    }

    const prefix = raw.replace(/[^A-Za-z0-9_-]/g, '').slice(0, 20) || 'section';
    const tail = raw.replace(/[^A-Za-z0-9]/g, '').slice(-10);

    return `${prefix}-${hash.toString(36)}${tail}`.slice(0, 40);
}

export function itemToSection(item: { type: string; props: Record<string, unknown> }): Section {
    const { id, _variant, _background, _align, _spacing, _hideMobile, _hideDesktop, ...rest } = item.props as Record<string, any>;

    return {
        id: safeId(id),
        type: item.type,
        variant: String(_variant),
        props: stripScratch(rest) as Record<string, unknown>,
        style: { background: _background, align: _align, spacing: _spacing },
        visibility: { mobile: !_hideMobile, desktop: !_hideDesktop },
    };
}

export function toPuckData(sections: Section[], regions: Regions): Data {
    return {
        root: { props: {} },
        content: [
            ...(regions.announcement_bar ? [sectionToItem(regions.announcement_bar)] : []),
            sectionToItem(regions.header),
            ...sections.map(sectionToItem),
            sectionToItem(regions.footer),
        ],
    };
}

export function fromPuckData(data: Data): { sections: Section[]; regions: Regions } {
    const items = data.content as unknown as { type: string; props: Record<string, unknown> }[];
    const announcement = items.find((i) => i.type === 'announcement_bar');
    const header = items.find((i) => i.type === 'header');
    const footer = items.find((i) => i.type === 'footer');

    return {
        sections: items.filter((i) => !REGION_TYPES.includes(i.type)).map(itemToSection),
        regions: {
            ...(announcement ? { announcement_bar: itemToSection(announcement) } : {}),
            header: itemToSection(header as NonNullable<typeof header>),
            footer: itemToSection(footer as NonNullable<typeof footer>),
        },
    };
}

/**
 * Remove scratch values ("__x") and empty values the editor keeps next to real
 * props. Puck turns an empty text box into null; storing nothing keeps pages
 * identical to how they were, so opening a page never counts as a change.
 */
function stripScratch(value: Record<string, any>): Record<string, any> {
    return Object.fromEntries(
        Object.entries(value)
            .filter(([key, v]) => !key.startsWith('__') && v !== null && v !== undefined && v !== '')
            .map(([key, v]) => [key, v && typeof v === 'object' && !Array.isArray(v) ? stripScratch(v) : Array.isArray(v) ? v.map((x) => (x && typeof x === 'object' ? stripScratch(x) : x)) : v]),
    );
}

let placeholderUrls: Record<string, string> = {};

/** Pictures the storefront shows for `{placeholder: 'hero'}` images (the theme's photos in public/demo-photos). */
export function setPlaceholders(urls: Record<string, string>) {
    placeholderUrls = urls;
}

/** In the editor links have no server-resolved address; give them a harmless one so blocks render. */
export function resolveForEditor<T>(value: T): T {
    if (Array.isArray(value)) {
        return value.map(resolveForEditor) as T;
    }

    if (value && typeof value === 'object') {
        const obj = value as Record<string, unknown>;
        const out: Record<string, unknown> = {};

        for (const [k, v] of Object.entries(obj)) {
            out[k] = resolveForEditor(v);
        }

        if (typeof obj.kind === 'string' && out.href === undefined) {
            out.href = '#';
        }

        if (typeof obj.placeholder === 'string' && out.url === undefined && placeholderUrls[obj.placeholder]) {
            out.url = placeholderUrls[obj.placeholder];
        }

        return out as T;
    }

    return value;
}
