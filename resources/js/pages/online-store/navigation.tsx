import { Head, useForm } from '@inertiajs/react';
import { ArrowDown, ArrowUp, CornerDownRight, Plus, Trash2 } from 'lucide-react';

import { Hint } from '@/components/admin/hint';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { LinkPicker } from '@/components/admin/link-picker';
import type { MenuLink, Picked } from '@/components/admin/link-picker';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type Item = { label: string; link: MenuLink; target?: string; children?: Item[]; feature?: Record<string, string | null> | null };
type Column = { title: string; links: Item[] };

type Props = {
    header: Item[];
    footer: Column[];
    /** Pages every store has by itself (cart, login, wishlist...). Everything else a link can go to is loaded by the picker. */
    system: { key: string; title: string }[];
};

const move = <T,>(list: T[], i: number, by: number) => {
    const next = [...list];
    const j = i + by;

    if (j < 0 || j >= next.length) return next;
    [next[i], next[j]] = [next[j], next[i]];

    return next;
};

/** One menu row: its name, where it goes, and buttons to move or remove it. */
function Row({
    item,
    system,
    error,
    onChange,
    onMove,
    onRemove,
    extra,
    nested = false,
}: {
    item: Item;
    system: Props['system'];
    error?: string;
    onChange: (i: Item) => void;
    onMove: (by: number) => void;
    onRemove: () => void;
    extra?: React.ReactNode;
    nested?: boolean;
}) {
    return (
        <div className={nested ? 'flex gap-2 pl-6' : 'flex gap-2'}>
            {nested && <CornerDownRight className="mt-2.5 size-4 shrink-0 text-muted-foreground" aria-hidden="true" />}
            <div className="grid min-w-0 flex-1 gap-2 sm:grid-cols-[minmax(0,12rem)_minmax(0,1fr)]">
                <Input aria-label="Menu item name" placeholder="Name" maxLength={40} value={item.label} onChange={(e) => onChange({ ...item, label: e.target.value })} />
                <LinkPicker label={`Where ${item.label || 'this item'} goes`} value={item.link} target={item.target} system={system} onPick={(p: Picked) => onChange({ ...item, link: p.link, target: p.target })} />
                {error && <p className="text-sm text-destructive sm:col-span-2">{error}</p>}
            </div>
            <div className="flex shrink-0 items-start gap-0.5">
                {extra}
                <Hint label="Move up">
                    <Button type="button" size="icon" variant="ghost" aria-label={`Move ${item.label || 'item'} up`} onClick={() => onMove(-1)}>
                        <ArrowUp />
                    </Button>
                </Hint>
                <Hint label="Move down">
                    <Button type="button" size="icon" variant="ghost" aria-label={`Move ${item.label || 'item'} down`} onClick={() => onMove(1)}>
                        <ArrowDown />
                    </Button>
                </Hint>
                <Hint label="Remove">
                    <Button type="button" size="icon" variant="ghost" aria-label={`Remove ${item.label || 'item'}`} onClick={onRemove}>
                        <Trash2 />
                    </Button>
                </Hint>
            </div>
        </div>
    );
}

/** Header and footer menus, like Shopify's Navigation page. Saved straight to the live store. */
export default function Navigation({ header, footer, system }: Props) {
    const form = useForm<{ header: Item[]; footer: Column[] }>({ header, footer });
    const errors = form.errors as Record<string, string>;
    const newItem = (): Item => ({ label: '', link: { kind: 'home' }, target: 'Home page', children: [] });

    const setHeader = (next: Item[]) => form.setData('header', next);
    const setFooter = (next: Column[]) => form.setData('footer', next);

    return (
        <>
            <Head title="Navigation" />
            <PageContainer narrow>
                <PageHeader
                    title="Navigation"
                    description="The menus shoppers use to find their way around: the header menu with its dropdowns, and the link columns in your footer."
                    backHref="/online-store"
                    backLabel="Design"
                    actions={
                        <Button disabled={form.processing} onClick={() => form.put('/online-store/navigation', { preserveScroll: true })}>
                            Save menus
                        </Button>
                    }
                />

                <Section title="Header menu" description="Up to 8 items. Give an item dropdown links and it opens a menu on hover; on phones they open in the side menu.">
                    <div className="grid gap-4">
                        {form.data.header.length === 0 && <p className="rounded-lg border border-dashed p-4 text-center text-sm text-muted-foreground">No menu items yet. Shoppers will only see your logo, search and cart.</p>}
                        {form.data.header.map((item, i) => (
                            <div key={i} className="grid gap-2 rounded-xl border p-3">
                                <Row
                                    item={item}
                                    system={system}
                                    error={errors[`header.${i}.label`] ?? errors[`header.${i}.link`] ?? errors[`header.${i}.link.kind`]}
                                    onChange={(it) => setHeader(form.data.header.map((x, j) => (j === i ? it : x)))}
                                    onMove={(by) => setHeader(move(form.data.header, i, by))}
                                    onRemove={() => setHeader(form.data.header.filter((_, j) => j !== i))}
                                />
                                {(item.children ?? []).map((child, c) => (
                                    <Row
                                        key={c}
                                        nested
                                        item={child}
                                        system={system}
                                        error={errors[`header.${i}.children.${c}.label`] ?? errors[`header.${i}.children.${c}.link`]}
                                        onChange={(it) => setHeader(form.data.header.map((x, j) => (j === i ? { ...x, children: (x.children ?? []).map((y, k) => (k === c ? it : y)) } : x)))}
                                        onMove={(by) => setHeader(form.data.header.map((x, j) => (j === i ? { ...x, children: move(x.children ?? [], c, by) } : x)))}
                                        onRemove={() => setHeader(form.data.header.map((x, j) => (j === i ? { ...x, children: (x.children ?? []).filter((_, k) => k !== c) } : x)))}
                                    />
                                ))}
                                {(item.children ?? []).length < 12 && (
                                    <div className="pl-6">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => setHeader(form.data.header.map((x, j) => (j === i ? { ...x, children: [...(x.children ?? []), { label: '', link: { kind: 'home' }, target: 'Home page' }] } : x)))}
                                        >
                                            <Plus /> Add dropdown link
                                        </Button>
                                    </div>
                                )}
                            </div>
                        ))}
                        {form.data.header.length < 8 && (
                            <div>
                                <Button type="button" variant="outline" onClick={() => setHeader([...form.data.header, newItem()])}>
                                    <Plus /> Add menu item
                                </Button>
                            </div>
                        )}
                    </div>
                </Section>

                <Section title="Footer menus" description="Up to 4 columns of links, such as Shop, Help and About. Your footer also shows Help and Contact by itself until you add your own.">
                    <div className="grid gap-4">
                        {form.data.footer.map((col, i) => (
                            <div key={i} className="grid gap-2 rounded-xl border p-3">
                                <div className="flex gap-2">
                                    <Input aria-label="Column title" placeholder="Column title" maxLength={40} value={col.title} onChange={(e) => setFooter(form.data.footer.map((x, j) => (j === i ? { ...x, title: e.target.value } : x)))} />
                                    <Hint label="Remove column">
                                        <Button type="button" size="icon" variant="ghost" aria-label={`Remove the ${col.title || 'untitled'} column`} onClick={() => setFooter(form.data.footer.filter((_, j) => j !== i))}>
                                            <Trash2 />
                                        </Button>
                                    </Hint>
                                </div>
                                {errors[`footer.${i}.title`] && <p className="text-sm text-destructive">{errors[`footer.${i}.title`]}</p>}
                                {col.links.map((link, l) => (
                                    <Row
                                        key={l}
                                        nested
                                        item={link}
                                        system={system}
                                        error={errors[`footer.${i}.links.${l}.label`] ?? errors[`footer.${i}.links.${l}.link`]}
                                        onChange={(it) => setFooter(form.data.footer.map((x, j) => (j === i ? { ...x, links: x.links.map((y, k) => (k === l ? it : y)) } : x)))}
                                        onMove={(by) => setFooter(form.data.footer.map((x, j) => (j === i ? { ...x, links: move(x.links, l, by) } : x)))}
                                        onRemove={() => setFooter(form.data.footer.map((x, j) => (j === i ? { ...x, links: x.links.filter((_, k) => k !== l) } : x)))}
                                    />
                                ))}
                                {col.links.length < 10 && (
                                    <div className="pl-6">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => setFooter(form.data.footer.map((x, j) => (j === i ? { ...x, links: [...x.links, { label: '', link: { kind: 'home' }, target: 'Home page' }] } : x)))}
                                        >
                                            <Plus /> Add link
                                        </Button>
                                    </div>
                                )}
                            </div>
                        ))}
                        {form.data.footer.length < 4 && (
                            <div>
                                <Button type="button" variant="outline" onClick={() => setFooter([...form.data.footer, { title: '', links: [] }])}>
                                    <Plus /> Add column
                                </Button>
                            </div>
                        )}
                    </div>
                </Section>

                <div className="flex justify-end">
                    <Button disabled={form.processing} onClick={() => form.put('/online-store/navigation', { preserveScroll: true })}>
                        Save menus
                    </Button>
                </div>
            </PageContainer>
        </>
    );
}

Navigation.layout = {
    breadcrumbs: [
        { title: 'Design', href: '/online-store' },
        { title: 'Navigation', href: '/online-store/navigation' },
    ],
};
