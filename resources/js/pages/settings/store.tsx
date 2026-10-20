import { Head, useForm } from '@inertiajs/react';

import { Field } from '@/components/admin/field';
import { Section } from '@/components/admin/page-header';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { update } from '@/routes/settings/store';
import { SaveBar } from '@/components/admin/save-bar';
import { Select } from '@/components/admin/select';

type Props = {
    details: {
        name: string;
        phone: string | null;
        legal_name: string | null;
        gstin: string | null;
        address_line: string | null;
        city: string | null;
        state: string | null;
        pincode: string | null;
    };
    preferences: {
        prices_include_tax: boolean;
        default_gst_rate: number;
        invoice_prefix: string;
        order_notification_email: string | null;
        low_stock_threshold: number;
    };
    states: string[];
    gstRates: number[];
    domain: string;
    search: { home_title: string; home_description: string; google_site_verification: string };
};

export default function StoreSettings({ details, preferences, states, gstRates, domain, search }: Props) {
    const form = useForm({
        name: details.name,
        phone: details.phone ?? '',
        legal_name: details.legal_name ?? '',
        gstin: details.gstin ?? '',
        address_line: details.address_line ?? '',
        city: details.city ?? '',
        state: details.state ?? '',
        pincode: details.pincode ?? '',
        prices_include_tax: preferences.prices_include_tax,
        default_gst_rate: preferences.default_gst_rate,
        invoice_prefix: preferences.invoice_prefix ?? '',
        order_notification_email: preferences.order_notification_email ?? '',
        low_stock_threshold: preferences.low_stock_threshold,
        home_title: search.home_title,
        home_description: search.home_description,
        google_site_verification: search.google_site_verification,
    });
    const { data, setData, errors } = form;

    return (
        <>
            <Head title="Store settings" />
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.patch(update.url(), { preserveScroll: true });
                }}
                className="space-y-6"
            >
                <Section split title="Store details" description="The basics customers and invoices show.">
                    <div className="grid gap-4">
                        <Field label="Store name" htmlFor="name" required error={errors.name}>
                            <Input id="name" value={data.name} onChange={(e) => setData('name', e.target.value)} />
                        </Field>
                        <Field label="Store address" htmlFor="domain" hint="Change how your store is reached under Domains.">
                            <Input id="domain" value={domain} readOnly disabled />
                        </Field>
                        <Field label="Mobile number" htmlFor="phone" error={errors.phone}>
                            <Input id="phone" type="tel" inputMode="numeric" maxLength={10} value={data.phone} onChange={(e) => setData('phone', e.target.value.replace(/\D/g, ''))} />
                        </Field>
                    </div>
                </Section>

                <Section split title="Business and GST" description="Shown on invoices. The state decides CGST/SGST vs IGST.">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Legal business name" htmlFor="legal" className="sm:col-span-2" error={errors.legal_name}>
                            <Input id="legal" value={data.legal_name} onChange={(e) => setData('legal_name', e.target.value)} />
                        </Field>
                        <Field label="GSTIN" htmlFor="gstin" className="sm:col-span-2" error={errors.gstin}>
                            <Input id="gstin" className="uppercase" maxLength={15} value={data.gstin} onChange={(e) => setData('gstin', e.target.value.toUpperCase())} />
                        </Field>
                        <Field label="Address" htmlFor="address" className="sm:col-span-2" error={errors.address_line}>
                            <Input id="address" value={data.address_line} onChange={(e) => setData('address_line', e.target.value)} />
                        </Field>
                        <Field label="City" htmlFor="city" error={errors.city}>
                            <Input id="city" value={data.city} onChange={(e) => setData('city', e.target.value)} />
                        </Field>
                        <Field label="PIN code" htmlFor="pin" error={errors.pincode}>
                            <Input id="pin" inputMode="numeric" maxLength={6} value={data.pincode} onChange={(e) => setData('pincode', e.target.value.replace(/\D/g, ''))} />
                        </Field>
                        <Field label="State" htmlFor="state" className="sm:col-span-2" error={errors.state}>
                            <Select id="state" placeholder="Select state" options={states.map((s) => ({ value: s, label: s }))} value={data.state || null} onChange={(v) => setData('state', v ?? '')} clearable />
                        </Field>
                    </div>
                </Section>

                <Section split title="Taxes and invoices" description="How prices and invoice numbers are worked out.">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <label className="flex items-center gap-2 text-sm sm:col-span-2">
                            <Checkbox checked={data.prices_include_tax} onCheckedChange={(c) => setData('prices_include_tax', c === true)} />
                            Product prices already include GST
                        </label>
                        <Field label="Default GST rate for new products" htmlFor="rate" error={errors.default_gst_rate}>
                            <Select id="rate" options={gstRates.map((r) => ({ value: r, label: `${r}%` }))} value={data.default_gst_rate} onChange={(v) => v !== null && setData('default_gst_rate', Number(v))} />
                        </Field>
                        <Field label="Invoice prefix" htmlFor="prefix" error={errors.invoice_prefix} hint="Example: INV-1001">
                            <Input id="prefix" maxLength={10} value={data.invoice_prefix} onChange={(e) => setData('invoice_prefix', e.target.value)} />
                        </Field>
                    </div>
                </Section>

                <Section split title="Notifications and inventory" description="Where order alerts go and when stock counts as low.">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Order notification email" htmlFor="email" error={errors.order_notification_email}>
                            <Input id="email" type="email" value={data.order_notification_email} onChange={(e) => setData('order_notification_email', e.target.value)} />
                        </Field>
                        <Field label="Low stock threshold" htmlFor="low" error={errors.low_stock_threshold}>
                            <Input id="low" type="number" min={0} value={data.low_stock_threshold} onChange={(e) => setData('low_stock_threshold', Number(e.target.value))} />
                        </Field>
                    </div>
                </Section>

                <Section split title="Search engines" description="How your store appears on Google and when its link is shared on WhatsApp or Instagram.">
                    <div className="grid gap-4">
                        <div className="rounded-xl bg-muted/50 p-4" aria-label="Search result preview">
                            <p className="truncate text-xs text-muted-foreground">{domain}</p>
                            <p className="truncate text-base font-medium text-info">{data.home_title || data.name}</p>
                            <p className="mt-0.5 line-clamp-2 text-sm text-muted-foreground">{data.home_description || 'Add a short description of what you sell. Google shows it under your store name.'}</p>
                        </div>
                        <Field label="Homepage title" htmlFor="home_title" error={errors.home_title} hint={`${(data.home_title || data.name).length} of about 60 characters. Leave empty to use your store name.`}>
                            <Input id="home_title" maxLength={70} value={data.home_title} onChange={(e) => setData('home_title', e.target.value)} placeholder={data.name} />
                        </Field>
                        <Field label="Homepage description" htmlFor="home_description" error={errors.home_description} hint={`${data.home_description.length} of about 160 characters.`}>
                            <Textarea id="home_description" rows={3} maxLength={320} value={data.home_description} onChange={(e) => setData('home_description', e.target.value)} />
                        </Field>
                        <Field
                            label="Google Search Console verification"
                            htmlFor="gsv"
                            error={errors.google_site_verification}
                            hint="In Search Console choose the HTML tag method and paste the code or the whole tag. Your sitemap is at /sitemap.xml."
                        >
                            <Input id="gsv" className="font-mono text-xs" value={data.google_site_verification} onChange={(e) => setData('google_site_verification', e.target.value)} placeholder='<meta name="google-site-verification" content="...">' />
                        </Field>
                    </div>
                </Section>

                <SaveBar dirty={form.isDirty} processing={form.processing} onDiscard={() => form.reset()} label="Save changes" />
            </form>
        </>
    );
}
