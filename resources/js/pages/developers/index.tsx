import { Head, Link, router, useForm } from '@inertiajs/react';
import { BookOpen, CircleAlert, CircleCheck, Clock, Code2, LayoutPanelTop, Palette, RotateCcw, Send, Trash2 } from 'lucide-react';
import { useState } from 'react';

import { confirmDialog } from '@/components/admin/confirm';
import { Field } from '@/components/admin/field';
import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';
import { StatusBadge } from '@/components/admin/status-badge';
import type { StatusTone } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatDate } from '@/lib/format';
import { destroy, request, submit, withdraw } from '@/routes/developers';

type Version = { id: number; version: string; status: string; notes: string | null; date: string };
type Pkg = { id: number; uid: string; kind: 'theme' | 'block'; name: string; status: string; latest: string | null; versions: Version[] };
type Props = {
    publisher: { name: string; slug: string; status: 'pending' | 'active' | 'suspended'; website: string | null; about: string | null } | null;
    packages: Pkg[];
    isAdmin: boolean;
    maxUploadMb: number;
    import: Import | null;
};

const versionBadge: Record<string, [string, StatusTone]> = {
    in_review: ['Waiting for review', 'warning'],
    published: ['Live in the Store', 'success'],
    rejected: ['Needs changes', 'danger'],
    withdrawn: ['Withdrawn', 'neutral'],
};

function RequestForm() {
    const form = useForm({ name: '', slug: '', website: '', about: '' });

    return (
        <Section title="Become a developer" description="Build themes and blocks that every StoreFolks merchant can add in a click. Tell us a little about you and we will email you when you are approved.">
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post(request.url(), { preserveScroll: true });
                }}
                className="grid max-w-xl gap-4"
            >
                <Field label="Your name or studio" htmlFor="d-name" required error={form.errors.name}>
                    <Input id="d-name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                </Field>
                <Field label="Short name for your packages" htmlFor="d-slug" required error={form.errors.slug} hint={`Used in package ids, like ${form.data.slug || 'acme'}/linen-theme. Lowercase letters, numbers and dashes.`}>
                    <Input id="d-slug" value={form.data.slug} onChange={(e) => form.setData('slug', e.target.value.toLowerCase().replace(/[^a-z0-9-]/g, ''))} />
                </Field>
                <Field label="Website (optional)" htmlFor="d-web" error={form.errors.website}>
                    <Input id="d-web" type="url" value={form.data.website} onChange={(e) => form.setData('website', e.target.value)} placeholder="https://" />
                </Field>
                <Field label="What would you like to build?" htmlFor="d-about" required error={form.errors.about}>
                    <Textarea id="d-about" rows={3} value={form.data.about} onChange={(e) => form.setData('about', e.target.value)} />
                </Field>
                <div>
                    <Button type="submit" disabled={form.processing}>
                        <Send /> Send request
                    </Button>
                </div>
            </form>
        </Section>
    );
}

type Import = { name: string; version: string; kind: string; zip: boolean; blocks: number; files: number; warnings: string[] };

/** What happened to the last upload, step by step, so a zip never looks like it vanished. */
function ImportReport({ report }: { report: Import }) {
    const steps = report.zip
        ? ['Zip received and unpacked safely', 'theme.json read', `${report.blocks} block${report.blocks === 1 ? '' : 's'} built from block.html and block.css`, `${report.files} picture and font file${report.files === 1 ? '' : 's'} stored`, 'Automatic checks passed', 'Sent to the StoreFolks team for review']
        : ['Manifest read', 'Automatic checks passed', 'Sent to the StoreFolks team for review'];

    return (
        <div role="status" className="rounded-xl bg-success-soft p-4 text-sm">
            <p className="mb-2 flex items-center gap-2 font-semibold text-success">
                <CircleCheck className="size-4" aria-hidden="true" /> {report.name} v{report.version} is waiting for review
            </p>
            <ol className="space-y-1">
                {steps.map((step) => (
                    <li key={step} className="flex items-center gap-2">
                        <CircleCheck className="size-3.5 shrink-0 text-success" aria-hidden="true" /> {step}
                    </li>
                ))}
            </ol>
            {report.warnings.length > 0 && (
                <div className="mt-3 rounded-lg bg-warning-soft p-3">
                    <p className="mb-1 font-semibold text-warning">Left out or changed ({report.warnings.length})</p>
                    <ul className="list-disc space-y-0.5 pl-5">
                        {report.warnings.map((w) => (
                            <li key={w}>{w}</li>
                        ))}
                    </ul>
                </div>
            )}
        </div>
    );
}

function SubmitForm({ maxUploadMb, report }: { maxUploadMb: number; report: Import | null }) {
    const form = useForm<{ manifest: string; file: File | null }>({ manifest: '', file: null });
    const [fileKey, setFileKey] = useState(0);
    const errors = form.errors as Record<string, string | string[]>;
    const list = [errors.manifest, errors.file].flat().filter((m): m is string => typeof m === 'string' && m !== '');
    const tooBig = !!form.data.file && form.data.file.size > maxUploadMb * 1_048_576;
    const isZip = !!form.data.file && form.data.file.name.toLowerCase().endsWith('.zip');

    return (
        <Section title="Send in a theme or block" description="Paste your manifest, upload the .json file, or upload a theme .zip. We check it straight away and list everything to fix. Once it passes, the StoreFolks team reviews it before it goes live.">
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post(submit.url(), {
                        forceFormData: true,
                        preserveScroll: true,
                        onSuccess: () => {
                            form.reset();
                            setFileKey((k) => k + 1);
                        },
                    });
                }}
                className="grid gap-4"
            >
                <Field label="Manifest (JSON)" htmlFor="m-json">
                    <Textarea id="m-json" rows={10} className="font-mono text-xs" spellCheck={false} value={form.data.manifest} onChange={(e) => form.setData('manifest', e.target.value)} placeholder='{ "id": "you/your-block", "kind": "block", ... }' />
                </Field>
                <Field label="Or upload a .json file, or a theme .zip" htmlFor="m-file" hint={`A theme zip holds theme.json, blocks/ (block.html, block.css, block.json), assets/ and an optional theme.css. No scripts: they are ignored. Up to ${maxUploadMb} MB here.`}>
                    <input key={fileKey} id="m-file" type="file" accept=".json,.zip,application/json,application/zip" onChange={(e) => form.setData('file', e.target.files?.[0] ?? null)} className="block w-full cursor-pointer rounded-md border border-input bg-background text-sm file:mr-3 file:cursor-pointer file:border-0 file:bg-muted file:px-3 file:py-2 file:text-sm file:font-medium" />
                </Field>
                {tooBig && (
                    <p role="alert" className="rounded-lg bg-warning-soft p-3 text-sm text-warning">
                        This file is {(form.data.file!.size / 1_048_576).toFixed(1)} MB and this server accepts up to {maxUploadMb} MB. Remove unused pictures and duplicate font files from the zip, or raise upload_max_filesize and post_max_size in PHP.
                    </p>
                )}
                {form.processing && (
                    <div role="status" aria-live="polite" className="rounded-lg bg-muted p-3 text-sm">
                        <p className="font-medium">
                            {form.progress && (form.progress.percentage ?? 0) < 100 ? `Uploading… ${form.progress.percentage ?? 0}%` : isZip ? 'Unpacking the zip, building the blocks and checking everything…' : 'Checking…'}
                        </p>
                        {form.progress && (
                            <div className="mt-2 h-1.5 overflow-hidden rounded-full bg-border" aria-hidden="true">
                                <div className="h-full bg-primary transition-[width]" style={{ width: `${form.progress.percentage ?? 0}%` }} />
                            </div>
                        )}
                    </div>
                )}
                {list.length > 0 && (
                    <div role="alert" className="rounded-xl bg-destructive-soft p-4 text-sm">
                        <p className="mb-2 flex items-center gap-2 font-semibold text-destructive">
                            <CircleAlert className="size-4" aria-hidden="true" /> {list.length} thing{list.length === 1 ? '' : 's'} to fix
                        </p>
                        <ul className="list-disc space-y-1 pl-5">
                            {list.map((m) => (
                                <li key={m}>{m}</li>
                            ))}
                        </ul>
                    </div>
                )}
                {report && !form.processing && list.length === 0 && <ImportReport report={report} />}
                <div>
                    <Button type="submit" disabled={form.processing || tooBig || (!form.data.manifest.trim() && !form.data.file)}>
                        <Send /> Check and send for review
                    </Button>
                </div>
            </form>
        </Section>
    );
}

function PackageRow({ pkg }: { pkg: Pkg }) {
    const [open, setOpen] = useState(false);
    const Icon = pkg.kind === 'theme' ? Palette : LayoutPanelTop;

    return (
        <li className="px-1 py-3">
            <div className="flex flex-wrap items-center gap-3">
                <span className="flex size-9 items-center justify-center rounded-lg bg-muted shadow-hairline">
                    <Icon className="size-4" aria-hidden="true" />
                </span>
                <div className="min-w-0 flex-1">
                    <p className="font-semibold">{pkg.name}</p>
                    <p className="font-mono text-xs text-muted-foreground">
                        {pkg.uid} · {pkg.kind}
                        {pkg.latest && ` · live v${pkg.latest}`}
                    </p>
                </div>
                <Button variant="ghost" size="sm" onClick={() => setOpen(!open)} aria-expanded={open}>
                    {pkg.versions.length} version{pkg.versions.length === 1 ? '' : 's'}
                </Button>
                <Button
                    variant="ghost"
                    size="sm"
                    aria-label={`Delete ${pkg.name}`}
                    onClick={async () => (await confirmDialog({ title: `Delete ${pkg.name}?`, description: 'This removes every version, its blocks and its files. It cannot be undone. A theme that a store is using cannot be deleted; withdraw it instead.', confirm: 'Delete', destructive: true })) && router.delete(destroy.url(pkg.id), { preserveScroll: true })}
                >
                    <Trash2 /> Delete
                </Button>
            </div>
            {open && (
                <ul className="mt-2 ml-12 divide-y rounded-xl border">
                    {pkg.versions.map((v) => (
                        <li key={v.id} className="flex flex-wrap items-center gap-3 p-3 text-sm">
                            <span className="font-mono">v{v.version}</span>
                            <StatusBadge value={`ver_${v.status}`} label={versionBadge[v.status]?.[0] ?? v.status} tone={versionBadge[v.status]?.[1] ?? 'neutral'} />
                            <span className="text-xs text-muted-foreground">{formatDate(v.date)}</span>
                            {v.notes && <p className="w-full rounded-lg bg-destructive-soft p-2.5 text-sm">{v.notes}</p>}
                            {(v.status === 'published' || v.status === 'in_review') && (
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    className="ml-auto"
                                    onClick={async () => (await confirmDialog({ title: `Withdraw v${v.version}?`, description: 'Stores that already use it keep it. No one new will be able to add it.', confirm: 'Withdraw', destructive: true })) && router.delete(withdraw.url(v.id), { preserveScroll: true })}
                                >
                                    <RotateCcw /> Withdraw
                                </Button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </li>
    );
}

export default function Developers({ publisher, packages, isAdmin, maxUploadMb, import: report }: Props) {
    return (
        <>
            <Head title="Developers" />
            <PageContainer narrow>
                <PageHeader
                    title="Developers"
                    description="Build themes and blocks for the StoreFolks Store."
                    actions={
                        <>
                            {isAdmin && (
                                <Button asChild variant="outline">
                                    <Link href="/platform/packages">Review queue</Link>
                                </Button>
                            )}
                            <Button asChild variant="outline">
                                <Link href="/developers/docs">
                                    <BookOpen /> Documentation
                                </Link>
                            </Button>
                        </>
                    }
                />

                {!publisher ? (
                    <RequestForm />
                ) : publisher.status === 'pending' ? (
                    <Section>
                        <p className="flex items-start gap-3 text-sm">
                            <Clock className="mt-0.5 size-5 shrink-0 text-warning" aria-hidden="true" />
                            <span>
                                <strong className="block">Your request is with the team</strong>
                                You asked to publish as <span className="font-mono">{publisher.slug}</span>. We will email you as soon as it is approved. In the meantime the documentation shows how to build a package.
                            </span>
                        </p>
                    </Section>
                ) : publisher.status === 'suspended' ? (
                    <Section>
                        <p className="flex items-start gap-3 text-sm">
                            <CircleAlert className="mt-0.5 size-5 shrink-0 text-destructive" aria-hidden="true" />
                            <span>
                                <strong className="block">Your developer account is suspended</strong>
                                Your packages are hidden from the Store. Reply to our email if you think this is a mistake.
                            </span>
                        </p>
                    </Section>
                ) : (
                    <>
                        <Section>
                            <p className="flex items-center gap-2 text-sm">
                                <CircleCheck className="size-5 text-success" aria-hidden="true" />
                                Publishing as <strong>{publisher.name}</strong> <span className="font-mono text-muted-foreground">({publisher.slug})</span>
                            </p>
                        </Section>
                        <SubmitForm maxUploadMb={maxUploadMb} report={report} />
                        <Section title="Your packages">
                            {packages.length === 0 ? (
                                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <Code2 className="size-4" aria-hidden="true" /> Nothing sent in yet.
                                </p>
                            ) : (
                                <ul className="-mx-1 divide-y">
                                    {packages.map((p) => (
                                        <PackageRow key={p.id} pkg={p} />
                                    ))}
                                </ul>
                            )}
                        </Section>
                    </>
                )}
            </PageContainer>
        </>
    );
}

Developers.layout = { breadcrumbs: [{ title: 'Developers', href: '/developers' }] };
