import { createUsePuck } from '@puckeditor/core';
import { ArrowLeft, Check, Cloud, History, Loader2, MousePointerClick, Palette, Pencil, Redo2, TriangleAlert, Undo2 } from 'lucide-react';

import { Select } from '@/components/admin/select';
import { Btn, cx, Tip } from './ui';

const usePuck = createUsePuck();

export type SaveStatus = 'saved' | 'saving' | 'unsaved' | 'error' | 'conflict';

type Option = { value: string; label: string };

type Props = {
    title: string;
    backUrl: string;
    status: SaveStatus;
    published: boolean;
    hasUnpublished: boolean;
    publishing: boolean;
    /** Page switcher: every page, grouped, and the one being edited. */
    pages: { id: number; title: string; group: string }[];
    pageId: number;
    onPage: (id: number) => void;
    /** "Preview with" picker, only for the product and category pages. */
    previewLabel?: string;
    previewOptions?: Option[];
    previewValue?: string;
    onPreview?: (value: string) => void;
    onPublish: () => void;
    onTheme: () => void;
    onVersions: () => void;
    onRetry: () => void;
};

const statusText: Record<SaveStatus, string> = {
    saved: 'All changes saved',
    saving: 'Saving...',
    unsaved: 'Unsaved changes',
    error: 'Could not save. Retry',
    conflict: 'Changed elsewhere. Reload',
};

export function EditorHeader(p: Props) {
    const history = usePuck((s) => s.history);
    const dispatch = usePuck((s) => s.dispatch);
    const interactive = usePuck((s) => s.appState.ui.previewMode === 'interactive');

    return (
        <header className="flex h-14 items-center gap-2 border-b border-ed-line bg-ed-card px-3 font-[var(--puck-font-family)] text-ed-ink">
            <Tip label="Back to Design">
                <a
                    href={p.backUrl}
                    className="inline-flex size-9 shrink-0 items-center justify-center rounded-md text-ed-ink transition-colors hover:bg-ed-subtle"
                    aria-label="Back to online store"
                    onClick={(e) => {
                        if (p.status !== 'saved' && !window.confirm('You have changes that are not saved yet. Leave anyway?')) {
                            e.preventDefault();
                        }
                    }}
                >
                    <ArrowLeft className="size-5" />
                </a>
            </Tip>

            <div className="flex min-w-0 flex-1 items-center gap-3">
                <div className="flex min-w-0 items-center gap-3">
                    <label className="sr-only" htmlFor="page-switcher">
                        Page you are editing
                    </label>
                    <Select
                        id="page-switcher"
                        tone="editor"
                        searchable={false}
                        className="w-48 sm:w-56"
                        options={p.pages.map((x) => ({ value: x.id, label: x.title, description: x.group }))}
                        value={p.pageId}
                        onChange={(v) => v !== null && p.onPage(Number(v))}
                    />
                    <p className={cx('hidden items-center gap-1 text-xs whitespace-nowrap sm:flex', p.status === 'error' || p.status === 'conflict' ? 'text-ed-danger' : 'text-ed-muted')} role="status" aria-live="polite">
                        {p.status === 'saving' && <Loader2 className="size-3 animate-spin" />}
                        {p.status === 'saved' && <Cloud className="size-3" />}
                        {(p.status === 'error' || p.status === 'conflict') && <TriangleAlert className="size-3" />}
                        {p.status === 'conflict' ? (
                            <button type="button" onClick={() => window.location.reload()} className="underline">
                                {statusText.conflict}
                            </button>
                        ) : p.status === 'error' ? (
                            <button type="button" onClick={p.onRetry} className="underline">
                                {statusText.error}
                            </button>
                        ) : (
                            statusText[p.status]
                        )}
                    </p>
                </div>

                {p.previewOptions && p.previewOptions.length > 0 && (
                    <label className="hidden items-center gap-2 text-xs text-ed-muted md:flex">
                        {p.previewLabel}
                        <Select
                            tone="editor"
                            className="w-52"
                            aria-label={p.previewLabel}
                            placeholder="Choose..."
                            options={p.previewOptions.map((o) => ({ value: o.value, label: o.label }))}
                            value={p.previewValue ?? null}
                            onChange={(v) => v !== null && p.onPreview?.(String(v))}
                        />
                    </label>
                )}
            </div>

            <div className="flex items-center gap-1">
                <Tip label="Undo" shortcut="Ctrl Z">
                    <Btn aria-label="Undo" disabled={!history.hasPast} onClick={() => history.back()} className="!px-2">
                        <Undo2 className="size-4" />
                    </Btn>
                </Tip>
                <Tip label="Redo" shortcut="Ctrl Shift Z">
                    <Btn aria-label="Redo" disabled={!history.hasFuture} onClick={() => history.forward()} className="!px-2">
                        <Redo2 className="size-4" />
                    </Btn>
                </Tip>
                <span className="mx-1 hidden h-6 w-px bg-ed-subtle sm:block" />
                <Tip label={interactive ? 'Back to editing' : 'Try the page like a visitor: open menus, flip slides, add to cart'}>
                    <Btn
                        onClick={() => dispatch({ type: 'setUi', ui: { previewMode: interactive ? 'edit' : 'interactive' } })}
                        aria-pressed={interactive}
                        className={interactive ? '!bg-ed-ink !text-ed-ink-foreground hover:!bg-ed-ink/90' : ''}
                    >
                        {interactive ? <Pencil className="size-4" /> : <MousePointerClick className="size-4" />}
                        <span className="hidden lg:inline">{interactive ? 'Edit' : 'Try it'}</span>
                    </Btn>
                </Tip>
                <Tip label="Colours, corners, buttons and fonts for the whole store">
                    <Btn onClick={p.onTheme} aria-label="Theme">
                        <Palette className="size-4" />
                        <span className="hidden sm:inline">Theme</span>
                    </Btn>
                </Tip>
                <Tip label="See and restore earlier versions">
                    <Btn onClick={p.onVersions} aria-label="Version history">
                        <History className="size-4" />
                        <span className="hidden md:inline">History</span>
                    </Btn>
                </Tip>
                <Btn variant="primary" onClick={p.onPublish} disabled={p.publishing || p.status === 'conflict' || (p.published && !p.hasUnpublished && p.status === 'saved')}>
                    {p.publishing ? <Loader2 className="size-4 animate-spin" /> : <Check className="size-4" />}
                    {p.published && !p.hasUnpublished && p.status === 'saved' ? 'Published' : 'Publish'}
                </Btn>
            </div>
        </header>
    );
}
