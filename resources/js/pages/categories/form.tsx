import { Head, router, useForm } from '@inertiajs/react';
import { ImageIcon, Loader2, Search, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';

import { Field } from '@/components/admin/field';
import { Hint } from '@/components/admin/hint';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { destroy, index, store, update } from '@/routes/categories';
import { confirmDialog } from '@/components/admin/confirm';
import { SaveBar } from '@/components/admin/save-bar';

type Props = {
    category: {
        id: number;
        title: string;
        description: string | null;
        is_visible: boolean;
        seo_title: string | null;
        seo_description: string | null;
        image_url: string | null;
        product_ids: number[];
    } | null;
    products: { id: number; title: string; status: string }[];
};

export default function CategoryForm({ category, products }: Props) {
    const [filter, setFilter] = useState('');
    const form = useForm({
        title: category?.title ?? '',
        description: category?.description ?? '',
        is_visible: category?.is_visible ?? true,
        seo_title: category?.seo_title ?? '',
        seo_description: category?.seo_description ?? '',
        product_ids: category?.product_ids ?? ([] as number[]),
        image: null as File | null,
        remove_image: false,
    });
    const { data, setData, errors } = form;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, image: d.image ?? undefined }));

        if (category) {
            form.put(update.url(category.id), { forceFormData: true, preserveScroll: true });
        } else {
            form.post(store.url(), { forceFormData: true });
        }
    };

    const visible = products.filter((p) => p.title.toLowerCase().includes(filter.toLowerCase()));
    const preview = useMemo(() => (data.image ? URL.createObjectURL(data.image) : null), [data.image]);
    const allShownSelected = visible.length > 0 && visible.every((p) => data.product_ids.includes(p.id));

    return (
        <>
            <Head title={category ? category.title : 'Create category'} />
            <form onSubmit={submit}>
                <PageContainer narrow>
                    <PageHeader
                        backHref={index.url()}
                        backLabel="All categories"
                        title={category ? category.title : 'Create category'}
                        description={category ? undefined : 'Group products so customers can browse them together.'}
                        actions={
                            <>
                                {category && (
                                    <Hint label="Delete category">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="icon"
                                            aria-label="Delete category"
                                            onClick={async () => {
                                                if (await confirmDialog({ title: 'Delete this category?', description: 'The products in it are not deleted, they just stop being grouped here.', confirm: 'Delete category', destructive: true })) {
                                                    router.delete(destroy.url(category.id));
                                                }
                                            }}
                                        >
                                            <Trash2 />
                                        </Button>
                                    </Hint>
                                )}
                                <Button type="submit" disabled={form.processing}>
                                    {form.processing && <Loader2 className="animate-spin" />}
                                    Save
                                </Button>
                            </>
                        }
                    />

                    <Section>
                        <div className="grid gap-4">
                            <Field label="Title" htmlFor="title" required error={errors.title}>
                                <Input id="title" value={data.title} onChange={(e) => setData('title', e.target.value)} autoFocus={!category} />
                            </Field>
                            <Field label="Description" htmlFor="description" error={errors.description}>
                                <Textarea id="description" rows={4} value={data.description} onChange={(e) => setData('description', e.target.value)} />
                            </Field>
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox checked={data.is_visible} onCheckedChange={(c) => setData('is_visible', c === true)} />
                                Visible on the storefront
                            </label>
                        </div>
                    </Section>

                    <Section title="Image" description="Shown on category tiles in your store. JPG, PNG or WebP.">
                        {(preview || (category?.image_url && !data.remove_image)) && (
                            <div className="mb-3 flex items-center gap-3">
                                <img src={preview ?? category?.image_url ?? ''} alt="" className="size-20 rounded-xl border object-cover" />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() => (preview ? setData('image', null) : setData('remove_image', true))}
                                >
                                    <ImageIcon /> Remove
                                </Button>
                            </div>
                        )}
                        <Input type="file" aria-label="Category image" accept="image/jpeg,image/png,image/webp" onChange={(e) => setData('image', e.target.files?.[0] ?? null)} />
                        {errors.image && <p className="mt-1 text-sm text-destructive">{errors.image}</p>}
                    </Section>

                    <Section title="Products" description={`${data.product_ids.length} selected`}>
                        {products.length === 0 ? (
                            <p className="text-sm text-muted-foreground">Add products first, then assign them here.</p>
                        ) : (
                            <>
                                <div className="mb-3 flex items-center gap-2">
                                    <div className="relative flex-1">
                                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                                        <Input aria-label="Filter products" placeholder="Filter products" value={filter} onChange={(e) => setFilter(e.target.value)} className="pl-9" />
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            setData(
                                                'product_ids',
                                                allShownSelected
                                                    ? data.product_ids.filter((id) => !visible.some((p) => p.id === id))
                                                    : Array.from(new Set([...data.product_ids, ...visible.map((p) => p.id)])),
                                            )
                                        }
                                    >
                                        {allShownSelected ? 'Clear shown' : 'Select shown'}
                                    </Button>
                                </div>
                                <div className="scroll-light grid max-h-72 gap-1 overflow-y-auto rounded-xl border p-2">
                                    {visible.length === 0 && <p className="p-2 text-sm text-muted-foreground">No products match "{filter}".</p>}
                                    {visible.map((p) => (
                                        <label key={p.id} className="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-accent/60">
                                            <Checkbox
                                                checked={data.product_ids.includes(p.id)}
                                                onCheckedChange={(c) =>
                                                    setData('product_ids', c ? [...data.product_ids, p.id] : data.product_ids.filter((x) => x !== p.id))
                                                }
                                            />
                                            <span className="min-w-0 flex-1 truncate">{p.title}</span>
                                            {p.status !== 'active' && <StatusBadge value={p.status} />}
                                        </label>
                                    ))}
                                </div>
                            </>
                        )}
                    </Section>

                    <Section title="Search engine listing" description="How this category appears in Google results.">
                        <div className="grid gap-4">
                            <Field label="Page title" htmlFor="seo_title" error={errors.seo_title} hint={`${(data.seo_title || data.title).length} of about 60 characters`}>
                                <Input id="seo_title" value={data.seo_title} onChange={(e) => setData('seo_title', e.target.value)} />
                            </Field>
                            <Field label="Meta description" htmlFor="seo_description" error={errors.seo_description} hint={`${data.seo_description.length} of about 160 characters`}>
                                <Textarea id="seo_description" rows={3} value={data.seo_description} onChange={(e) => setData('seo_description', e.target.value)} />
                            </Field>
                        </div>
                    </Section>
                </PageContainer>
                <SaveBar dirty={form.isDirty} processing={form.processing} onDiscard={() => form.reset()} label="Save" />
            </form>
        </>
    );
}

CategoryForm.layout = {
    breadcrumbs: [
        { title: 'Categories', href: '/categories' },
        { title: 'Category', href: '#' },
    ],
};
