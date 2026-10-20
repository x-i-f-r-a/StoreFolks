import { Head } from '@inertiajs/react';
import { blocksPlugin, outlinePlugin, Puck } from '@puckeditor/core';
import type { Data } from '@puckeditor/core';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';

import { draft as draftRoute, editor as editorRoute, publish as publishRoute } from '@/routes/online-store';
import { fromPuckData, setPlaceholders, toPuckData } from '../adapter';
import { api, ApiError } from '../api';
import { registerCustomBlocks } from '../../storefront/custom/register';
import { BlockSearchContext, blockSearchOverrides } from '../block-search';
import { buildConfig } from '../config';
import { EditorProvider } from '../context';
import { EditorHeader } from '../EditorHeader';
import type { SaveStatus } from '../EditorHeader';
import { ThemePanel, VersionsPanel } from '../panels';
import type { DraftPayload, EditorPageProps } from '../types';

const viewports = [
    { width: 390, height: 'auto' as const, label: 'Phone', icon: 'Smartphone' as const },
    { width: 820, height: 'auto' as const, label: 'Tablet', icon: 'Tablet' as const },
    { width: 1100, height: 'auto' as const, label: 'Computer', icon: 'Monitor' as const },
];

export default function PageEditor(props: EditorPageProps) {
    const { page, document, samples, options, backUrl } = props;
    setPlaceholders(props.placeholders ?? {});

    const [blockQuery, setBlockQuery] = useState('');

    // Installed blocks are added to the registry first, so the editor's config includes them.
    const config = useMemo(() => {
        registerCustomBlocks(props.customBlocks);

        return buildConfig(props.hiddenBlocks);
    }, [props.customBlocks, props.hiddenBlocks]);
    const blockLabels = useMemo(() => Object.fromEntries(Object.entries(config.components).map(([name, c]) => [name, String((c as { label?: string }).label ?? name)])), [config]);
    const initialSelection = useMemo(() => {
        const n = new URLSearchParams(window.location.search).get('select');

        return n !== null && /^\d+$/.test(n) ? { index: Number(n), zone: 'root:default-zone' } : null;
    }, []);
    const initialData = useMemo(() => toPuckData(document.sections, document.regions), [document]);
    // The same page after one round trip through the editor, with defaults filled in. Comparing
    // against this (not the raw server copy) means opening a page is never counted as an edit.
    const initialDoc = useMemo(() => fromPuckData(initialData), [initialData]);

    const [tokens, setTokens] = useState(document.tokens);
    const [status, setStatus] = useState<SaveStatus>('saved');
    const [live, setLive] = useState(page.live);
    const [unpublished, setUnpublished] = useState(props.hasUnpublished);
    const [publishing, setPublishing] = useState(false);
    const [panel, setPanel] = useState<'theme' | 'versions' | null>(null);
    const [toast, setToast] = useState('');

    // Latest values, kept in refs so the debounced save never uses stale state.
    const docRef = useRef({ sections: initialDoc.sections, regions: initialDoc.regions });
    const tokensRef = useRef(document.tokens);
    const lastSaved = useRef('');
    const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
    const saving = useRef<Promise<void> | null>(null);
    // The version of the page this editor started from. A save from an older copy is refused by the server.
    const revision = useRef(props.revision);
    const conflicted = useRef(false);

    const markConflict = useCallback(() => {
        conflicted.current = true;
        setStatus('conflict');

        if (timer.current) {
            clearTimeout(timer.current);
        }
    }, []);

    const payload = useCallback(
        (): DraftPayload => ({
            schema: { schemaVersion: 1, sections: docRef.current.sections },
            regions: docRef.current.regions,
            tokens: tokensRef.current,
        }),
        [],
    );

    // What we are showing at load counts as "saved", so opening a page never triggers a save.
    useEffect(() => {
        lastSaved.current = JSON.stringify(payload());
    }, [payload]);

    const save = useCallback(async () => {
        if (conflicted.current) {
            return;
        }

        const body = payload();
        const serialised = JSON.stringify(body);

        if (serialised === lastSaved.current) {
            setStatus('saved');

            return;
        }

        setStatus('saving');

        const run = (async () => {
            try {
                const res = await api.put<{ dirty: boolean; revision: string }>(draftRoute.url(page.id), { ...body, revision: revision.current });
                revision.current = res.revision;
                lastSaved.current = serialised;
                setUnpublished(res.dirty);
                // Edits made while the request was in flight still need saving.
                setStatus(JSON.stringify(payload()) === serialised ? 'saved' : 'unsaved');
            } catch (e) {
                if (e instanceof ApiError && e.status === 409) {
                    markConflict();
                } else {
                    setStatus('error');
                }
            }
        })();

        saving.current = run;
        await run;
    }, [page.id, payload, markConflict]);

    const schedule = useCallback(() => {
        if (conflicted.current) {
            return;
        }

        setStatus('unsaved');

        if (timer.current) {
            clearTimeout(timer.current);
        }

        timer.current = setTimeout(() => void save(), 1200);
    }, [save]);

    const onChange = useCallback(
        (data: Data) => {
            docRef.current = fromPuckData(data);

            if (JSON.stringify(payload()) !== lastSaved.current) {
                schedule();
            }
        },
        [payload, schedule],
    );

    const onTokens = (next: typeof tokens) => {
        setTokens(next);
        tokensRef.current = next;
        schedule();
    };

    const publish = async () => {
        setPublishing(true);

        try {
            if (timer.current) {
                clearTimeout(timer.current);
            }

            await save();
            await saving.current;

            if (conflicted.current) {
                return;
            }

            const res = await api.post<{ revision: string }>(publishRoute.url(page.id), { revision: revision.current });
            revision.current = res.revision;
            setLive(true);
            setUnpublished(false);
            setStatus('saved');
            setToast('Published. Your changes are live.');
        } catch (e) {
            if (e instanceof ApiError && e.status === 409) {
                markConflict();
            } else {
                setToast(`Could not publish: ${(e as Error).message}`);
            }
        } finally {
            setPublishing(false);
            setTimeout(() => setToast(''), 4000);
        }
    };

    const groupFor = (type: string) => (type === 'home' ? 'Home' : type === 'page' ? 'Your pages' : 'Store pages');
    const pages = props.switcher.map((x) => ({ id: x.id, title: x.title, group: groupFor(x.type) }));

    // Switching page or preview product reloads the editor; edits are saved first so nothing is lost.
    const goTo = async (url: string) => {
        if (timer.current) {
            clearTimeout(timer.current);
        }

        if (status !== 'saved') {
            await save();
        }

        window.location.href = url;
    };

    const preview =
        page.type === 'product'
            ? { key: 'product', options: options.products.map((o) => ({ value: String(o.id), label: o.title })), value: String(props.preview.product ?? samples.product?.id ?? '') }
            : page.type === 'category'
              ? { key: 'category', options: options.categories.map((o) => ({ value: String(o.id), label: o.title })), value: String(props.preview.category ?? '') }
              : null;

    // Warn before closing the tab with unsaved work.
    useEffect(() => {
        const handler = (e: BeforeUnloadEvent) => {
            if (status === 'unsaved' || status === 'saving' || status === 'error') {
                e.preventDefault();
            }
        };
        window.addEventListener('beforeunload', handler);

        return () => window.removeEventListener('beforeunload', handler);
    }, [status]);

    return (
        <>
            <Head title={`Editing ${page.title}`} />
            <BlockSearchContext.Provider value={{ query: blockQuery, setQuery: setBlockQuery, labels: blockLabels }}>
                <EditorProvider value={{ options, samples, tokens, themeStyle: props.themeStyle ?? null }}>
                    <div className="h-svh bg-ed-paper font-[var(--puck-font-family)] text-ed-ink">
                        <Puck
                            config={config}
                            data={initialData}
                            onChange={onChange}
                            viewports={viewports}
                            overrides={blockSearchOverrides}
                            plugins={[blocksPlugin({ label: 'Add section' }), outlinePlugin({ label: 'Sections' })]}
                            iframe={{ enabled: true, waitForStyles: true, syncHostStyles: true }}
                            ui={{
                                viewports: { current: { width: 1100, height: 'auto' }, controlsVisible: true, options: viewports },
                                leftSideBarVisible: true,
                                rightSideBarVisible: true,
                                // ?select=2 opens the page with that section selected.
                                itemSelector: initialSelection,
                            }}
                            renderHeader={() => (
                                <EditorHeader
                                    title={page.title}
                                    backUrl={backUrl}
                                    status={status}
                                    published={live}
                                    hasUnpublished={unpublished}
                                    publishing={publishing}
                                    pages={pages}
                                    pageId={page.id}
                                    onPage={(id) => void goTo(editorRoute.url(id))}
                                    previewLabel="Preview with"
                                    previewOptions={preview?.options}
                                    previewValue={preview?.value}
                                    onPreview={(v) => void goTo(editorRoute.url(page.id, { query: { [preview?.key ?? 'product']: v } }))}
                                    onPublish={publish}
                                    onTheme={() => setPanel('theme')}
                                    onVersions={() => setPanel('versions')}
                                    onRetry={() => void save()}
                                />
                            )}
                        />
                    </div>

                    {panel === 'theme' && <ThemePanel tokens={tokens} onChange={onTokens} onClose={() => setPanel(null)} />}
                    {panel === 'versions' && <VersionsPanel pageId={page.id} onClose={() => setPanel(null)} onRestored={() => window.location.reload()} />}

                    {status === 'conflict' && (
                        <div role="alertdialog" aria-labelledby="conflict-title" className="fixed inset-x-0 bottom-6 z-[110] mx-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl bg-ed-ink p-5 text-ed-ink-foreground shadow-ed-pop">
                            <p id="conflict-title" className="font-semibold">
                                This page was changed somewhere else
                            </p>
                            <p className="mt-1 text-sm opacity-80">Another tab saved it, or a theme was applied. To keep that work safe, this editor has stopped saving. Reload to continue from the latest version.</p>
                            <button type="button" onClick={() => window.location.reload()} className="mt-4 rounded-md bg-ed-brand px-4 py-2 text-sm font-semibold text-white hover:bg-ed-brand-hover">
                                Reload editor
                            </button>
                        </div>
                    )}

                    {toast && (
                        <p role="status" className="fixed bottom-4 left-1/2 z-[110] -translate-x-1/2 rounded-lg bg-ed-ink px-4 py-2.5 text-sm font-medium text-white shadow-lg">
                            {toast}
                        </p>
                    )}
                </EditorProvider>
            </BlockSearchContext.Provider>
        </>
    );
}
