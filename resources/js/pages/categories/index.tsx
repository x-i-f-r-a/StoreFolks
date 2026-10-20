import { Head, Link } from '@inertiajs/react';
import { EyeOff, Layers, Plus } from 'lucide-react';

import { EmptyState } from '@/components/admin/empty-state';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import { create, edit } from '@/routes/categories';

type Row = {
    id: number;
    title: string;
    is_visible: boolean;
    products_count: number;
    image_url: string | null;
};

/** Categories are visual, so they are shown as tiles with their picture rather than as table rows. */
export default function CategoriesIndex({ categories }: { categories: Paginated<Row> }) {
    return (
        <>
            <Head title="Categories" />
            <PageContainer>
                <PageHeader
                    title="Categories"
                    description="Group products so customers can browse them together."
                    actions={
                        <Button asChild>
                            <Link href={create()}>
                                <Plus /> Create category
                            </Link>
                        </Button>
                    }
                />

                {categories.data.length === 0 ? (
                    <div className="rounded-xl bg-card shadow-card">
                        <EmptyState
                            icon={Layers}
                            title="Create your first category"
                            description="Categories like New arrivals or Best sellers help customers find products."
                            action={
                                <Button asChild>
                                    <Link href={create()}>
                                        <Plus /> Create category
                                    </Link>
                                </Button>
                            }
                        />
                    </div>
                ) : (
                    <ul className="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
                        {categories.data.map((c) => (
                            <li key={c.id}>
                                <Link href={edit(c.id)} className="group block overflow-hidden rounded-xl bg-card shadow-card transition-shadow duration-200 outline-none hover:shadow-pop focus-visible:ring-[3px] focus-visible:ring-ring/50">
                                    <span className="relative block aspect-[4/3] overflow-hidden bg-muted">
                                        {c.image_url ? (
                                            <img src={c.image_url} alt="" loading="lazy" className="size-full object-cover transition-transform duration-500 group-hover:scale-105" />
                                        ) : (
                                            <span className="flex size-full items-center justify-center text-muted-foreground">
                                                <Layers className="size-7" />
                                            </span>
                                        )}
                                        {!c.is_visible && (
                                            <span className="absolute top-2 left-2 inline-flex items-center gap-1 rounded-full bg-ink px-2 py-0.5 text-[11px] font-semibold text-ink-foreground">
                                                <EyeOff className="size-3" /> Hidden
                                            </span>
                                        )}
                                    </span>
                                    <span className="block px-3.5 py-3">
                                        <span className="block truncate font-semibold">{c.title}</span>
                                        <span className="block text-xs text-muted-foreground tabular-nums">
                                            {c.products_count} product{c.products_count === 1 ? '' : 's'}
                                        </span>
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
                <Pagination page={categories} />
            </PageContainer>
        </>
    );
}

CategoriesIndex.layout = { breadcrumbs: [{ title: 'Categories', href: '/categories' }] };
