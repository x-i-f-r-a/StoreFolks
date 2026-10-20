import { Head, Link, router, useForm } from '@inertiajs/react';
import { BadgeCheck, Blocks, Check, LayoutPanelTop, Lock, Mail, Plus, Settings2, ShieldCheck } from 'lucide-react';
import { useState } from 'react';

import { confirmDialog } from '@/components/admin/confirm';
import { Field } from '@/components/admin/field';
import { Hint } from '@/components/admin/hint';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { FilterTabs } from '@/components/admin/search-filters';
import { ThemePreview } from '@/components/admin/theme-preview';
import { Switch } from '@/components/admin/switch';
import { Select } from '@/components/admin/select';
import { Modal } from '@/components/admin/modal';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { settings as saveSettings, toggle } from '@/routes/apps';
import { install as installBlock, remove as removeBlock } from '@/routes/store/blocks';

type SettingField = { key: string; label: string; type: 'text' | 'password' | 'toggle' | 'select'; hint?: string; options?: { value: string; label: string }[] };

type AppRow = {
    id: string;
    name: string;
    version: string;
    description: string;
    category: string | null;
    locked: boolean;
    enabled: boolean;
    permissions: string[];
    pages: { title: string; href: string }[];
    settings: SettingField[];
    values: Record<string, string | boolean | null>;
};

function SettingsDialog({ app, onClose }: { app: AppRow; onClose: () => void }) {
    const form = useForm<{ settings: Record<string, string | boolean | null> }>({
        settings: Object.fromEntries(app.settings.map((f) => [f.key, app.values[f.key] ?? (f.type === 'toggle' ? false : '')])),
    });
    const set = (key: string, value: string | boolean | null) => form.setData('settings', { ...form.data.settings, [key]: value });

    return (
        <Modal
            open
            onOpenChange={(o) => !o && onClose()}
            title={<>{app.name} settings</>}
            description={<>Keys and passwords are stored encrypted and never shown again.</>}
            onSubmit={(e) => {
                e.preventDefault();
                form.put(saveSettings.url(app.id), { preserveScroll: true, onSuccess: onClose });
            }}
            submit={{ label: 'Save', processing: form.processing }}
        >
            {app.settings.map((f) =>
                f.type === 'toggle' ? (
                    <Switch key={f.key} id={`s-${f.key}`} label={f.label} description={f.hint} checked={form.data.settings[f.key] === true} onCheckedChange={(v) => set(f.key, v)} />
                ) : f.type === 'select' ? (
                    <Field key={f.key} label={f.label} htmlFor={`s-${f.key}`} hint={f.hint}>
                        <Select id={`s-${f.key}`} portal={false} options={f.options ?? []} value={(form.data.settings[f.key] as string) || null} onChange={(v) => set(f.key, v)} />
                    </Field>
                ) : (
                    <Field key={f.key} label={f.label} htmlFor={`s-${f.key}`} hint={f.type === 'password' && app.values[`${f.key}_saved`] ? 'A value is saved. Leave blank to keep it.' : f.hint}>
                        <Input id={`s-${f.key}`} type={f.type === 'password' ? 'password' : 'text'} autoComplete="off" value={(form.data.settings[f.key] as string) ?? ''} onChange={(e) => set(f.key, e.target.value)} />
                    </Field>
                ),
            )}
        </Modal>
    );
}

function AppCard({ app, open = false }: { app: AppRow; open?: boolean }) {
    const [editing, setEditing] = useState(open);

    return (
        <li className="flex flex-col gap-4 rounded-xl bg-card p-5 shadow-card">
            <div className="flex items-start gap-3">
                <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-ink text-ink-foreground">
                    <Mail className="size-5" aria-hidden="true" />
                </span>
                <div className="min-w-0 flex-1">
                    <h2 className="font-semibold">{app.name}</h2>
                    <p className="text-xs text-muted-foreground">
                        {app.category ?? 'App'} · v{app.version}
                    </p>
                </div>
                {app.locked ? (
                    <Hint label="Essential: this app is always on">
                        <span className="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-1 text-xs font-semibold text-muted-foreground" tabIndex={0}>
                            <Lock className="size-3" aria-hidden="true" /> Always on
                        </span>
                    </Hint>
                ) : (
                    <button
                        type="button"
                        role="switch"
                        aria-checked={app.enabled}
                        aria-label={`${app.name} is ${app.enabled ? 'on' : 'off'}`}
                        onClick={() => router.post(toggle.url(app.id), { enabled: !app.enabled }, { preserveScroll: true })}
                        className={`relative mt-0.5 inline-flex h-6 w-10 shrink-0 cursor-pointer items-center rounded-full transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 ${app.enabled ? 'bg-brand' : 'bg-input'}`}
                    >
                        <span className={`inline-block size-5 rounded-full bg-white shadow transition-transform ${app.enabled ? 'translate-x-[1.125rem]' : 'translate-x-0.5'}`} />
                    </button>
                )}
            </div>

            <p className="text-sm text-muted-foreground">{app.description}</p>

            <details className="text-sm">
                <summary className="flex cursor-pointer items-center gap-1.5 rounded font-medium outline-none focus-visible:ring-2 focus-visible:ring-ring">
                    <ShieldCheck className="size-4 text-success" aria-hidden="true" /> What it can access
                </summary>
                <ul className="mt-2 list-disc space-y-1 pl-9 text-muted-foreground">
                    {app.permissions.map((p) => (
                        <li key={p}>{p}</li>
                    ))}
                </ul>
            </details>

            {((app.enabled && app.pages.length > 0) || app.settings.length > 0) && (
                <div className="flex flex-wrap gap-2">
                    {app.enabled &&
                        app.pages.map((p) => (
                            <Button key={p.href} asChild size="sm">
                                <Link href={p.href}>{app.pages.length > 1 ? p.title : 'Open'}</Link>
                            </Button>
                        ))}
                    {app.settings.length > 0 && (
                        <Button variant="outline" size="sm" onClick={() => setEditing(true)}>
                            <Settings2 /> Settings
                        </Button>
                    )}
                </div>
            )}
            {editing && <SettingsDialog app={app} onClose={() => setEditing(false)} />}
        </li>
    );
}

type ThemeRow = {
    slug: string;
    name: string;
    description: string;
    category: string;
    categoryLabel: string;
    publisher: string;
    version: string;
    recommended: boolean;
    tokens: React.ComponentProps<typeof ThemePreview>['tokens'];
    layout: { header: string; announcement?: string };
    preview: string | null;
};

function ThemeCard({ theme, current }: { theme: ThemeRow; current: boolean }) {
    return (
        <li className="flex flex-col gap-3 rounded-xl bg-card p-4 shadow-card">
            <ThemePreview tokens={theme.tokens} layout={theme.layout} image={theme.preview} />
            <div className="flex items-start justify-between gap-2">
                <div className="min-w-0">
                    <h2 className="font-semibold">{theme.name}</h2>
                    <p className="flex items-center gap-1 text-xs text-muted-foreground">
                        {theme.publisher}
                        {theme.publisher === 'StoreFolks' && <BadgeCheck className="size-3.5 text-info" aria-label="Verified publisher" />}
                        <span aria-hidden="true">·</span> {theme.categoryLabel} · v{theme.version}
                    </p>
                </div>
                {theme.recommended && !current && <span className="shrink-0 rounded-full bg-brand-soft px-2 py-0.5 text-[11px] font-semibold text-brand">Suits your store</span>}
            </div>
            <p className="line-clamp-2 text-sm text-muted-foreground">{theme.description}</p>
            {current ? (
                <p className="mt-auto inline-flex items-center gap-1.5 text-sm font-semibold text-success">
                    <Check className="size-4" aria-hidden="true" /> In use on your store
                </p>
            ) : (
                <Button asChild variant="outline" size="sm" className="mt-auto w-fit">
                    <Link href={`/online-store?theme=${encodeURIComponent(theme.slug)}`}>See what changes</Link>
                </Button>
            )}
        </li>
    );
}

type BlockRow = { id: string; name: string; description: string; category: string; publisher: string; version: string; variants: number; installed: boolean };

function BlockCard({ block }: { block: BlockRow }) {
    const [publisher, slug] = block.id.split('/');

    return (
        <li className="flex flex-col gap-3 rounded-xl bg-card p-5 shadow-card">
            <div className="flex items-start gap-3">
                <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-muted text-foreground shadow-hairline">
                    <LayoutPanelTop className="size-5" aria-hidden="true" />
                </span>
                <div className="min-w-0 flex-1">
                    <h2 className="font-semibold">{block.name}</h2>
                    <p className="flex items-center gap-1 text-xs text-muted-foreground">
                        {block.publisher}
                        {block.publisher === 'StoreFolks' && <BadgeCheck className="size-3.5 text-info" aria-label="Verified publisher" />}
                        <span aria-hidden="true">·</span> {block.variants} layout{block.variants === 1 ? '' : 's'} · v{block.version}
                    </p>
                </div>
            </div>
            <p className="text-sm text-muted-foreground">{block.description}</p>
            {block.installed ? (
                <div className="mt-auto flex items-center justify-between gap-2">
                    <p className="inline-flex items-center gap-1.5 text-sm font-semibold text-success">
                        <Check className="size-4" aria-hidden="true" /> Added to your editor
                    </p>
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={async () =>
                            (await confirmDialog({
                                title: `Remove ${block.name}?`,
                                description: 'It disappears from the editor. Any section on your pages that uses it stops showing on your store until you add the block back.',
                                confirm: 'Remove',
                                destructive: true,
                            })) && router.delete(removeBlock.url({ publisher, slug }), { preserveScroll: true })
                        }
                    >
                        Remove
                    </Button>
                </div>
            ) : (
                <Button size="sm" variant="outline" className="mt-auto w-fit" onClick={() => router.post(installBlock.url({ publisher, slug }), {}, { preserveScroll: true })}>
                    <Plus /> Add to my editor
                </Button>
            )}
        </li>
    );
}

export default function Apps({ apps, themes, currentTheme, blocks, tab, open: openApp }: { apps: AppRow[]; themes: ThemeRow[]; currentTheme: string | null; blocks: BlockRow[]; tab: 'apps' | 'themes' | 'blocks'; open: string | null }) {
    const [category, setCategory] = useState('all');
    const categories = Array.from(new Map(themes.map((t) => [t.category, t.categoryLabel])).entries());
    const shownThemes = themes.filter((t) => category === 'all' || t.category === category);

    return (
        <>
            <Head title="Apps" />
            <PageContainer>
                <PageHeader title="Apps" description="Apps, themes and blocks for your store. Everything here is free and comes with your account." />
                <FilterTabs
                    param="tab"
                    current={tab === 'themes' || tab === 'blocks' ? tab : null}
                    tabs={[
                        { value: null, label: 'Apps', count: apps.length },
                        { value: 'themes', label: 'Themes', count: themes.length },
                        { value: 'blocks', label: 'Blocks', count: blocks.length },
                    ]}
                />
                {tab === 'blocks' ? (
                    <>
                        <section aria-labelledby="blocks-why" className="grid gap-4 rounded-xl bg-muted/50 p-5 text-sm md:grid-cols-3">
                            <div className="md:col-span-3">
                                <h2 id="blocks-why" className="font-semibold">
                                    What are blocks, and why are they here?
                                </h2>
                            </div>
                            <p className="text-muted-foreground">
                                <span className="mb-1 block font-medium text-foreground">Ready-made sections</span>A block is a section you can drop onto any page in the editor, like a feature banner, a customer quote or a step-by-step. You change
                                its words and pictures; the layout is done for you.
                            </p>
                            <p className="text-muted-foreground">
                                <span className="mb-1 block font-medium text-foreground">Add only what you use</span>
                                The editor's Add section list stays short and tidy. Blocks here are extras that are not in it until you add them. Adding one is free and does not change any page by itself.
                            </p>
                            <p className="text-muted-foreground">
                                <span className="mb-1 block font-medium text-foreground">From us and from designers</span>
                                Some come from StoreFolks, others from developers who send them in (each is checked and reviewed first). A theme can bring its own blocks, and they are added when you apply it.
                            </p>
                            <p className="md:col-span-3 text-xs text-muted-foreground">
                                Taking a block out hides it from the editor. A section already using it stops showing on your store until you add it back, so remove only blocks you are not using.
                            </p>
                        </section>
                        <ul className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {blocks.map((b) => (
                                <BlockCard key={b.id} block={b} />
                            ))}
                        </ul>
                    </>
                ) : tab === 'themes' ? (
                    <>
                        <div className="flex flex-wrap gap-2" role="group" aria-label="Filter themes by what you sell">
                            {[['all', 'All'], ...categories].map(([key, label]) => (
                                <button
                                    key={key}
                                    type="button"
                                    aria-pressed={category === key}
                                    onClick={() => setCategory(key)}
                                    className={`rounded-full px-3 py-1.5 text-sm font-medium outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 ${category === key ? 'bg-foreground text-background' : 'bg-muted text-muted-foreground hover:text-foreground'}`}
                                >
                                    {label}
                                </button>
                            ))}
                        </div>
                        <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            {shownThemes.map((t) => (
                                <ThemeCard key={t.slug} theme={t} current={t.slug === currentTheme} />
                            ))}
                        </ul>
                    </>
                ) : apps.length === 0 ? (
                    <p className="flex items-center gap-2 text-sm text-muted-foreground">
                        <Blocks className="size-4" aria-hidden="true" /> No apps yet.
                    </p>
                ) : (
                    <ul className="grid gap-4 md:grid-cols-2">
                        {apps.map((a) => (
                            <AppCard key={a.id} app={a} open={a.id === openApp} />
                        ))}
                    </ul>
                )}
            </PageContainer>
        </>
    );
}

Apps.layout = { breadcrumbs: [{ title: 'Apps', href: '/apps' }] };
