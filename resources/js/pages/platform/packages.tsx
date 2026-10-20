import { Head, router, useForm } from '@inertiajs/react';
import { Check, CircleCheck, ExternalLink, PackageCheck, ShieldOff, X } from 'lucide-react';
import { useState } from 'react';

import { confirmDialog } from '@/components/admin/confirm';
import { EmptyState } from '@/components/admin/empty-state';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { StatusBadge } from '@/components/admin/status-badge';
import type { StatusTone } from '@/components/admin/status-badge';
import { Modal } from '@/components/admin/modal';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { formatDate } from '@/lib/format';
import { approve, publisher as publisherRoute, reject } from '@/routes/platform/packages';

type QueueItem = {
    id: number;
    uid: string;
    kind: string;
    name: string;
    version: string;
    previous: string | null;
    description: string;
    publisher: { name: string; slug: string; website: string | null };
    summary: string[];
    manifest: string;
    date: string;
};
type PublisherRow = { id: number; name: string; slug: string; status: 'pending' | 'active' | 'suspended'; website: string | null; about: string | null; packages: number; person: string | null };

const tone: Record<PublisherRow['status'], [string, StatusTone]> = { pending: ['Waiting', 'warning'], active: ['Active', 'success'], suspended: ['Suspended', 'danger'] };

function RejectDialog({ item, onClose }: { item: QueueItem; onClose: () => void }) {
    const form = useForm({ notes: '' });

    return (
        <Modal
            open
            onOpenChange={(o) => !o && onClose()}
            title={<>Send {item.name} {item.version} back</>}
            description={<>The developer gets this by email and can send the same version again after fixing it.</>}
            kind="danger"
            size="lg"
            onSubmit={(e) => {
                e.preventDefault();
                    form.post(reject.url(item.id), { preserveScroll: true, onSuccess: onClose });
                    }}
            submit={{ label: 'Send back', processing: form.processing }}
        >
            <Textarea aria-label="What to fix" rows={4} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} autoFocus />
            {form.errors.notes && <p className="text-sm text-destructive">{form.errors.notes}</p>}
            
        </Modal>
    );
}

export default function Packages({ queue, publishers }: { queue: QueueItem[]; publishers: PublisherRow[] }) {
    const [rejecting, setRejecting] = useState<QueueItem | null>(null);
    const [openJson, setOpenJson] = useState<number | null>(null);

    return (
        <>
            <Head title="Developer review" />
            <PageContainer narrow>
                <PageHeader title="Developer review" description="Approve developers and what they send in. Nothing reaches a merchant until you approve it." backHref="/developers" backLabel="Developers" />

                <Section title={`Waiting for review (${queue.length})`}>
                    {queue.length === 0 ? (
                        <EmptyState compact icon={PackageCheck} title="Nothing waiting" description="New submissions that pass the automatic checks show up here." />
                    ) : (
                        <ul className="divide-y">
                            {queue.map((q) => (
                                <li key={q.id} className="py-4 first:pt-0 last:pb-0">
                                    <div className="flex flex-wrap items-start gap-3">
                                        <div className="min-w-0 flex-1">
                                            <p className="font-semibold">
                                                {q.name} <span className="font-mono text-sm font-normal text-muted-foreground">v{q.version}</span>
                                                <span className="ml-2 rounded-full bg-muted px-2 py-0.5 text-xs font-medium">{q.kind}</span>
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {q.uid} · from {q.publisher.name} · {formatDate(q.date, true)}
                                                {q.previous ? ` · replaces live v${q.previous}` : ' · first version'}
                                            </p>
                                        </div>
                                        <div className="flex gap-2">
                                            <Button size="sm" onClick={() => router.post(approve.url(q.id), {}, { preserveScroll: true })}>
                                                <Check /> Approve
                                            </Button>
                                            <Button size="sm" variant="outline" onClick={() => setRejecting(q)}>
                                                <X /> Send back
                                            </Button>
                                        </div>
                                    </div>
                                    {q.description && <p className="mt-2 text-sm">{q.description}</p>}
                                    <ul className="mt-2 list-disc space-y-0.5 pl-5 text-sm text-muted-foreground">
                                        {q.summary.map((s) => (
                                            <li key={s}>{s}</li>
                                        ))}
                                    </ul>
                                    <p className="mt-2 flex items-center gap-1.5 text-xs text-success">
                                        <CircleCheck className="size-3.5" aria-hidden="true" /> Passed the automatic checks (format, allowed pieces, no code or web addresses)
                                    </p>
                                    <button type="button" className="mt-2 cursor-pointer text-xs font-medium underline underline-offset-4" aria-expanded={openJson === q.id} onClick={() => setOpenJson(openJson === q.id ? null : q.id)}>
                                        {openJson === q.id ? 'Hide' : 'Read'} the full manifest
                                    </button>
                                    {openJson === q.id && <pre className="scroll-light mt-2 max-h-80 overflow-auto rounded-xl bg-ink p-4 font-mono text-xs text-ink-foreground">{q.manifest}</pre>}
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>

                <Section title="Developers">
                    {publishers.length === 0 ? (
                        <EmptyState compact icon={PackageCheck} title="No developers yet" description="Requests appear here." />
                    ) : (
                        <ul className="divide-y">
                            {publishers.map((p) => (
                                <li key={p.id} className="flex flex-wrap items-start gap-3 py-3 first:pt-0 last:pb-0">
                                    <div className="min-w-0 flex-1">
                                        <p className="flex flex-wrap items-center gap-2 font-semibold">
                                            {p.name} <span className="font-mono text-xs font-normal text-muted-foreground">{p.slug}</span>
                                            <StatusBadge value={`pub_${p.status}`} label={tone[p.status][0]} tone={tone[p.status][1]} />
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {p.person} · {p.packages} package{p.packages === 1 ? '' : 's'}
                                            {p.website && (
                                                <>
                                                    {' · '}
                                                    <a href={p.website} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-0.5 underline">
                                                        website <ExternalLink className="size-3" aria-hidden="true" />
                                                    </a>
                                                </>
                                            )}
                                        </p>
                                        {p.about && <p className="mt-1 text-sm">{p.about}</p>}
                                    </div>
                                    {p.status !== 'active' ? (
                                        <Button size="sm" onClick={() => router.patch(publisherRoute.url(p.id), { status: 'active' }, { preserveScroll: true })}>
                                            <Check /> {p.status === 'pending' ? 'Approve' : 'Restore'}
                                        </Button>
                                    ) : (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={async () => (await confirmDialog({ title: `Suspend ${p.name}?`, description: 'Everything they published is hidden from the Store at once. Stores keep what they already use until you restore them.', confirm: 'Suspend', destructive: true })) && router.patch(publisherRoute.url(p.id), { status: 'suspended' }, { preserveScroll: true })}
                                        >
                                            <ShieldOff /> Suspend
                                        </Button>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>
            </PageContainer>
            {rejecting && <RejectDialog item={rejecting} onClose={() => setRejecting(null)} />}
        </>
    );
}

Packages.layout = { breadcrumbs: [{ title: 'Developers', href: '/developers' }, { title: 'Review', href: '/platform/packages' }] };
