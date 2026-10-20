import { Head, Link, router, useForm } from '@inertiajs/react';
import { confirmDialog } from '@/components/admin/confirm';
import { Check, ExternalLink, FilePlus2, Loader2, Menu as MenuIcon, Palette, Pencil, ShoppingBag, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { Field, selectClass } from '@/components/admin/field';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { ThemePreview } from '@/components/admin/theme-preview';
import { Checkbox } from '@/components/ui/checkbox';
import { cn } from '@/lib/utils';
import { editor, theme as applyTheme } from '@/routes/online-store';
import { destroy, store } from '@/routes/online-store/pages';
import { install as installSample, remove as removeSample } from '@/routes/online-store/sample';
import { index as domains } from '@/routes/settings/domains';
import { Select } from '@/components/admin/select';
import { Modal } from '@/components/admin/modal';

type PageRow = {
    id: number;
    type: string;
    title: string;
    slug: string;
    live: boolean;
    dirty: boolean;
    url: string | null;
};

type PlanRow = { label: string; value: string };

type ThemeCard = {
    slug: string;
    name: string;
    description: string;
    category: string;
    categoryLabel: string;
    recommended: boolean;
    preview: string | null;
    /** Address of this theme's live demo store, when the platform has one. */
    demo?: string | null;
    tokens: React.ComponentProps<typeof ThemePreview>['tokens'];
    layout: { header: string; announcement?: string };
    /** What applying this theme will change, in plain words. */
    plan: { look: PlanRow[]; regions: PlanRow[]; home: string[]; pages: PlanRow[]; blocks?: string[] };
};

function PlanGroup({ title, rows }: { title: string; rows: PlanRow[] }) {
    return (
        <div>
            <h4 className="mb-1.5 text-xs font-semibold tracking-[0.12em] text-muted-foreground uppercase">{title}</h4>
            <dl className="divide-y rounded-lg border">
                {rows.map((r) => (
                    <div key={r.label} className="flex items-baseline justify-between gap-4 px-3 py-2 text-sm">
                        <dt className="text-muted-foreground">{r.label}</dt>
                        <dd className="text-right font-medium">{r.value}</dd>
                    </div>
                ))}
            </dl>
        </div>
    );
}

/** Two steps: pick a theme, then read exactly what will change before it goes live. */
function ThemeDialog({ themes, current, homeUntouched, initial, onClose }: { themes: ThemeCard[]; current: string | null; homeUntouched: boolean; initial?: string | null; onClose: () => void }) {
    // Arriving from the Store with a theme already chosen goes straight to the review step.
    const start = initial && themes.some((t) => t.slug === initial && t.slug !== current) ? initial : null;
    const [selected, setSelected] = useState<string | null>(start);
    const [step, setStep] = useState<'pick' | 'review'>(start ? 'review' : 'pick');
    const [resetHome, setResetHome] = useState(true);
    const [busy, setBusy] = useState(false);
    const [filter, setFilter] = useState<string>('all');
    const categories = Array.from(new Map(themes.map((t) => [t.category, t.categoryLabel])).entries());
    const shown = themes.filter((t) => filter === 'all' || t.category === filter);
    const theme = themes.find((t) => t.slug === selected);

    const apply = () => {
        setBusy(true);
        router.post(
            applyTheme.url(),
            { slug: selected, reset_home: resetHome },
            {
                preserveScroll: true,
                // The server redirects back with a "now live" message; close the dialog as soon as it worked.
                onSuccess: () => onClose(),
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <Dialog open onOpenChange={(o) => !o && !busy && onClose()}>
            <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-3xl">
                {step === 'pick' || !theme ? (
                    <>
                        <DialogHeader>
                            <DialogTitle>Choose a theme</DialogTitle>
                            <DialogDescription>
                                A theme restyles your whole store in one step: colours, fonts, product cards, buttons, header, footer, the home page and the product, cart, checkout and account pages. You see exactly what will change before anything
                                goes live.
                            </DialogDescription>
                        </DialogHeader>

                        <div className="-mx-1 flex gap-1 overflow-x-auto px-1 pb-1">
                            {[['all', 'All themes'], ...categories].map(([key, label]) => (
                                <button
                                    key={key}
                                    type="button"
                                    onClick={() => setFilter(key)}
                                    className={cn('shrink-0 rounded-full border px-3 py-1.5 text-sm font-medium', filter === key ? 'border-brand bg-brand-soft text-brand' : 'text-muted-foreground hover:bg-accent')}
                                >
                                    {label}
                                </button>
                            ))}
                        </div>

                        <ul className="grid grid-cols-1 gap-3 min-[480px]:grid-cols-2 sm:grid-cols-3">
                            {shown.map((t) => (
                                <li key={t.slug}>
                                    <button
                                        type="button"
                                        onClick={() => setSelected(t.slug)}
                                        aria-pressed={selected === t.slug}
                                        className={cn('block w-full rounded-xl border-2 p-2 text-left transition-colors', selected === t.slug ? 'border-brand' : 'border-transparent hover:border-border')}
                                    >
                                        <ThemePreview tokens={t.tokens} layout={t.layout} image={t.preview} />
                                        <div className="mt-2 flex items-center gap-1.5 px-0.5">
                                            <span className="text-sm font-semibold">{t.name}</span>
                                            {current === t.slug && <Check className="size-3.5 text-success" aria-label="Current theme" />}
                                            {t.recommended && <span className="rounded-full bg-brand-soft px-1.5 py-0.5 text-[10px] font-semibold text-brand">For you</span>}
                                        </div>
                                        <p className="px-0.5 text-xs text-muted-foreground">{t.description}</p>
                                    </button>
                                    {t.demo && (
                                        <a href={t.demo} target="_blank" rel="noopener noreferrer" className="mt-1 ml-2.5 inline-flex items-center gap-1 text-xs font-medium text-brand hover:underline">
                                            Live demo <ExternalLink className="size-3" aria-hidden="true" />
                                        </a>
                                    )}
                                </li>
                            ))}
                        </ul>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={onClose}>
                                Cancel
                            </Button>
                            <Button disabled={!selected || selected === current} onClick={() => setStep('review')}>
                                {selected && selected === current ? 'Already your theme' : 'Review changes'}
                            </Button>
                        </DialogFooter>
                    </>
                ) : (
                    <>
                        <DialogHeader>
                            <DialogTitle>Apply {theme.name}?</DialogTitle>
                            <DialogDescription>This goes live on your store immediately, on every page. You do not need to publish anything afterwards. Here is what will change.</DialogDescription>
                        </DialogHeader>

                        <div className="grid gap-4 md:grid-cols-[14rem_1fr]">
                            <div>
                                <ThemePreview tokens={theme.tokens} layout={theme.layout} image={theme.preview} />
                                <p className="mt-2 text-sm text-muted-foreground">{theme.description}</p>
                            </div>
                            <div className="grid gap-4">
                                <PlanGroup title="Look" rows={theme.plan.look} />
                                <PlanGroup title="Top and bottom of every page" rows={theme.plan.regions} />
                                <PlanGroup title="Pages restyled" rows={theme.plan.pages} />
                                {theme.plan.blocks && theme.plan.blocks.length > 0 && (
                                    <div>
                                        <h4 className="mb-1.5 text-xs font-semibold tracking-[0.12em] text-muted-foreground uppercase">Blocks this theme adds to your editor</h4>
                                        <p className="rounded-lg border px-3 py-2 text-sm">{theme.plan.blocks.join(' · ')}</p>
                                    </div>
                                )}
                                <div>
                                    <h4 className="mb-1.5 text-xs font-semibold tracking-[0.12em] text-muted-foreground uppercase">Home page sections</h4>
                                    <p className="rounded-lg border px-3 py-2 text-sm">{theme.plan.home.join(' · ')}</p>
                                </div>
                            </div>
                        </div>

                        <label className="flex items-start gap-2 rounded-lg bg-muted/60 p-3 text-sm">
                            <Checkbox checked={resetHome} onCheckedChange={(c) => setResetHome(c === true)} className="mt-0.5" />
                            <span>
                                Rearrange my home page to match this theme
                                <span className="block text-xs text-muted-foreground">
                                    {homeUntouched ? 'Your home page has not been edited, so nothing is lost.' : 'You have edited your home page. The current version is saved in History, so you can bring it back any time.'}
                                </span>
                            </span>
                        </label>

                        <div className="rounded-lg border border-success/30 bg-success-soft p-3 text-sm">
                            <p className="font-semibold text-success">What stays exactly as it is</p>
                            <p className="mt-0.5 text-foreground/80">Your products, categories, prices, customers and orders, your menu links, footer text, announcement messages, your own pages (About, Contact...) and all settings.</p>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setStep('pick')} disabled={busy}>
                                Back
                            </Button>
                            <Button onClick={apply} disabled={busy}>
                                {busy && <Loader2 className="animate-spin" />}
                                {busy ? 'Applying...' : `Apply ${theme.name} to my store`}
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}

function NewPageDialog({ templates, onClose }: { templates: Record<string, string>; onClose: () => void }) {
    const form = useForm({ title: '', template: 'blank' });

    return (
        <Modal
            open
            onOpenChange={(o) => !o && onClose()}
            title="Add a page"
            description={<>Pages like About or Shipping policy. You will edit it next, and it goes live when you publish.</>}
            onSubmit={(e) => {
                e.preventDefault();
                form.post(store.url());
            }}
            submit={{ label: 'Create and edit', processing: form.processing, disabled: form.data.title.trim().length < 2 }}
        >
            <Field label="Page title" htmlFor="title" error={form.errors.title}>
                <Input id="title" autoFocus value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} placeholder="e.g. About us" />
            </Field>
            <Field label="Start from" htmlFor="template" error={form.errors.template} hint="Policy templates are only prompts. Review them before publishing.">
                <Select id="template" portal={false} options={Object.entries(templates).map(([k, label]) => ({ value: k, label }))} value={form.data.template} onChange={(v) => v && form.setData('template', v)} />
            </Field>
        </Modal>
    );
}

function Row({ p }: { p: PageRow }) {
    return (
        <li className="flex flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3">
            <div className="min-w-0 flex-1 basis-48">
                <p className="truncate font-semibold">{p.title}</p>
                <p className="flex flex-wrap items-center gap-x-2 text-xs text-muted-foreground">
                    {!p.live ? (
                        <span className="rounded-full bg-amber-100 px-2 py-0.5 font-semibold text-amber-800 dark:bg-amber-950 dark:text-amber-300">Not published</span>
                    ) : p.dirty ? (
                        <span className="rounded-full bg-sky-100 px-2 py-0.5 font-semibold text-sky-800 dark:bg-sky-950 dark:text-sky-300">Unpublished changes</span>
                    ) : (
                        <span className="rounded-full bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">Live</span>
                    )}
                    {p.type === 'page' && <span>/pages/{p.slug}</span>}
                </p>
            </div>
            {p.url && (
                <Button asChild variant="ghost" size="sm">
                    <a href={p.url} target="_blank" rel="noreferrer">
                        <ExternalLink /> View
                    </a>
                </Button>
            )}
            {/* The editor is its own app, so this is a normal link, not an in-app visit. */}
            <Button asChild size="sm" variant="outline">
                <a href={editor.url(p.id)}>
                    <Pencil /> Edit
                </a>
            </Button>
            {p.type === 'page' && (
                <Button
                    size="icon"
                    variant="ghost"
                    className="size-8"
                    aria-label={`Delete ${p.title}`}
                    onClick={async () => (await confirmDialog({ title: `Delete "${p.title}"?`, description: 'This cannot be undone.', destructive: true })) && router.delete(destroy.url(p.id))}
                >
                    <Trash2 className="size-4" />
                </Button>
            )}
        </li>
    );
}

export default function OnlineStore({
    pages,
    customPages,
    storeUrl,
    templates,
    themes,
    currentTheme,
    sampleInstalled,
    homeUntouched,
}: {
    pages: PageRow[];
    customPages: Paginated<PageRow>;
    storeUrl: string;
    templates: Record<string, string>;
    themes: ThemeCard[];
    currentTheme: string | null;
    sampleInstalled: boolean;
    homeUntouched: boolean;
}) {
    const [sampleBusy, setSampleBusy] = useState(false);
    const [adding, setAdding] = useState(false);
    const requested = typeof window === 'undefined' ? null : new URLSearchParams(window.location.search).get('theme');
    const [choosingTheme, setChoosingTheme] = useState(requested !== null);
    const active = themes.find((t) => t.slug === currentTheme);
    const system = pages;
    const content = customPages.data;

    return (
        <>
            <Head title="Online store" />
            <PageContainer narrow>
                <PageHeader
                    title="Online store"
                    description="Pick a theme and edit your pages. A new theme goes live on every page at once; edits to a page stay private until you publish it."
                    actions={
                        <>
                            <Button asChild variant="outline">
                                <a href={storeUrl} target="_blank" rel="noreferrer">
                                    <ExternalLink /> Visit store
                                </a>
                            </Button>
                            <Button asChild variant="outline">
                                <Link href="/online-store/navigation">
                                    <MenuIcon /> Navigation
                                </Link>
                            </Button>
                            <Button onClick={() => setAdding(true)}>
                                <FilePlus2 /> Add page
                            </Button>
                        </>
                    }
                />

                <Section title="Theme" description="The look of your whole store.">
                    <div className="flex flex-wrap items-center gap-4">
                        {active && (
                            <div className="w-28 shrink-0">
                                <ThemePreview tokens={active.tokens} layout={active.layout} image={active.preview} />
                            </div>
                        )}
                        <div className="min-w-0 flex-1 basis-48">
                            <p className="font-semibold">{active?.name ?? 'Custom'}</p>
                            <p className="text-sm text-muted-foreground">{active?.description ?? 'Your own colours and fonts.'}</p>
                        </div>
                        <Button variant="outline" onClick={() => setChoosingTheme(true)}>
                            <Palette /> Change theme
                        </Button>
                    </div>
                </Section>

                <Section title="Sample products" description="See your theme with products, categories and pictures. They are marked as samples and your own products are never touched.">
                    <div className="flex flex-wrap items-center gap-3">
                        <ShoppingBag className="size-5 text-muted-foreground" />
                        <p className="min-w-0 flex-1 basis-48 text-sm">{sampleInstalled ? 'Sample products are showing in your store.' : 'Your store has no sample products yet.'}</p>
                        <Button
                            variant={sampleInstalled ? 'outline' : 'default'}
                            disabled={sampleBusy}
                            onClick={async () => {
                                if (sampleInstalled && !(await confirmDialog({ title: 'Remove all sample products and categories?', description: 'Your own products stay.', destructive: true, confirm: 'Remove' }))) {
                                    return;
                                }

                                setSampleBusy(true);
                                router.visit(sampleInstalled ? removeSample() : installSample(), { preserveScroll: true, onFinish: () => setSampleBusy(false) });
                            }}
                        >
                            {sampleBusy && <Loader2 className="animate-spin" />}
                            {sampleInstalled ? 'Remove sample products' : 'Add sample products'}
                        </Button>
                    </div>
                </Section>

                <Section title="Store pages" description="Layouts for your home page and the pages that sell: product, category, cart and checkout.">
                    <ul className="-mx-4 divide-y sm:-mx-5">
                        {system.map((p) => (
                            <Row key={p.id} p={p} />
                        ))}
                    </ul>
                </Section>

                <Section title="Your pages" description="About, contact and policies.">
                    {content.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No pages yet. Add an About or Shipping policy page.</p>
                    ) : (
                        <ul className="-mx-4 divide-y sm:-mx-5">
                            {content.map((p) => (
                                <Row key={p.id} p={p} />
                            ))}
                        </ul>
                    )}
                    {customPages.last_page > 1 && (
                        <div className="mt-4">
                            <Pagination page={customPages} />
                        </div>
                    )}
                </Section>

                <p className="text-sm text-muted-foreground">
                    Want your own web address?{' '}
                    <a className="font-medium text-brand underline" href={domains.url()}>
                        Connect a domain
                    </a>
                    .
                </p>
            </PageContainer>
            {choosingTheme && <ThemeDialog themes={themes} current={currentTheme} homeUntouched={homeUntouched} initial={requested} onClose={() => setChoosingTheme(false)} />}
            {adding && <NewPageDialog templates={templates} onClose={() => setAdding(false)} />}
        </>
    );
}

OnlineStore.layout = { breadcrumbs: [{ title: 'Design', href: '/online-store' }] };
