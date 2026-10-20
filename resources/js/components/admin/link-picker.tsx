import { Check, ChevronRight, Globe, Home, Link2, Loader2, Search } from 'lucide-react';
import { useEffect, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

export type MenuLink = { kind: string; id?: number; slug?: string; value?: string };
export type Picked = { link: MenuLink; target: string };
type Remote = 'pages' | 'categories' | 'products';
type Found = { kind: string; id?: number; slug?: string; title: string };

const same = (a: MenuLink, b: MenuLink) => a.kind === b.kind && (a.id ?? null) === (b.id ?? null) && (a.slug ?? null) === (b.slug ?? null) && (a.value ?? null) === (b.value ?? null);

/** What a group of choices is called and what its rows are called once picked, like "Product: Linen Shirt". */
const prefix: Record<string, string> = { product: 'Product', category: 'Category', page: 'Page' };

function useDebounced<T>(value: T, ms = 250) {
    const [v, setV] = useState(value);

    useEffect(() => {
        const t = setTimeout(() => setV(value), ms);

        return () => clearTimeout(t);
    }, [value, ms]);

    return v;
}

/** One kind of target (products, categories, your pages), loaded from the server only when its group is open, with search and "show more". */
function RemoteGroup({ type, query, current, onPick }: { type: Remote; query: string; current: MenuLink; onPick: (p: Picked) => void }) {
    const q = useDebounced(query);
    const [items, setItems] = useState<Found[]>([]);
    const [more, setMore] = useState(false);
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        setPage(1);
    }, [q]);

    useEffect(() => {
        const abort = new AbortController();
        setLoading(true);

        fetch(`/online-store/navigation/targets?type=${type}&q=${encodeURIComponent(q)}&page=${page}`, { headers: { Accept: 'application/json' }, signal: abort.signal })
            .then((r) => (r.ok ? r.json() : Promise.reject(new Error('failed'))))
            .then((d: { items: Found[]; more: boolean }) => {
                setItems((prev) => (page === 1 ? d.items : [...prev, ...d.items]));
                setMore(d.more);
            })
            .catch(() => undefined)
            .finally(() => setLoading(false));

        return () => abort.abort();
    }, [type, q, page]);

    return (
        <div className="pb-2 pl-9">
            {items.map((it) => {
                const link: MenuLink = it.kind === 'page' ? { kind: 'page', slug: it.slug } : { kind: it.kind, id: it.id };

                return (
                    <button
                        key={`${it.kind}-${it.id ?? it.slug}`}
                        type="button"
                        onClick={() => onPick({ link, target: `${prefix[it.kind]}: ${it.title}` })}
                        className="flex w-full cursor-pointer items-center justify-between gap-3 rounded-md px-3 py-1.5 text-left text-sm hover:bg-accent"
                    >
                        <span className="truncate">{it.title}</span>
                        {same(current, link) && <Check className="size-4 shrink-0 text-brand" aria-label="Selected" />}
                    </button>
                );
            })}
            {!loading && items.length === 0 && <p className="px-3 py-1.5 text-sm text-muted-foreground">{q ? 'Nothing matches.' : 'Nothing here yet.'}</p>}
            {loading && (
                <p className="flex items-center gap-2 px-3 py-1.5 text-sm text-muted-foreground">
                    <Loader2 className="size-3.5 animate-spin" aria-hidden="true" /> Loading...
                </p>
            )}
            {more && !loading && (
                <button type="button" onClick={() => setPage(page + 1)} className="cursor-pointer px-3 py-1.5 text-sm font-medium text-brand hover:underline">
                    Show more
                </button>
            )}
        </div>
    );
}

function Group({ title, icon: Icon, open, onToggle, children, count }: { title: string; icon: typeof Home; open: boolean; onToggle: () => void; children: React.ReactNode; count?: number }) {
    return (
        <div className="border-b last:border-b-0">
            <button type="button" aria-expanded={open} onClick={onToggle} className="flex w-full cursor-pointer items-center gap-3 px-3 py-2.5 text-left text-sm font-semibold hover:bg-accent/60">
                <ChevronRight className={cn('size-4 shrink-0 text-muted-foreground transition-transform', open && 'rotate-90')} aria-hidden="true" />
                <Icon className="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                <span className="flex-1">{title}</span>
                {count !== undefined && <span className="text-xs font-normal text-muted-foreground">{count}</span>}
            </button>
            {open && children}
        </div>
    );
}

/**
 * Where a menu item goes, chosen like in Shopify's menu editor: a button that shows the current target opens a panel of
 * collapsed groups (home, store pages, your pages, categories, products, a web address). Open a group to see its links, or type
 * to search all of them. Products, categories and pages load as needed, so it stays quick for a big catalogue.
 */
export function LinkPicker({ value, target, system, label, onPick }: { value: MenuLink; target?: string; system: { key: string; title: string }[]; label: string; onPick: (p: Picked) => void }) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [expanded, setExpanded] = useState<string[]>([]);
    const [url, setUrl] = useState(value.kind === 'url' ? (value.value ?? '') : '');
    const [urlError, setUrlError] = useState<string | null>(null);
    const searching = query.trim() !== '';
    const isOpen = (id: string) => searching || expanded.includes(id);
    const toggle = (id: string) => setExpanded(expanded.includes(id) ? expanded.filter((x) => x !== id) : [...expanded, id]);
    const choose = (p: Picked) => {
        onPick(p);
        setOpen(false);
        setQuery('');
    };
    const shownSystem = system.filter((s) => s.title.toLowerCase().includes(query.trim().toLowerCase()));

    return (
        <>
            <Button type="button" variant="outline" aria-label={label} onClick={() => setOpen(true)} className="h-9 w-full justify-between font-normal">
                <span className="flex min-w-0 items-center gap-2">
                    <Link2 className="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                    <span className={cn('truncate', !target && 'text-muted-foreground')}>{target ?? 'Choose where it goes'}</span>
                </span>
                <ChevronRight className="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
            </Button>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-w-lg gap-0 p-0 sm:max-w-lg">
                    <div className="border-b p-4 pr-12">
                        <DialogTitle>Link to</DialogTitle>
                        <DialogDescription className="sr-only">Choose the page, category, product or web address this menu item opens.</DialogDescription>
                        <div className="relative mt-3">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                            <Input autoFocus aria-label="Search pages, categories and products" placeholder="Search pages, categories and products" className="pl-9" value={query} onChange={(e) => setQuery(e.target.value)} />
                        </div>
                    </div>

                    <div className="max-h-[55vh] overflow-y-auto">
                        {!searching && (
                            <button
                                type="button"
                                onClick={() => choose({ link: { kind: 'home' }, target: 'Home page' })}
                                className="flex w-full cursor-pointer items-center gap-3 border-b px-3 py-2.5 text-left text-sm font-semibold hover:bg-accent/60"
                            >
                                <span className="size-4 shrink-0" aria-hidden="true" />
                                <Home className="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
                                <span className="flex-1">Home page</span>
                                {value.kind === 'home' && <Check className="size-4 text-brand" aria-label="Selected" />}
                            </button>
                        )}

                        {shownSystem.length > 0 && (
                            <Group title="Store pages" icon={Link2} open={isOpen('system')} onToggle={() => toggle('system')} count={system.length}>
                                <div className="pb-2 pl-9">
                                    {shownSystem.map((s) => (
                                        <button
                                            key={s.key}
                                            type="button"
                                            onClick={() => choose({ link: { kind: 'route', value: s.key }, target: `Store page: ${s.title}` })}
                                            className="flex w-full cursor-pointer items-center justify-between gap-3 rounded-md px-3 py-1.5 text-left text-sm hover:bg-accent"
                                        >
                                            <span className="truncate">{s.title}</span>
                                            {value.kind === 'route' && value.value === s.key && <Check className="size-4 shrink-0 text-brand" aria-label="Selected" />}
                                        </button>
                                    ))}
                                </div>
                            </Group>
                        )}

                        {(['pages', 'categories', 'products'] as Remote[]).map((type) => (
                            <Group key={type} title={{ pages: 'Your pages', categories: 'Categories', products: 'Products' }[type]} icon={Link2} open={isOpen(type)} onToggle={() => toggle(type)}>
                                <RemoteGroup type={type} query={query} current={value} onPick={choose} />
                            </Group>
                        ))}

                        {!searching && (
                            <Group title="Web address" icon={Globe} open={isOpen('url')} onToggle={() => toggle('url')}>
                                <form
                                    className="grid gap-2 pr-3 pb-3 pl-9"
                                    onSubmit={(e) => {
                                        e.preventDefault();

                                        try {
                                            const parsed = new URL(url.trim());

                                            if (!['http:', 'https:'].includes(parsed.protocol)) {
                                                throw new Error('scheme');
                                            }

                                            setUrlError(null);
                                            choose({ link: { kind: 'url', value: url.trim() }, target: `Web address: ${url.trim()}` });
                                        } catch {
                                            setUrlError('Enter a full address that starts with http:// or https://');
                                        }
                                    }}
                                >
                                    <Input aria-label="Web address" placeholder="https://" maxLength={500} value={url} onChange={(e) => setUrl(e.target.value)} />
                                    {urlError && <p className="text-sm text-destructive">{urlError}</p>}
                                    <div>
                                        <Button type="submit" size="sm" disabled={url.trim() === ''}>
                                            Use this address
                                        </Button>
                                    </div>
                                </form>
                            </Group>
                        )}
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
