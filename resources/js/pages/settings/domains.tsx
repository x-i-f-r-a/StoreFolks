import { Head, router, useForm } from '@inertiajs/react';
import { confirmDialog } from '@/components/admin/confirm';
import { AlertTriangle, Check, Copy, Globe, Loader2, RefreshCw, Trash2 } from 'lucide-react';

import { Field } from '@/components/admin/field';
import { Hint } from '@/components/admin/hint';
import { Section } from '@/components/admin/page-header';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useClipboard } from '@/hooks/use-clipboard';
import { formatDate } from '@/lib/format';
import { destroy, primary, store, verify } from '@/routes/settings/domains';

type DomainRow = {
    id: number;
    hostname: string;
    status: 'pending' | 'active';
    is_primary: boolean;
    last_error: string | null;
    last_checked_at: string | null;
    instructions: { type: string; name: string; value: string; note: string | null };
};

function CopyValue({ value }: { value: string }) {
    const [copied, copy] = useClipboard();

    return (
        <span className="inline-flex items-center gap-1">
            <code className="rounded bg-muted px-1.5 py-0.5 text-xs break-all">{value}</code>
            <Hint label={copied === value ? 'Copied' : 'Copy'}>
                <button type="button" aria-label={`Copy ${value}`} className="rounded p-1 text-muted-foreground outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring" onClick={() => copy(value)}>
                    {copied === value ? <Check className="size-3.5 text-success" /> : <Copy className="size-3.5" />}
                </button>
            </Hint>
        </span>
    );
}

function DomainCard({ d }: { d: DomainRow }) {
    const active = d.status === 'active';

    return (
        <li className="rounded-xl border p-4">
            <div className="flex flex-wrap items-center gap-2">
                <Globe className="size-4 text-muted-foreground" aria-hidden="true" />
                <span className="font-semibold break-all">{d.hostname}</span>
                {d.is_primary && <StatusBadge value="primary" label="Primary" tone="info" />}
                <StatusBadge value={active ? 'connected' : 'not_connected'} />
            </div>

            {!active && (
                <div className="mt-3 space-y-3 text-sm">
                    <p className="text-muted-foreground">Add this record where you bought your domain (GoDaddy, Namecheap, BigRock and so on):</p>
                    <dl className="grid gap-x-4 gap-y-2 rounded-lg bg-muted/50 p-3 sm:grid-cols-[auto_1fr]">
                        <dt className="text-muted-foreground">Type</dt>
                        <dd className="font-semibold">{d.instructions.type}</dd>
                        <dt className="text-muted-foreground">Name</dt>
                        <dd>
                            <CopyValue value={d.instructions.name} />
                        </dd>
                        <dt className="text-muted-foreground">Value</dt>
                        <dd>
                            <CopyValue value={d.instructions.value} />
                        </dd>
                    </dl>
                    {d.instructions.note && <p className="text-xs text-muted-foreground">{d.instructions.note}</p>}
                    {d.last_error && (
                        <p className="flex gap-2 rounded-lg bg-warning-soft p-3 text-foreground">
                            <AlertTriangle className="mt-0.5 size-4 shrink-0 text-warning" aria-hidden="true" />
                            <span>
                                {d.last_error}
                                {d.last_checked_at && <span className="block text-xs opacity-70">Checked {formatDate(d.last_checked_at, true)}</span>}
                            </span>
                        </p>
                    )}
                </div>
            )}

            <div className="mt-4 flex flex-wrap gap-2">
                {!active && (
                    <Button size="sm" onClick={() => router.post(verify.url(d.id), {}, { preserveScroll: true })}>
                        <RefreshCw /> Check connection
                    </Button>
                )}
                {active && !d.is_primary && (
                    <Button size="sm" variant="outline" onClick={() => router.post(primary.url(d.id), {}, { preserveScroll: true })}>
                        Make primary
                    </Button>
                )}
                <Button
                    size="sm"
                    variant="ghost"
                    onClick={async () => (await confirmDialog({ title: `Remove ${d.hostname}?`, description: 'Your store will stop loading on this address.', destructive: true, confirm: 'Remove' })) && router.delete(destroy.url(d.id), { preserveScroll: true })}
                >
                    <Trash2 /> Remove
                </Button>
            </div>
        </li>
    );
}

export default function Domains({ freeAddress, domains, serverReady }: { freeAddress: string; domains: DomainRow[]; serverReady: boolean }) {
    const form = useForm({ hostname: '' });

    return (
        <>
            <Head title="Domains" />
            <div className="space-y-6">
                <Section split title="Your store address" description="Always works, even with a custom domain.">
                    <div className="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm">
                        <Globe className="size-4 text-muted-foreground" />
                        <span className="font-medium break-all">{freeAddress}</span>
                    </div>
                </Section>

                <Section split title="Custom domains" description="Use your own domain, for example www.yourshop.com. HTTPS is set up for you automatically.">
                    {!serverReady && (
                        <p className="mb-4 rounded-lg bg-warning-soft p-3 text-sm text-foreground">
                            Custom domains are not switched on for this server yet. Set STORE_SERVER_IP first.
                        </p>
                    )}
                    {domains.length > 0 && (
                        <ul className="mb-5 grid gap-3">
                            {domains.map((d) => (
                                <DomainCard key={d.id} d={d} />
                            ))}
                        </ul>
                    )}
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post(store.url(), { preserveScroll: true, onSuccess: () => form.reset() });
                        }}
                        className="flex flex-col gap-3 sm:flex-row sm:items-start"
                    >
                        <Field htmlFor="hostname" error={form.errors.hostname} className="flex-1">
                            <Input
                                id="hostname"
                                aria-label="Domain"
                                placeholder="www.yourshop.com"
                                autoCapitalize="none"
                                autoCorrect="off"
                                spellCheck={false}
                                value={form.data.hostname}
                                onChange={(e) => form.setData('hostname', e.target.value)}
                            />
                        </Field>
                        <Button type="submit" disabled={!form.data.hostname.trim() || form.processing}>
                            {form.processing && <Loader2 className="animate-spin" />}
                            Add domain
                        </Button>
                    </form>
                </Section>
            </div>
        </>
    );
}
