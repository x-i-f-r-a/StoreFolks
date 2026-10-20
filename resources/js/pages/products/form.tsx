import { Head, router, useForm } from '@inertiajs/react';
import { ImagePlus, Loader2, Star, Trash2, X } from 'lucide-react';
import { useMemo, useRef, useState } from 'react';

import { Field } from '@/components/admin/field';
import { Hint } from '@/components/admin/hint';
import { MoneyInput } from '@/components/admin/money-input';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { TagInput } from '@/components/admin/tag-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatMoney, toPaise, toRupees } from '@/lib/format';
import { destroy as destroyImage, store as storeImages, update as updateImage } from '@/routes/products/images';
import { destroy, index, store, update } from '@/routes/products';
import { confirmDialog } from '@/components/admin/confirm';
import { SaveBar } from '@/components/admin/save-bar';
import { MultiSelect, Select } from '@/components/admin/select';
import { StatusBadge } from '@/components/admin/status-badge';

type Option = { name: string; values: string[] };

type VariantRow = {
    id: number | null;
    option1: string;
    option2: string;
    option3: string;
    sku: string;
    barcode: string;
    price: string;
    compare_at_price: string;
    cost: string;
    track_inventory: boolean;
    inventory_quantity: string;
    allow_backorder: boolean;
    weight_grams: string;
    requires_shipping: boolean;
};

type ServerVariant = {
    id: number;
    option1: string | null;
    option2: string | null;
    option3: string | null;
    sku: string | null;
    barcode: string | null;
    price: number;
    compare_at_price: number | null;
    cost: number | null;
    track_inventory: boolean;
    inventory_quantity: number;
    allow_backorder: boolean;
    weight_grams: number | null;
    requires_shipping: boolean;
};

type ServerProduct = {
    id: number;
    title: string;
    description: string | null;
    status: string;
    vendor: string | null;
    product_type: string | null;
    tags: string[];
    options: Option[];
    hsn_code: string | null;
    gst_rate: number;
    seo_title: string | null;
    seo_description: string | null;
    variants: ServerVariant[];
    images: { id: number; url: string; alt: string | null }[];
    category_ids: number[];
};

type Props = {
    product: ServerProduct | null;
    categories: { id: number; title: string }[];
    gstRates: number[];
    defaultGstRate: number;
};

/** "Black / Large" for a variant row. */
const label = (v: VariantRow) => [v.option1, v.option2, v.option3].filter(Boolean).join(' / ');

const blankVariant = (): VariantRow => ({
    id: null,
    option1: '',
    option2: '',
    option3: '',
    sku: '',
    barcode: '',
    price: '',
    compare_at_price: '',
    cost: '',
    track_inventory: true,
    inventory_quantity: '0',
    allow_backorder: false,
    weight_grams: '',
    requires_shipping: true,
});

const fromServer = (v: ServerVariant): VariantRow => ({
    id: v.id,
    option1: v.option1 ?? '',
    option2: v.option2 ?? '',
    option3: v.option3 ?? '',
    sku: v.sku ?? '',
    barcode: v.barcode ?? '',
    price: toRupees(v.price),
    compare_at_price: toRupees(v.compare_at_price),
    cost: toRupees(v.cost),
    track_inventory: v.track_inventory,
    inventory_quantity: String(v.inventory_quantity),
    allow_backorder: v.allow_backorder,
    weight_grams: v.weight_grams === null ? '' : String(v.weight_grams),
    requires_shipping: v.requires_shipping,
});

/** Cartesian product of option values, reusing existing rows by their option key. */
function buildVariants(options: Option[], previous: VariantRow[]): VariantRow[] {
    const active = options.filter((o) => o.name.trim() && o.values.length > 0);

    if (active.length === 0) {
        return [previous[0] ?? blankVariant()];
    }

    let combos: string[][] = [[]];

    active.forEach((o) => {
        combos = combos.flatMap((c) => o.values.map((v) => [...c, v]));
    });

    const key = (v: VariantRow) => [v.option1, v.option2, v.option3].filter(Boolean).join('|');
    const byKey = new Map(previous.map((v) => [key(v), v]));
    const template = previous[0] ?? blankVariant();

    return combos.map((c) => {
        const row: VariantRow = {
            ...blankVariant(),
            price: template.price,
            compare_at_price: template.compare_at_price,
            cost: template.cost,
            option1: c[0] ?? '',
            option2: c[1] ?? '',
            option3: c[2] ?? '',
        };

        return byKey.get(c.join('|')) ?? row;
    });
}

export default function ProductForm({ product, categories, gstRates, defaultGstRate }: Props) {
    const fileInput = useRef<HTMLInputElement>(null);
    const [uploading, setUploading] = useState(false);

    const form = useForm({
        title: product?.title ?? '',
        description: product?.description ?? '',
        status: product?.status ?? 'draft',
        vendor: product?.vendor ?? '',
        product_type: product?.product_type ?? '',
        tags: product?.tags ?? [],
        hsn_code: product?.hsn_code ?? '',
        gst_rate: product?.gst_rate ?? defaultGstRate,
        seo_title: product?.seo_title ?? '',
        seo_description: product?.seo_description ?? '',
        category_ids: product?.category_ids ?? [],
        options: (product?.options ?? []) as Option[],
        variants: (product?.variants.length ? product.variants.map(fromServer) : [blankVariant()]) as VariantRow[],
        images: [] as File[],
    });

    const { data, setData, errors } = form;
    const hasOptions = data.options.length > 0;
    const previews = useMemo(() => data.images.map((f) => URL.createObjectURL(f)), [data.images]);

    const setOptions = (options: Option[]) => {
        setData((d) => ({ ...d, options, variants: buildVariants(options, d.variants) }));
    };

    const setVariant = (i: number, patch: Partial<VariantRow>) =>
        setData(
            'variants',
            data.variants.map((v, idx) => (idx === i ? { ...v, ...patch } : v)),
        );

    const err = (key: string) => (errors as Record<string, string | undefined>)[key];

    const submit = (e: React.FormEvent) => {
        e.preventDefault();

        form.transform((d) => ({
            ...d,
            description: d.description || null,
            gst_rate: Number(d.gst_rate),
            options: d.options.filter((o) => o.name.trim() && o.values.length),
            variants: d.variants.map((v) => ({
                id: v.id,
                option1: v.option1 || null,
                option2: v.option2 || null,
                option3: v.option3 || null,
                sku: v.sku || null,
                barcode: v.barcode || null,
                price: toPaise(v.price) ?? 0,
                compare_at_price: toPaise(v.compare_at_price),
                cost: toPaise(v.cost),
                track_inventory: v.track_inventory,
                inventory_quantity: Number(v.inventory_quantity) || 0,
                allow_backorder: v.allow_backorder,
                weight_grams: v.weight_grams === '' ? null : Number(v.weight_grams),
                requires_shipping: v.requires_shipping,
            })),
            images: d.images.length ? d.images : undefined,
        }));

        if (product) {
            form.put(update.url(product.id), { forceFormData: true, preserveScroll: true, onSuccess: () => setData('images', []) });
        } else {
            form.post(store.url(), { forceFormData: true });
        }
    };

    const uploadNow = (files: FileList | null) => {
        if (!files?.length) {
            return;
        }

        if (!product) {
            setData('images', [...data.images, ...Array.from(files)]);

            return;
        }

        setUploading(true);
        router.post(
            storeImages.url(product.id),
            { images: Array.from(files) },
            { forceFormData: true, preserveScroll: true, onFinish: () => setUploading(false) },
        );
    };

    const single = data.variants[0];
    const priceP = single ? toPaise(single.price) : null;
    const costP = single ? toPaise(single.cost) : null;
    const margin = priceP && costP !== null && priceP > 0 ? { profit: priceP - costP, percent: Math.round(((priceP - costP) / priceP) * 100) } : null;

    return (
        <>
            <Head title={product ? product.title : 'Add product'} />
            <form onSubmit={submit}>
                <PageContainer>
                    <PageHeader
                        backHref={index.url()}
                        backLabel="All products"
                        title={
                            <span className="flex flex-wrap items-center gap-3">
                                {product ? product.title || 'Edit product' : 'Add product'}
                                {product && <StatusBadge value={product.status} />}
                            </span>
                        }
                        description={product ? undefined : 'Start with a title and a photo. You can fill in the rest later.'}
                        actions={
                            <>
                                {product && (
                                    <Hint label="Delete product">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="icon"
                                            aria-label="Delete product"
                                            onClick={async () => {
                                                if (await confirmDialog({ title: 'Delete this product?', description: 'It will be removed from your store. Past orders keep their copy. This cannot be undone.', confirm: 'Delete product', destructive: true })) {
                                                    router.delete(destroy.url(product.id));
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

                    <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
                        <div className="flex min-w-0 flex-col gap-6">
                            <Section>
                                <div className="grid gap-4">
                                    <Field label="Title" htmlFor="title" error={errors.title}>
                                        <Input
                                            id="title"
                                            value={data.title}
                                            onChange={(e) => setData('title', e.target.value)}
                                            placeholder="e.g. Block-print cotton dupatta"
                                            autoFocus={!product}
                                        />
                                    </Field>
                                    <Field label="Description" htmlFor="description" error={errors.description}>
                                        <Textarea
                                            id="description"
                                            rows={6}
                                            value={data.description}
                                            onChange={(e) => setData('description', e.target.value)}
                                        />
                                    </Field>
                                </div>
                            </Section>

                            <Section title="Media" description="The first image is the featured image. JPG, PNG, WebP or GIF up to 5 MB.">
                                <div className="grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-5">
                                    {product?.images.map((img, i) => (
                                        <div key={img.id} className="group relative aspect-square overflow-hidden rounded-xl border">
                                            <img src={img.url} alt={img.alt ?? ''} className="size-full object-cover" />
                                            {i === 0 && (
                                                <span className="absolute top-1 left-1 rounded-full bg-brand px-2 py-0.5 text-[10px] font-semibold text-brand-foreground">
                                                    Featured
                                                </span>
                                            )}
                                            <div className="absolute inset-x-0 bottom-0 flex justify-end gap-1 bg-gradient-to-t from-black/60 to-transparent p-1.5 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100">
                                                {i !== 0 && (
                                                    <Hint label="Make featured">
                                                        <button
                                                            type="button"
                                                            aria-label="Make featured"
                                                            className="rounded-md bg-white/90 p-1.5 text-neutral-900 focus-visible:ring-2 focus-visible:ring-ring"
                                                            onClick={() =>
                                                                router.patch(
                                                                    updateImage.url({ product: product.id, image: img.id }),
                                                                    { featured: true },
                                                                    { preserveScroll: true },
                                                                )
                                                            }
                                                        >
                                                            <Star className="size-3.5" />
                                                        </button>
                                                    </Hint>
                                                )}
                                                <Hint label="Remove image">
                                                    <button
                                                        type="button"
                                                        aria-label="Remove image"
                                                        className="rounded-md bg-white/90 p-1.5 text-destructive focus-visible:ring-2 focus-visible:ring-ring"
                                                        onClick={async () => {
                                                            if (await confirmDialog({ title: 'Remove this image?', confirm: 'Remove', destructive: true })) {
                                                                router.delete(destroyImage.url({ product: product.id, image: img.id }), { preserveScroll: true });
                                                            }
                                                        }}
                                                    >
                                                        <Trash2 className="size-3.5" />
                                                    </button>
                                                </Hint>
                                            </div>
                                        </div>
                                    ))}
                                    {previews.map((src, i) => (
                                        <div key={src} className="relative aspect-square overflow-hidden rounded-xl border">
                                            <img src={src} alt="" className="size-full object-cover" />
                                            <button
                                                type="button"
                                                aria-label="Remove"
                                                className="absolute top-1 right-1 rounded-full bg-white/90 p-1 text-neutral-900"
                                                onClick={() =>
                                                    setData('images', data.images.filter((_, idx) => idx !== i))
                                                }
                                            >
                                                <X className="size-3.5" />
                                            </button>
                                        </div>
                                    ))}
                                    <button
                                        type="button"
                                        disabled={uploading}
                                        onClick={() => fileInput.current?.click()}
                                        className="flex aspect-square flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed text-xs font-medium text-muted-foreground transition-colors hover:border-brand hover:bg-brand/5 hover:text-brand focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                                    >
                                        {uploading ? <Loader2 className="size-5 animate-spin" /> : <ImagePlus className="size-5" />}
                                        Add images
                                    </button>
                                </div>
                                <input
                                    ref={fileInput}
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp,image/gif"
                                    multiple
                                    className="hidden"
                                    onChange={(e) => {
                                        uploadNow(e.target.files);
                                        e.target.value = '';
                                    }}
                                />
                                {Object.keys(errors)
                                    .filter((k) => k.startsWith('images'))
                                    .map((k) => (
                                        <p key={k} className="mt-2 text-sm text-destructive">
                                            {err(k)}
                                        </p>
                                    ))}
                            </Section>

                            {!hasOptions && single && (
                                <>
                                    <Section title="Pricing">
                                        <div className="grid gap-4 sm:grid-cols-3">
                                            <Field label="Price" htmlFor="price" error={err('variants.0.price')}>
                                                <MoneyInput id="price" value={single.price} onChange={(v) => setVariant(0, { price: v })} invalid={!!err('variants.0.price')} />
                                            </Field>
                                            <Field label="Compare-at price" htmlFor="compare" hint="Shown struck through" error={err('variants.0.compare_at_price')}>
                                                <MoneyInput id="compare" value={single.compare_at_price} onChange={(v) => setVariant(0, { compare_at_price: v })} />
                                            </Field>
                                            <Field label="Cost per item" htmlFor="cost" hint="Only you see this" error={err('variants.0.cost')}>
                                                <MoneyInput id="cost" value={single.cost} onChange={(v) => setVariant(0, { cost: v })} />
                                            </Field>
                                        </div>
                                        {margin !== null && (
                                            <p className="mt-3 rounded-lg bg-muted/60 px-3 py-2 text-sm text-muted-foreground tabular-nums">
                                                Profit per item <strong className="text-foreground">{formatMoney(margin.profit)}</strong> · margin <strong className="text-foreground">{margin.percent}%</strong>
                                            </p>
                                        )}
                                    </Section>

                                    <Section title="Inventory">
                                        <div className="grid gap-4 sm:grid-cols-2">
                                            <Field label="SKU" htmlFor="sku" error={err('variants.0.sku')}>
                                                <Input id="sku" value={single.sku} onChange={(e) => setVariant(0, { sku: e.target.value })} />
                                            </Field>
                                            <Field label="Barcode" htmlFor="barcode" error={err('variants.0.barcode')}>
                                                <Input id="barcode" value={single.barcode} onChange={(e) => setVariant(0, { barcode: e.target.value })} />
                                            </Field>
                                            <label className="flex items-center gap-2 text-sm sm:col-span-2">
                                                <Checkbox checked={single.track_inventory} onCheckedChange={(c) => setVariant(0, { track_inventory: c === true })} />
                                                Track quantity
                                            </label>
                                            {single.track_inventory && (
                                                <>
                                                    <Field label="Quantity" htmlFor="qty" error={err('variants.0.inventory_quantity')}>
                                                        <Input id="qty" type="number" inputMode="numeric" value={single.inventory_quantity} onChange={(e) => setVariant(0, { inventory_quantity: e.target.value })} />
                                                    </Field>
                                                    <label className="flex items-center gap-2 self-end pb-2 text-sm">
                                                        <Checkbox checked={single.allow_backorder} onCheckedChange={(c) => setVariant(0, { allow_backorder: c === true })} />
                                                        Continue selling when out of stock
                                                    </label>
                                                </>
                                            )}
                                        </div>
                                    </Section>

                                    <Section title="Shipping">
                                        <div className="grid gap-4 sm:grid-cols-2">
                                            <label className="flex items-center gap-2 text-sm sm:col-span-2">
                                                <Checkbox checked={single.requires_shipping} onCheckedChange={(c) => setVariant(0, { requires_shipping: c === true })} />
                                                This is a physical product
                                            </label>
                                            {single.requires_shipping && (
                                                <Field label="Weight (grams)" htmlFor="weight" error={err('variants.0.weight_grams')}>
                                                    <Input id="weight" type="number" inputMode="numeric" value={single.weight_grams} onChange={(e) => setVariant(0, { weight_grams: e.target.value })} />
                                                </Field>
                                            )}
                                        </div>
                                    </Section>
                                </>
                            )}

                            <Section
                                title="Variants"
                                description="Add options like size or colour. Each combination becomes a variant with its own price and stock."
                            >
                                <div className="grid gap-4">
                                    {data.options.map((o, i) => (
                                        <div key={i} className="rounded-xl border p-3">
                                            <div className="flex items-center gap-2">
                                                <Input
                                                    aria-label="Option name"
                                                    placeholder="Option name (e.g. Size)"
                                                    value={o.name}
                                                    onChange={(e) =>
                                                        setOptions(data.options.map((x, idx) => (idx === i ? { ...x, name: e.target.value } : x)))
                                                    }
                                                />
                                                <Hint label="Remove option">
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        aria-label={`Remove option ${o.name || i + 1}`}
                                                        onClick={() => setOptions(data.options.filter((_, idx) => idx !== i))}
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                </Hint>
                                            </div>
                                            <div className="mt-2">
                                                <TagInput
                                                    value={o.values}
                                                    placeholder="Add a value and press Enter (e.g. Small)"
                                                    onChange={(values) =>
                                                        setOptions(data.options.map((x, idx) => (idx === i ? { ...x, values } : x)))
                                                    }
                                                />
                                            </div>
                                            {err(`options.${i}.name`) && <p className="mt-1 text-sm text-destructive">{err(`options.${i}.name`)}</p>}
                                        </div>
                                    ))}
                                    {data.options.length < 3 && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="w-fit"
                                            onClick={() => setOptions([...data.options, { name: '', values: [] }])}
                                        >
                                            Add {hasOptions ? 'another ' : ''}option
                                        </Button>
                                    )}
                                </div>

                                {hasOptions && (
                                    <div className="mt-5 overflow-x-auto rounded-xl border">
                                        <table className="w-full min-w-[40rem] text-sm">
                                            <caption className="sr-only">Variants</caption>
                                            <thead className="bg-muted/50">
                                                <tr className="border-b text-left text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                                    <th scope="col" className="p-2">Variant</th>
                                                    <th scope="col" className="p-2">Price</th>
                                                    <th scope="col" className="p-2">Compare-at</th>
                                                    <th scope="col" className="p-2">SKU</th>
                                                    <th scope="col" className="p-2">Qty</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {data.variants.map((v, i) => (
                                                    <tr key={`${v.option1}|${v.option2}|${v.option3}`} className="border-b last:border-0">
                                                        <th scope="row" className="p-2 text-left font-medium whitespace-nowrap">
                                                            {label(v)}
                                                        </th>
                                                        <td className="min-w-28 p-2">
                                                            <MoneyInput aria-label={`Price for ${label(v)}`} value={v.price} onChange={(x) => setVariant(i, { price: x })} invalid={!!err(`variants.${i}.price`)} />
                                                        </td>
                                                        <td className="min-w-28 p-2">
                                                            <MoneyInput aria-label={`Compare-at price for ${label(v)}`} value={v.compare_at_price} onChange={(x) => setVariant(i, { compare_at_price: x })} />
                                                        </td>
                                                        <td className="min-w-28 p-2">
                                                            <Input aria-label={`SKU for ${label(v)}`} value={v.sku} onChange={(e) => setVariant(i, { sku: e.target.value })} />
                                                        </td>
                                                        <td className="w-24 p-2">
                                                            <Input aria-label={`Quantity for ${label(v)}`} type="number" inputMode="numeric" value={v.inventory_quantity} onChange={(e) => setVariant(i, { inventory_quantity: e.target.value })} />
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                                {err('variants') && <p className="mt-2 text-sm text-destructive">{err('variants')}</p>}
                            </Section>

                            <Section title="Search engine listing" description="How this product appears in Google results.">
                                <div className="mb-4 rounded-xl bg-muted/50 p-4" aria-label="Search result preview">
                                    <p className="truncate text-base font-medium text-info">{data.seo_title || data.title || 'Product title'}</p>
                                    <p className="mt-0.5 line-clamp-2 text-sm text-muted-foreground">{data.seo_description || data.description || 'The description people see under your title in search results.'}</p>
                                </div>
                                <div className="grid gap-4">
                                    <Field label="Page title" htmlFor="seo_title" error={errors.seo_title} hint={`${(data.seo_title || data.title).length} of about 60 characters`}>
                                        <Input id="seo_title" value={data.seo_title} onChange={(e) => setData('seo_title', e.target.value)} placeholder={data.title} />
                                    </Field>
                                    <Field label="Meta description" htmlFor="seo_description" error={errors.seo_description} hint={`${data.seo_description.length} of about 160 characters`}>
                                        <Textarea id="seo_description" rows={3} value={data.seo_description} onChange={(e) => setData('seo_description', e.target.value)} />
                                    </Field>
                                </div>
                            </Section>
                        </div>

                        <div className="flex flex-col gap-6">
                            <Section title="Status">
                                <Select
                                    aria-label="Status"
                                    options={[
                                        { value: 'active', label: 'Active', description: 'Visible and for sale' },
                                        { value: 'draft', label: 'Draft', description: 'Hidden from your store' },
                                        { value: 'archived', label: 'Archived', description: 'Kept for records, not sold' },
                                    ]}
                                    value={data.status}
                                    onChange={(v) => v && setData('status', v)}
                                />
                                {err('status') && <p className="mt-1 text-sm text-destructive">{err('status')}</p>}
                            </Section>

                            <Section title="Organisation">
                                <div className="grid gap-4">
                                    <Field label="Product type" htmlFor="type" error={errors.product_type}>
                                        <Input id="type" value={data.product_type} onChange={(e) => setData('product_type', e.target.value)} />
                                    </Field>
                                    <Field label="Vendor" htmlFor="vendor" error={errors.vendor}>
                                        <Input id="vendor" value={data.vendor} onChange={(e) => setData('vendor', e.target.value)} />
                                    </Field>
                                    <Field label="Tags" htmlFor="tags">
                                        <TagInput id="tags" value={data.tags} onChange={(t) => setData('tags', t)} />
                                    </Field>
                                    <Field label="Categories" htmlFor="categories">
                                        {categories.length === 0 ? (
                                            <p className="text-sm text-muted-foreground">No categories yet.</p>
                                        ) : (
                                            <MultiSelect
                                                id="categories"
                                                placeholder="Search categories"
                                                options={categories.map((c) => ({ value: c.id, label: c.title }))}
                                                value={data.category_ids}
                                                onChange={(ids) => setData('category_ids', ids)}
                                            />
                                        )}
                                    </Field>
                                </div>
                            </Section>

                            <Section title="GST" description="Used on invoices.">
                                <div className="grid gap-4">
                                    <Field label="GST rate" htmlFor="gst" error={errors.gst_rate}>
                                        <Select id="gst" options={gstRates.map((r) => ({ value: r, label: `${r}%` }))} value={data.gst_rate} onChange={(v) => v !== null && setData('gst_rate', Number(v))} />
                                    </Field>
                                    <Field label="HSN code" htmlFor="hsn" error={errors.hsn_code} hint="4 to 8 digits">
                                        <Input id="hsn" inputMode="numeric" maxLength={8} value={data.hsn_code} onChange={(e) => setData('hsn_code', e.target.value.replace(/\D/g, ''))} />
                                    </Field>
                                </div>
                            </Section>
                        </div>
                    </div>
                </PageContainer>
                <SaveBar dirty={form.isDirty} processing={form.processing} onDiscard={() => form.reset()} label="Save product" />
            </form>
        </>
    );
}

ProductForm.layout = {
    breadcrumbs: [
        { title: 'Products', href: '/products' },
        { title: 'Product', href: '#' },
    ],
};
