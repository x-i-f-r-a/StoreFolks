import { Head, router, useForm } from '@inertiajs/react';
import { BadgeCheck, Check, Download, EyeOff, MessageSquareReply, ShieldAlert, Star, Trash2, Upload } from 'lucide-react';
import { useState } from 'react';

import { confirmDialog } from '@/components/admin/confirm';
import { EmptyState } from '@/components/admin/empty-state';
import { Hint } from '@/components/admin/hint';
import { ListCard, ListToolbar } from '@/components/admin/list';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { FilterTabs, SearchBox } from '@/components/admin/search-filters';
import { Select } from '@/components/admin/select';
import { StatusBadge } from '@/components/admin/status-badge';
import type { StatusTone } from '@/components/admin/status-badge';
import { Modal } from '@/components/admin/modal';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Textarea } from '@/components/ui/textarea';
import { formatDate } from '@/lib/format';
import { bulk, destroy, exportMethod as exportCsv, importMethod as importCsv, index, reply, status } from '@/routes/reviews';

type Review = {
    id: number;
    rating: number;
    title: string | null;
    body: string | null;
    author: string;
    email: string | null;
    verified: boolean;
    status: 'pending' | 'published' | 'hidden' | 'spam';
    source: string;
    reply: string | null;
    photos: string[];
    date: string;
    product: { id: number; title: string } | null;
};

type Props = {
    reviews: Paginated<Review>;
    counts: Record<string, number>;
    filters: { status: string | null; rating: string | null; q: string };
};

const badge: Record<Review['status'], [string, StatusTone]> = {
    pending: ['Waiting for approval', 'warning'],
    published: ['Showing on your store', 'success'],
    hidden: ['Hidden', 'neutral'],
    spam: ['Spam', 'danger'],
};

function Rating({ value }: { value: number }) {
    return (
        <span className="inline-flex items-center gap-0.5" role="img" aria-label={`${value} out of 5 stars`}>
            {[1, 2, 3, 4, 5].map((n) => (
                <Star key={n} aria-hidden="true" className={`size-4 ${n <= value ? 'fill-amber-500 text-amber-500' : 'text-muted-foreground/40'}`} />
            ))}
        </span>
    );
}

function ReplyDialog({ review, onClose }: { review: Review; onClose: () => void }) {
    const form = useForm({ reply: review.reply ?? '' });

    return (
        <Modal
            open
            onOpenChange={(o) => !o && onClose()}
            title={<>Reply to {review.author}</>}
            description={<>Your reply shows publicly under their review, in your store's name.</>}
            size="lg"
            onSubmit={(e) => {
                e.preventDefault();
                    form.patch(reply.url(review.id), { preserveScroll: true, onSuccess: onClose });
                    }}
            submit={{ label: review.reply && form.data.reply.trim() === '' ? 'Remove reply' : 'Post reply', processing: form.processing }}
        >
            <blockquote className="rounded-lg bg-muted/60 p-3 text-sm text-muted-foreground">{review.body || review.title || 'No written review.'}</blockquote>
            <Textarea aria-label="Your reply" rows={4} maxLength={1000} value={form.data.reply} onChange={(e) => form.setData('reply', e.target.value)} autoFocus />
            
        </Modal>
    );
}

function ImportDialog({ onClose }: { onClose: () => void }) {
    const form = useForm<{ file: File | null }>({ file: null });

    return (
        <Modal
            open
            onOpenChange={(o) => !o && onClose()}
            title="Import reviews"
            description={<>Upload a CSV with the columns product_handle, rating and body. Optional: title, reviewer_name, reviewer_email, review_date, status. Judge.me exports work as they are.</>}
            icon={Upload}
            onSubmit={(e) => {
                e.preventDefault();
                    form.post(importCsv.url(), { forceFormData: true, preserveScroll: true, onSuccess: onClose });
                    }}
            submit={{ label: <><Upload /> Import</>, processing: form.processing, disabled: !form.data.file }}
        >
            <input type="file" accept=".csv,text/csv" aria-label="Reviews CSV file" onChange={(e) => form.setData('file', e.target.files?.[0] ?? null)} className="block w-full cursor-pointer rounded-md border border-input bg-background text-sm file:mr-3 file:cursor-pointer file:border-0 file:bg-muted file:px-3 file:py-2 file:text-sm file:font-medium" />
            {form.errors.file && <p className="text-sm text-destructive">{form.errors.file}</p>}
            
        </Modal>
    );
}

export default function Reviews({ reviews, counts, filters }: Props) {
    const [selected, setSelected] = useState<number[]>([]);
    const [replying, setReplying] = useState<Review | null>(null);
    const [importing, setImporting] = useState(false);
    const rows = reviews.data;
    const allSelected = rows.length > 0 && rows.every((r) => selected.includes(r.id));
    const set = (id: number, to: Review['status']) => router.patch(status.url(id), { status: to }, { preserveScroll: true });
    const act = (action: string) => router.post(bulk.url(), { ids: selected, action }, { preserveScroll: true, onSuccess: () => setSelected([]) });

    return (
        <>
            <Head title="Reviews" />
            <PageContainer>
                <PageHeader
                    title="Reviews"
                    description="Read what customers say, approve what shows on your store, and reply."
                    actions={
                        <>
                            <Button variant="outline" onClick={() => setImporting(true)}>
                                <Upload /> Import
                            </Button>
                            <Button asChild variant="outline">
                                <a href={exportCsv.url()}>
                                    <Download /> Export
                                </a>
                            </Button>
                        </>
                    }
                />

                <ListCard>
                    <ListToolbar>
                        <FilterTabs
                            param="status"
                            current={filters.status}
                            extra={{ q: filters.q, rating: filters.rating }}
                            tabs={[
                                { value: null, label: 'All', count: counts.all },
                                { value: 'pending', label: 'To approve', count: counts.pending },
                                { value: 'published', label: 'Showing', count: counts.published },
                                { value: 'hidden', label: 'Hidden', count: counts.hidden },
                                { value: 'spam', label: 'Spam', count: counts.spam },
                            ]}
                        />
                        <div className="flex flex-1 flex-wrap items-center gap-2 sm:justify-end">
                            <Select
                                aria-label="Filter by stars"
                                className="w-36"
                                searchable={false}
                                clearable
                                placeholder="Any rating"
                                options={[5, 4, 3, 2, 1].map((n) => ({ value: String(n), label: `${n} star${n === 1 ? '' : 's'}` }))}
                                value={filters.rating}
                                onChange={(v) => router.get(index.url(), { status: filters.status ?? undefined, q: filters.q || undefined, rating: v ?? undefined }, { preserveState: true, replace: true })}
                            />
                            <SearchBox value={filters.q} extra={{ status: filters.status, rating: filters.rating }} placeholder="Search reviews or products" />
                        </div>
                    </ListToolbar>

                    {selected.length > 0 && (
                        <div className="flex flex-wrap items-center gap-2 border-b bg-brand-soft/40 px-4 py-2 text-sm" role="region" aria-label="Actions for the selected reviews">
                            <span className="font-medium">{selected.length} selected</span>
                            <Button size="sm" variant="outline" onClick={() => act('published')}>
                                <Check /> Approve
                            </Button>
                            <Button size="sm" variant="outline" onClick={() => act('hidden')}>
                                <EyeOff /> Hide
                            </Button>
                            <Button size="sm" variant="outline" onClick={() => act('spam')}>
                                <ShieldAlert /> Spam
                            </Button>
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={async () => (await confirmDialog({ title: `Delete ${selected.length} reviews?`, description: 'This cannot be undone.', confirm: 'Delete', destructive: true })) && act('delete')}
                            >
                                <Trash2 /> Delete
                            </Button>
                        </div>
                    )}

                    {rows.length === 0 ? (
                        <EmptyState
                            icon={Star}
                            title={filters.status || filters.q || filters.rating ? 'No reviews match' : 'No reviews yet'}
                            description={filters.status || filters.q || filters.rating ? 'Try a different filter.' : 'Customers are emailed a review link after their order ships, and the form is on every product page. Their reviews will appear here.'}
                        />
                    ) : (
                        <>
                            <div className="flex items-center gap-3 border-b bg-muted/50 px-4 py-2 text-xs font-semibold text-muted-foreground">
                                <Checkbox aria-label="Select all reviews on this page" checked={allSelected} onCheckedChange={(c) => setSelected(c ? rows.map((r) => r.id) : [])} />
                                Select all
                            </div>
                            <ul>
                                {rows.map((r) => (
                                    <li key={r.id} className="flex gap-3 border-b px-4 py-4 last:border-b-0">
                                        <Checkbox className="mt-1" aria-label={`Select review by ${r.author}`} checked={selected.includes(r.id)} onCheckedChange={(c) => setSelected(c ? [...selected, r.id] : selected.filter((x) => x !== r.id))} />
                                        <div className="min-w-0 flex-1">
                                            <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                                                <Rating value={r.rating} />
                                                <StatusBadge value={`review_${r.status}`} label={badge[r.status][0]} tone={badge[r.status][1]} />
                                                {r.verified && (
                                                    <span className="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground">
                                                        <BadgeCheck className="size-3.5 text-info" aria-hidden="true" /> Verified buyer
                                                    </span>
                                                )}
                                            </div>
                                            {r.title && <p className="mt-1.5 font-semibold">{r.title}</p>}
                                            {r.body && <p className="mt-1 text-sm whitespace-pre-line">{r.body}</p>}
                                            {r.photos.length > 0 && (
                                                <ul className="mt-2 flex flex-wrap gap-2">
                                                    {r.photos.map((p) => (
                                                        <li key={p}>
                                                            <a href={p} target="_blank" rel="noreferrer">
                                                                <img src={p} alt={`Photo from ${r.author}`} className="size-16 rounded-lg object-cover shadow-hairline" />
                                                            </a>
                                                        </li>
                                                    ))}
                                                </ul>
                                            )}
                                            <p className="mt-2 text-xs text-muted-foreground">
                                                {r.author}
                                                {r.email && ` · ${r.email}`} · {formatDate(r.date)}
                                                {r.product && <> · {r.product.title}</>}
                                                {r.source === 'import' && ' · Imported'}
                                            </p>
                                            {r.reply && (
                                                <p className="mt-2 rounded-lg bg-muted/60 p-3 text-sm">
                                                    <span className="font-semibold">Your reply: </span>
                                                    {r.reply}
                                                </p>
                                            )}
                                        </div>
                                        <div className="flex shrink-0 flex-col items-end gap-1.5 sm:flex-row sm:items-start">
                                            {r.status !== 'published' && (
                                                <Button size="sm" onClick={() => set(r.id, 'published')}>
                                                    <Check /> Approve
                                                </Button>
                                            )}
                                            {r.status === 'published' && (
                                                <Button size="sm" variant="outline" onClick={() => set(r.id, 'hidden')}>
                                                    <EyeOff /> Hide
                                                </Button>
                                            )}
                                            <Hint label={r.reply ? 'Edit reply' : 'Reply'}>
                                                <Button size="icon" variant="ghost" aria-label={r.reply ? `Edit your reply to ${r.author}` : `Reply to ${r.author}`} onClick={() => setReplying(r)}>
                                                    <MessageSquareReply />
                                                </Button>
                                            </Hint>
                                            {r.status !== 'spam' && (
                                                <Hint label="Mark as spam">
                                                    <Button size="icon" variant="ghost" aria-label={`Mark the review by ${r.author} as spam`} onClick={() => set(r.id, 'spam')}>
                                                        <ShieldAlert />
                                                    </Button>
                                                </Hint>
                                            )}
                                            <Hint label="Delete">
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    aria-label={`Delete the review by ${r.author}`}
                                                    onClick={async () => (await confirmDialog({ title: 'Delete this review?', description: 'This cannot be undone.', confirm: 'Delete', destructive: true })) && router.delete(destroy.url(r.id), { preserveScroll: true })}
                                                >
                                                    <Trash2 />
                                                </Button>
                                            </Hint>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                            {reviews.last_page > 1 && (
                                <div className="border-t p-4">
                                    <Pagination page={reviews} />
                                </div>
                            )}
                        </>
                    )}
                </ListCard>
            </PageContainer>
            {replying && <ReplyDialog review={replying} onClose={() => setReplying(null)} />}
            {importing && <ImportDialog onClose={() => setImporting(false)} />}
        </>
    );
}

Reviews.layout = { breadcrumbs: [{ title: 'Reviews', href: '/reviews' }] };
