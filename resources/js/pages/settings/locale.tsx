import { Head, useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';

import { Field } from '@/components/admin/field';
import { Section } from '@/components/admin/page-header';
import { SaveBar } from '@/components/admin/save-bar';
import { Select } from '@/components/admin/select';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';

type Props = {
    languages: { code: string; name: string }[];
    enabledLanguages: string[];
    currencies: { code: string; symbol: string }[];
    enabledCurrencies: { code: string; inr_per_unit: number }[];
};

type Row = { code: string; inr_per_unit: string };

export default function LocaleSettings({ languages, enabledLanguages, currencies, enabledCurrencies }: Props) {
    const form = useForm<{ languages: string[]; currencies: Row[] }>({
        languages: enabledLanguages,
        currencies: enabledCurrencies.map((c) => ({ code: c.code, inr_per_unit: String(c.inr_per_unit) })),
    });
    const errors = form.errors as Record<string, string>;
    const free = currencies.filter((c) => !form.data.currencies.some((r) => r.code === c.code));

    const toggle = (code: string, on: boolean) => form.setData('languages', on ? [...form.data.languages, code] : form.data.languages.filter((c) => c !== code));
    const setRow = (i: number, patch: Partial<Row>) =>
        form.setData(
            'currencies',
            form.data.currencies.map((r, n) => (n === i ? { ...r, ...patch } : r)),
        );

    return (
        <>
            <Head title="Language and currency" />
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    form.put('/settings/locale', { preserveScroll: true });
                }}
                className="space-y-6"
            >
                <Section split title="Languages" description="Shoppers get a language picker in your header. It changes the store's own wording: buttons, cart, checkout and account pages.">
                    <div className="grid gap-2 sm:grid-cols-2">
                        {languages.map((l) => (
                            <label key={l.code} className="flex items-center gap-3 rounded-xl border p-3 has-[:checked]:border-brand has-[:checked]:bg-brand-soft/40">
                                <Checkbox checked={l.code === 'en' || form.data.languages.includes(l.code)} disabled={l.code === 'en'} onCheckedChange={(v) => toggle(l.code, v === true)} />
                                <span className="text-sm font-medium">{l.name}</span>
                                {l.code === 'en' && <span className="ml-auto text-xs text-muted-foreground">Always on</span>}
                            </label>
                        ))}
                    </div>
                    <p className="mt-3 text-sm text-muted-foreground">
                        Product names, descriptions and the text you write in the editor stay as you wrote them. Translations of the store's wording are provided by us and may need a native speaker's review.
                    </p>
                </Section>

                <Section split title="Currencies" description="Show prices in other currencies. Orders are always charged in rupees; shoppers are told so at checkout.">
                    <div className="space-y-3">
                        {form.data.currencies.length === 0 && <p className="text-sm text-muted-foreground">Prices show in rupees only. Add a currency to give shoppers a choice.</p>}
                        {form.data.currencies.map((row, i) => {
                            const symbol = currencies.find((c) => c.code === row.code)?.symbol ?? '';

                            return (
                                <div key={i} className="flex flex-wrap items-end gap-3 rounded-xl border p-3">
                                    <Field label="Currency" className="w-40">
                                        <Select<string>
                                            value={row.code}
                                            onChange={(v) => v && setRow(i, { code: v })}
                                            options={[...currencies.filter((c) => c.code === row.code || free.some((f) => f.code === c.code))].map((c) => ({ value: c.code, label: `${c.symbol} ${c.code}` }))}
                                        />
                                    </Field>
                                    <Field label={`1 ${row.code} is worth (₹)`} className="w-48" error={errors[`currencies.${i}.inr_per_unit`]}>
                                        <Input type="number" inputMode="decimal" min="0" step="0.0001" value={row.inr_per_unit} onChange={(e) => setRow(i, { inr_per_unit: e.target.value })} />
                                    </Field>
                                    <p className="pb-2 text-sm text-muted-foreground">{Number(row.inr_per_unit) > 0 ? `A ₹1,000 product shows as ${symbol}${(1000 / Number(row.inr_per_unit)).toFixed(2)}` : 'Enter the rate'}</p>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        className="ml-auto"
                                        aria-label={`Remove ${row.code}`}
                                        onClick={() =>
                                            form.setData(
                                                'currencies',
                                                form.data.currencies.filter((_, n) => n !== i),
                                            )
                                        }
                                    >
                                        <Trash2 />
                                    </Button>
                                </div>
                            );
                        })}
                        {free.length > 0 && form.data.currencies.length < 7 && (
                            <Button type="button" variant="outline" onClick={() => form.setData('currencies', [...form.data.currencies, { code: free[0].code, inr_per_unit: '' }])}>
                                <Plus /> Add a currency
                            </Button>
                        )}
                        {errors.currencies && <p className="text-sm text-destructive">{errors.currencies}</p>}
                    </div>
                    <p className="mt-3 text-sm text-muted-foreground">Rates are set by you and are not updated automatically. Change them whenever the exchange rate moves.</p>
                </Section>

                <SaveBar dirty={form.isDirty} processing={form.processing} onDiscard={() => form.reset()} label="Save changes" />
            </form>
        </>
    );
}
