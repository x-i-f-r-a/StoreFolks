import { History, Loader2, RotateCcw } from 'lucide-react';
import { useEffect, useState } from 'react';

import { restore, versions } from '@/routes/online-store';
import type { Tokens } from '../storefront/types';
import { api } from './api';
import { Btn, cx, inputClass, Overlay } from './ui';

// ---------------------------------------------------------------------------
// Theme: the store's design tokens. Sections only ever pick from these.
// ---------------------------------------------------------------------------

const colorFields: [keyof Tokens, string, string][] = [
    ['brand', 'Brand colour', 'Buttons, links and highlights'],
    ['brandContrast', 'Text on brand colour', 'Used on buttons'],
    ['surface', 'Page background', ''],
    ['subtle', 'Soft background', 'For alternate sections'],
    ['ink', 'Main text', ''],
    ['muted', 'Secondary text', ''],
    ['dark', 'Dark background', ''],
    ['darkInk', 'Text on dark', ''],
];

function Choice<T extends string>({ label, value, options, onChange }: { label: string; value: T; options: [T, string][]; onChange: (v: T) => void }) {
    return (
        <div>
            <p className="mb-1.5 text-sm font-semibold">{label}</p>
            <div className="grid grid-cols-2 gap-2" role="radiogroup" aria-label={label}>
                {options.map(([v, text]) => (
                    <button
                        key={v}
                        type="button"
                        role="radio"
                        aria-checked={value === v}
                        onClick={() => onChange(v)}
                        className={cx('min-h-10 rounded-md border px-2 text-sm font-medium', value === v ? 'border-ed-brand bg-ed-brand/10' : 'border-ed-line hover:border-ed-line-strong')}
                    >
                        {text}
                    </button>
                ))}
            </div>
        </div>
    );
}

/** A colour picker, its name and an editable hex code. The code can be typed freely; it applies once it is a full valid colour. */
function ColorRow({ label, hint, value, onChange }: { label: string; hint: string; value: string; onChange: (v: string) => void }) {
    const [text, setText] = useState(value);

    useEffect(() => setText(value), [value]);

    return (
        <div className="grid grid-cols-[2.5rem_minmax(0,1fr)_6.5rem] items-center gap-3">
            <input type="color" aria-label={label} value={value} onChange={(e) => onChange(e.target.value)} className="size-10 cursor-pointer rounded-md border border-ed-line bg-ed-card p-0.5" />
            <div className="min-w-0">
                <p className="text-sm leading-tight font-semibold">{label}</p>
                {hint && <p className="mt-0.5 text-xs leading-snug text-ed-muted">{hint}</p>}
            </div>
            <input
                aria-label={`${label} code`}
                className={cx(inputClass, 'font-mono text-xs uppercase')}
                value={text}
                maxLength={7}
                spellCheck={false}
                onChange={(e) => {
                    const v = e.target.value.startsWith('#') ? e.target.value : `#${e.target.value}`;
                    setText(v);

                    if (/^#[0-9a-fA-F]{6}$/.test(v)) {
                        onChange(v.toLowerCase());
                    }
                }}
                onBlur={() => setText(value)}
            />
        </div>
    );
}

export function ThemePanel({ tokens, onChange, onClose }: { tokens: Tokens; onChange: (t: Tokens) => void; onClose: () => void }) {
    const set = <K extends keyof Tokens>(key: K, value: Tokens[K]) => onChange({ ...tokens, [key]: value });

    return (
        <Overlay title="Theme" onClose={onClose} side>
            <p className="mb-4 text-sm text-ed-muted">These choices apply to every page. Sections pick from them, so your store always looks consistent.</p>
            <div className="grid gap-5">
                <div className="grid gap-3">
                    {colorFields.map(([key, label, hint]) => (
                        <ColorRow key={key} label={label} hint={hint} value={tokens[key] as string} onChange={(v) => set(key, v as never)} />
                    ))}
                </div>
                <Choice
                    label="Corners"
                    value={tokens.radius}
                    onChange={(v) => set('radius', v)}
                    options={[
                        ['none', 'Square'],
                        ['sm', 'Slight'],
                        ['md', 'Rounded'],
                        ['lg', 'Very round'],
                    ]}
                />
                <Choice
                    label="Buttons"
                    value={tokens.button}
                    onChange={(v) => set('button', v)}
                    options={[
                        ['solid', 'Filled'],
                        ['outline', 'Outlined'],
                        ['pill', 'Pill'],
                        ['underline', 'Underlined link'],
                    ]}
                />
                <Choice
                    label="Heading font"
                    value={tokens.headingFont}
                    onChange={(v) => set('headingFont', v)}
                    options={[
                        ['sans', 'Clean'],
                        ['serif', 'Classic'],
                    ]}
                />
                <Choice
                    label="Body font"
                    value={tokens.bodyFont}
                    onChange={(v) => set('bodyFont', v)}
                    options={[
                        ['sans', 'Clean'],
                        ['serif', 'Classic'],
                    ]}
                />

                <div className="grid gap-4 border-t border-ed-line pt-5">
                    <div>
                        <p className="text-sm font-semibold">Product cards</p>
                        <p className="text-xs text-ed-muted">How a product looks wherever it is listed: home page, categories, search and related products.</p>
                    </div>
                    <Choice
                        label="Card style"
                        value={tokens.card}
                        onChange={(v) => set('card', v)}
                        options={[
                            ['plain', 'Plain'],
                            ['bordered', 'Outlined'],
                            ['elevated', 'Raised'],
                            ['overlay', 'Text on photo'],
                        ]}
                    />
                    <Choice
                        label="Photo shape"
                        value={tokens.ratio}
                        onChange={(v) => set('ratio', v)}
                        options={[
                            ['portrait', 'Portrait'],
                            ['square', 'Square'],
                            ['landscape', 'Landscape'],
                            ['tall', 'Tall'],
                        ]}
                    />
                    <Choice
                        label="Text"
                        value={tokens.cardAlign ?? 'left'}
                        onChange={(v) => set('cardAlign', v)}
                        options={[
                            ['left', 'Left'],
                            ['center', 'Centred'],
                        ]}
                    />
                    <Choice
                        label="Category label above the name"
                        value={tokens.cardLabel ?? 'show'}
                        onChange={(v) => set('cardLabel', v)}
                        options={[
                            ['show', 'Show'],
                            ['hide', 'Hide'],
                        ]}
                    />
                    <Choice
                        label="Sale and New badges"
                        value={tokens.cardBadges ?? 'show'}
                        onChange={(v) => set('cardBadges', v)}
                        options={[
                            ['show', 'Show'],
                            ['hide', 'Hide'],
                        ]}
                    />
                    <Choice
                        label="Quick add button"
                        value={tokens.quickAdd ?? 'show'}
                        onChange={(v) => set('quickAdd', v)}
                        options={[
                            ['show', 'Show'],
                            ['hide', 'Hide'],
                        ]}
                    />
                    <Choice
                        label="On hover"
                        value={tokens.cardHover ?? 'swap'}
                        onChange={(v) => set('cardHover', v)}
                        options={[
                            ['swap', 'Show 2nd photo'],
                            ['zoom', 'Zoom in'],
                            ['none', 'Nothing'],
                        ]}
                    />
                </div>
            </div>
        </Overlay>
    );
}

// ---------------------------------------------------------------------------
// Version history
// ---------------------------------------------------------------------------

type Version = { id: number; label: string | null; createdAt: string; live: boolean };

export function VersionsPanel({ pageId, onClose, onRestored }: { pageId: number; onClose: () => void; onRestored: () => void }) {
    const [items, setItems] = useState<Version[] | null>(null);
    const [busy, setBusy] = useState<number | null>(null);
    const [error, setError] = useState('');

    useEffect(() => {
        api.get<Version[]>(versions.url(pageId))
            .then(setItems)
            .catch(() => setItems([]));
    }, [pageId]);

    const restoreVersion = async (id: number) => {
        if (!window.confirm('Restore this version into your draft? Your current draft will be replaced. Nothing goes live until you publish.')) {
            return;
        }

        setBusy(id);
        setError('');

        try {
            await api.post(restore.url({ page: pageId, version: id }));
            onRestored();
        } catch (e) {
            setError((e as Error).message);
            setBusy(null);
        }
    };

    return (
        <Overlay title="Version history" onClose={onClose} side>
            <p className="mb-4 text-sm text-ed-muted">Every time you publish, a version is saved. Restore any of the last 30.</p>
            {error && (
                <p role="alert" className="mb-3 text-sm text-ed-danger">
                    {error}
                </p>
            )}
            {items === null ? (
                <p className="text-sm text-ed-muted">Loading...</p>
            ) : items.length === 0 ? (
                <p className="rounded-lg bg-ed-subtle p-6 text-center text-sm text-ed-muted">No versions yet. Publish to create the first one.</p>
            ) : (
                <ul className="divide-y rounded-lg border border-ed-line">
                    {items.map((v) => (
                        <li key={v.id} className="flex items-center gap-3 p-3 text-sm">
                            <History className="size-4 shrink-0 text-ed-muted" />
                            <div className="min-w-0 flex-1">
                                <p className="font-medium">
                                    {new Date(v.createdAt).toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' })}
                                    {v.live && <span className="ml-2 rounded-full bg-ed-success-soft px-2 py-0.5 text-[11px] font-bold text-ed-success">Live</span>}
                                </p>
                                {v.label && <p className="text-xs text-ed-muted">{v.label}</p>}
                            </div>
                            {!v.live && (
                                <Btn variant="outline" onClick={() => restoreVersion(v.id)} disabled={busy !== null}>
                                    {busy === v.id ? <Loader2 className="size-4 animate-spin" /> : <RotateCcw className="size-4" />} Restore
                                </Btn>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </Overlay>
    );
}
