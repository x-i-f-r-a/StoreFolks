import type { Field as PuckField } from '@puckeditor/core';
import { ImageIcon, Loader2, Plus, Trash2, Upload, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import { media } from '@/routes/online-store';
import { store as storeMedia } from '@/routes/online-store/media';
import type { Field } from '../storefront/types';
import { api } from './api';
import { useEditorContext } from './context';
import { Btn, cx, inputClass, Overlay } from './ui';
import { LinkPicker } from '@/components/admin/link-picker';
import { Select } from '@/components/admin/select';

type MediaItem = { id: number; path: string; name: string; url?: string };

/** Puck shows labels only for its own field types, so custom fields draw theirs. */
function Labelled({ label, children }: { label: string; children: React.ReactNode }) {
    return (
        <div className="grid gap-1.5">
            <p className="text-xs font-semibold tracking-wide text-ed-muted uppercase">{label}</p>
            {children}
        </div>
    );
}

// ---------------------------------------------------------------------------
// Image
// ---------------------------------------------------------------------------

function MediaLibrary({ onPick, onClose }: { onPick: (m: MediaItem) => void; onClose: () => void }) {
    const [items, setItems] = useState<MediaItem[] | null>(null);
    const [pageNo, setPageNo] = useState(1);
    const [lastPage, setLastPage] = useState(1);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const input = useRef<HTMLInputElement>(null);

    useEffect(() => {
        setItems(null);
        api.get<{ data: MediaItem[]; lastPage: number }>(media.url({ query: { page: pageNo } }))
            .then((res) => {
                setItems(res.data);
                setLastPage(res.lastPage);
            })
            .catch(() => setItems([]));
    }, [pageNo]);

    const upload = async (file?: File) => {
        if (!file) {
            return;
        }

        setBusy(true);
        setError('');

        try {
            const created = await api.upload<MediaItem>(storeMedia.url(), file);
            onPick(created);
        } catch (e) {
            setError((e as Error).message);
        } finally {
            setBusy(false);
        }
    };

    return (
        <Overlay title="Choose an image" onClose={onClose} wide>
            <div className="mb-4 flex items-center gap-3">
                <Btn variant="primary" onClick={() => input.current?.click()} disabled={busy}>
                    {busy ? <Loader2 className="size-4 animate-spin" /> : <Upload className="size-4" />} Upload new image
                </Btn>
                <input ref={input} type="file" accept="image/jpeg,image/png,image/webp,image/gif" className="hidden" onChange={(e) => upload(e.target.files?.[0])} />
                <p className="text-xs text-ed-muted">JPG, PNG, WebP or GIF up to 5 MB.</p>
            </div>
            {error && (
                <p role="alert" className="mb-3 text-sm text-ed-danger">
                    {error}
                </p>
            )}
            {items === null ? (
                <p className="text-sm text-ed-muted">Loading...</p>
            ) : items.length === 0 ? (
                <p className="rounded-lg bg-ed-subtle p-8 text-center text-sm text-ed-muted">No images yet. Upload your first one.</p>
            ) : (
                <ul className="grid grid-cols-3 gap-3 sm:grid-cols-4">
                    {items.map((m) => (
                        <li key={m.id}>
                            <button type="button" onClick={() => onPick(m)} className="group block w-full overflow-hidden rounded-lg border border-ed-line hover:border-ed-brand">
                                <img src={m.url} alt={m.name} className="aspect-square w-full object-cover" loading="lazy" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            {lastPage > 1 && (
                <nav aria-label="Pages" className="mt-4 flex items-center justify-center gap-3 text-sm">
                    <Btn variant="outline" onClick={() => setPageNo((n) => Math.max(1, n - 1))} disabled={pageNo <= 1}>
                        Previous
                    </Btn>
                    <span className="text-ed-muted">
                        Page {pageNo} of {lastPage}
                    </span>
                    <Btn variant="outline" onClick={() => setPageNo((n) => Math.min(lastPage, n + 1))} disabled={pageNo >= lastPage}>
                        Next
                    </Btn>
                </nav>
            )}
        </Overlay>
    );
}

type ImageValue = { path?: string; url?: string; alt?: string; placeholder?: string } | undefined;

function ImageInput({ value, onChange }: { value: ImageValue; onChange: (v: ImageValue) => void }) {
    const [open, setOpen] = useState(false);
    const hasImage = !!value?.path;

    return (
        <div className="grid gap-2">
            <div className="flex items-center gap-3">
                <div className="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-ed-line bg-ed-subtle">
                    {value?.url ? <img src={value.url} alt="" className="size-full object-cover" /> : <ImageIcon className="size-6 text-ed-muted" />}
                </div>
                <div className="flex flex-wrap gap-2">
                    <Btn variant="outline" onClick={() => setOpen(true)}>
                        {hasImage ? 'Change' : 'Choose image'}
                    </Btn>
                    {hasImage && (
                        <Btn onClick={() => onChange({ placeholder: value?.placeholder ?? 'hero' })}>
                            <Trash2 className="size-4" /> Remove
                        </Btn>
                    )}
                </div>
            </div>
            {hasImage && <input className={inputClass} aria-label="Describe the image" placeholder="Describe the image (for screen readers)" value={value?.alt ?? ''} onChange={(e) => onChange({ ...value, alt: e.target.value })} />}
            {open && (
                <MediaLibrary
                    onClose={() => setOpen(false)}
                    onPick={(m) => {
                        onChange({ path: m.path, url: m.url, alt: value?.alt ?? '' });
                        setOpen(false);
                    }}
                />
            )}
        </div>
    );
}

// ---------------------------------------------------------------------------
// Link
// ---------------------------------------------------------------------------

type LinkValue = { kind?: string; id?: number; slug?: string; value?: string } | undefined;

/** Phone, WhatsApp and email links are typed in; everything on the store is chosen with the same picker the menus use. */
const contactKinds = ['phone', 'whatsapp', 'email'];

const contactPlaceholder: Record<string, string> = { phone: '98765 43210', whatsapp: '98765 43210', email: 'hello@example.com' };

function LinkInput({ value, onChange }: { value: LinkValue; onChange: (v: LinkValue) => void }) {
    const { options } = useEditorContext();
    const kind = value?.kind ?? 'home';
    const contact = contactKinds.includes(kind);

    // What the picker button shows for the saved link.
    const target =
        kind === 'home'
            ? 'Home page'
            : kind === 'category'
              ? `Category: ${options.categories.find((c) => c.id === value?.id)?.title ?? 'Unknown'}`
              : kind === 'product'
                ? `Product: ${options.products.find((p) => p.id === value?.id)?.title ?? 'Unknown'}`
                : kind === 'page'
                  ? `Page: ${options.pages.find((p) => p.slug === value?.slug)?.title ?? 'Unknown'}`
                  : kind === 'route'
                    ? `Store page: ${options.system.find((s) => s.key === value?.value)?.title ?? 'Unknown'}`
                    : kind === 'url'
                      ? `Web address: ${value?.value ?? ''}`
                      : undefined;

    return (
        <div className="grid gap-2">
            <Select
                tone="editor"
                aria-label="Link goes to"
                options={[
                    ['link', 'A page, product or web address'],
                    ['phone', 'Phone call'],
                    ['whatsapp', 'WhatsApp chat'],
                    ['email', 'Email'],
                ].map(([k, label]) => ({ value: k, label }))}
                value={contact ? kind : 'link'}
                onChange={(v) => v && onChange(v === 'link' ? { kind: 'home' } : { kind: String(v) })}
            />

            {contact ? (
                <input className={inputClass} aria-label="Address" placeholder={contactPlaceholder[kind]} value={value?.value ?? ''} onChange={(e) => onChange({ kind, value: e.target.value })} />
            ) : (
                <LinkPicker label="Where this link goes" value={{ kind, id: value?.id, slug: value?.slug, value: value?.value }} target={target} system={options.system} onPick={(p) => onChange(p.link)} />
            )}
        </div>
    );
}

// ---------------------------------------------------------------------------
// Category and product pickers
// ---------------------------------------------------------------------------

function CategoryInput({ value, onChange }: { value: number | undefined; onChange: (v: number | undefined) => void }) {
    const { options } = useEditorContext();

    return (
        <Select
            tone="editor"
            aria-label="Category"
            placeholder="Choose a category"
            clearable
            options={options.categories.map((c) => ({ value: c.id, label: c.title }))}
            value={value ?? null}
            onChange={(v) => onChange(v !== null ? Number(v) : undefined)}
        />
    );
}

function ProductsInput({ value, onChange }: { value: number[] | undefined; onChange: (v: number[]) => void }) {
    const { options } = useEditorContext();
    const ids = value ?? [];
    const remaining = options.products.filter((p) => !ids.includes(p.id));

    return (
        <div className="grid gap-2">
            {ids.length > 0 && (
                <ul className="grid gap-1">
                    {ids.map((id) => (
                        <li key={id} className="flex items-center justify-between rounded-md border border-ed-line px-2.5 py-1.5 text-sm">
                            <span className="truncate">{options.products.find((p) => p.id === id)?.title ?? `Product ${id}`}</span>
                            <button type="button" aria-label="Remove" onClick={() => onChange(ids.filter((x) => x !== id))}>
                                <X className="size-4" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            <Select
                tone="editor"
                aria-label="Add a product"
                placeholder="Search to add a product"
                noOptionsText="No more products to add"
                options={remaining.map((p) => ({ value: p.id, label: p.title }))}
                value={null}
                onChange={(v) => v !== null && onChange([...ids, Number(v)])}
                searchable
            />
        </div>
    );
}

// ---------------------------------------------------------------------------
// Layout and look pickers (shared by every block)
// ---------------------------------------------------------------------------

/** A row of labelled choices shown as buttons. */
function Choice<T extends string>({ value, options, onChange, label }: { value: T; options: { value: T; label: string; swatch?: string }[]; onChange: (v: T) => void; label: string }) {
    return (
        <div role="radiogroup" aria-label={label} className="grid grid-cols-2 gap-2">
            {options.map((o) => (
                <button
                    key={o.value}
                    type="button"
                    role="radio"
                    aria-checked={value === o.value}
                    onClick={() => onChange(o.value)}
                    className={cx(
                        'flex min-h-10 items-center justify-center gap-2 rounded-md border px-2 py-1.5 text-center text-sm font-medium',
                        value === o.value ? 'border-ed-brand bg-ed-brand/10 text-ed-ink' : 'border-ed-line bg-ed-card text-ed-ink hover:border-ed-line-strong',
                    )}
                >
                    {o.swatch && <span className="size-3.5 rounded-full border border-black/20" style={{ background: o.swatch }} />}
                    {o.label}
                </button>
            ))}
        </div>
    );
}

export const variantField = (variants: Record<string, { label: string }>): PuckField => ({
    type: 'custom',
    label: 'Layout',
    render: ({ value, onChange }) => (
        <Labelled label="Layout">
            <Choice label="Layout" value={value as string} onChange={onChange} options={Object.entries(variants).map(([k, v]) => ({ value: k, label: v.label }))} />
        </Labelled>
    ),
});

export const backgroundField: PuckField = {
    type: 'custom',
    label: 'Background',
    render: ({ value, onChange }) => {
        const tokens = useEditorContext().tokens;

        return (
            <Labelled label="Background">
                <Choice
                    label="Background"
                    value={value as string}
                    onChange={onChange}
                    options={[
                        { value: 'surface', label: 'Light', swatch: tokens.surface },
                        { value: 'subtle', label: 'Soft', swatch: tokens.subtle },
                        { value: 'brand', label: 'Brand', swatch: tokens.brand },
                        { value: 'dark', label: 'Dark', swatch: tokens.dark },
                    ]}
                />
            </Labelled>
        );
    },
};

export const alignField: PuckField = {
    type: 'custom',
    label: 'Text alignment',
    render: ({ value, onChange }) => (
        <Labelled label="Text alignment">
            <Choice
                label="Text alignment"
                value={value as string}
                onChange={onChange}
                options={[
                    { value: 'left', label: 'Left' },
                    { value: 'center', label: 'Centre' },
                ]}
            />
        </Labelled>
    ),
};

export const spacingField: PuckField = {
    type: 'custom',
    label: 'Space around',
    render: ({ value, onChange }) => (
        <Labelled label="Space around">
            <Choice
                label="Space around"
                value={value as string}
                onChange={onChange}
                options={[
                    { value: 'compact', label: 'Small' },
                    { value: 'normal', label: 'Medium' },
                    { value: 'roomy', label: 'Large' },
                ]}
            />
        </Labelled>
    ),
};

const yesNo = (label: string): PuckField => ({
    type: 'radio',
    label,
    options: [
        { label: 'Yes', value: true },
        { label: 'No', value: false },
    ],
});

export const hideFields: Record<string, PuckField> = {
    _hideMobile: yesNo('Hide on phones'),
    _hideDesktop: yesNo('Hide on computers'),
};

// ---------------------------------------------------------------------------
// Block field description (plain data) -> Puck fields
// ---------------------------------------------------------------------------

const summary = (item: Record<string, unknown>, i?: number) => {
    const text = ['title', 'label', 'question', 'name', 'quote'].map((k) => item[k]).find((v) => typeof v === 'string' && v.trim()) as string | undefined;

    // A list of typed parts (the product page) names each row by its type until it has a title of its own.
    const part = typeof item.part === 'string' ? item.part.replace(/_/g, ' ') : '';

    return text ? text.slice(0, 40) : part ? part.charAt(0).toUpperCase() + part.slice(1) : `Item ${(i ?? 0) + 1}`;
};

export function mapFields(fields: Record<string, Field>): Record<string, PuckField> {
    return Object.fromEntries(Object.entries(fields).map(([key, f]) => [key, mapField(f)]));
}

export function mapField(f: Field): PuckField {
    switch (f.type) {
        case 'text':
            return { type: 'text', label: f.label, placeholder: f.placeholder };
        case 'textarea':
            return { type: 'textarea', label: f.label };
        case 'number':
            return { type: 'number', label: f.label, min: f.min, max: f.max };
        case 'toggle':
            return yesNo(f.label);
        case 'select':
            return { type: 'select', label: f.label, options: f.options.map((o) => ({ label: o.label, value: o.value })) };
        case 'image':
            return {
                type: 'custom',
                label: f.label,
                render: ({ value, onChange }) => (
                    <Labelled label={f.label}>
                        <ImageInput value={value as ImageValue} onChange={onChange} />
                    </Labelled>
                ),
            };
        case 'link':
            return {
                type: 'custom',
                label: f.label,
                render: ({ value, onChange }) => (
                    <Labelled label={f.label}>
                        <LinkInput value={value as LinkValue} onChange={onChange} />
                    </Labelled>
                ),
            };
        case 'category':
            return {
                type: 'custom',
                label: f.label,
                render: ({ value, onChange }) => (
                    <Labelled label={f.label}>
                        <CategoryInput value={value as number | undefined} onChange={onChange} />
                    </Labelled>
                ),
            };
        case 'products':
            return {
                type: 'custom',
                label: f.label,
                render: ({ value, onChange }) => (
                    <Labelled label={f.label}>
                        <ProductsInput value={value as number[] | undefined} onChange={onChange} />
                    </Labelled>
                ),
            };
        case 'group':
            return { type: 'object', label: f.label, objectFields: mapFields(f.fields) as never };
        case 'list':
            return {
                type: 'array',
                label: f.label,
                max: f.max,
                arrayFields: mapFields(f.fields) as never,
                defaultItemProps: f.defaultItem as never,
                getItemSummary: summary as never,
            };
    }
}

export { Plus };
