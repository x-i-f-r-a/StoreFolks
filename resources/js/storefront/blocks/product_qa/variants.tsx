import { useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, MessageCircleQuestion } from 'lucide-react';
import { useState } from 'react';

import { TextField } from '../../components/commerce';
import { Container, Heading } from '../../components/ui';
import { t } from '../../locale';
import { guard, rule } from '../../validation';
import type { BlockProps, SectionData } from '../../types';
import type { ProductQaProps } from './index';

type Item = { id: number; question: string; answer: string; name: string; date: string };
type Qa = { productSlug: string | null; items: Item[]; total: number };

const read = (data?: SectionData): Qa => (data as { qa?: Qa } | undefined)?.qa ?? { productSlug: null, items: [], total: 0 };

const day = (iso: string) => new Date(iso).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });

/** The form to ask a new question. A hidden field catches bots. */
function AskForm({ slug }: { slug: string }) {
    const form = useForm({ name: '', email: '', question: '', website: '' });
    const flash = (usePage().props as { flash?: { success?: string | null } }).flash;
    const [sent, setSent] = useState(false);

    if (sent && flash?.success) {
        return (
            <p role="status" className="flex items-start gap-2 rounded-sf bg-sf-subtle p-4 text-sm font-medium">
                <CheckCircle2 className="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {flash.success}
            </p>
        );
    }

    return (
        <form
            noValidate
            className="grid gap-4"
            onSubmit={(e) => {
                e.preventDefault();
                if (!guard(form, { question: [rule.required(), rule.min(8), rule.max(500)], name: [rule.required(), rule.min(2), rule.max(80)], email: [rule.email(), rule.max(255)] })) return;
                form.post(`/products/${slug}/questions`, {
                    preserveScroll: true,
                    onSuccess: () => {
                        setSent(true);
                        form.reset();
                    },
                });
            }}
        >
            <div className="grid gap-1.5">
                <label htmlFor="qa-question" className="text-[13px] font-semibold">
                    {t('Your question')}
                </label>
                <textarea
                    id="qa-question"
                    rows={3}
                    maxLength={500}
                    value={form.data.question}
                    onChange={(e) => form.setData('question', e.target.value)}
                    aria-invalid={!!form.errors.question}
                    className="w-full rounded-sf border border-current/20 bg-sf-surface px-3.5 py-3 text-base text-sf-ink outline-none hover:border-current/40 focus-visible:border-sf-ink focus-visible:ring-2 focus-visible:ring-sf-ink/15 aria-invalid:border-red-600"
                />
                {form.errors.question && (
                    <p role="alert" className="text-sm text-red-600">
                        {form.errors.question}
                    </p>
                )}
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
                <TextField label={t('Your name')} name="name" maxLength={80} autoComplete="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} error={form.errors.name} />
                <TextField
                    label={t('Email (optional)')}
                    name="email"
                    maxLength={255}
                    type="email"
                    autoComplete="email"
                    hint={t('Only to tell you when we answer. Never shown.')}
                    value={form.data.email}
                    onChange={(e) => form.setData('email', e.target.value)}
                    error={form.errors.email}
                />
            </div>
            <div aria-hidden="true" className="absolute -left-[9999px] h-0 w-0 overflow-hidden">
                <label>
                    Website
                    <input tabIndex={-1} autoComplete="off" value={form.data.website} onChange={(e) => form.setData('website', e.target.value)} />
                </label>
            </div>
            <div>
                <button type="submit" disabled={form.processing} className="sf-btn sf-btn-primary sf-btn-solid disabled:opacity-50">
                    {form.processing ? t('Sending...') : t('Ask a question')}
                </button>
            </div>
        </form>
    );
}

function Empty() {
    return (
        <p className="flex items-center gap-2 text-sm text-sf-muted">
            <MessageCircleQuestion className="size-4" aria-hidden="true" /> {t('No questions yet. Be the first to ask.')}
        </p>
    );
}

/** Questions as a plain list: the question in bold, the answer under it. */
export function List({ props, data }: BlockProps<ProductQaProps>) {
    const qa = read(data);

    if (!qa.productSlug) {
        return null;
    }

    return (
        <Container>
            <section id="questions" aria-label={props.heading || t('Questions and answers')} className="scroll-mt-24">
                <Heading level={2} className="!text-2xl">
                    {props.heading || t('Questions and answers')}
                </Heading>
                {props.text && <p className="mt-2 text-sf-muted">{props.text}</p>}
                <div className="mt-6 grid gap-8 lg:grid-cols-[1.4fr_1fr]">
                    <div>
                        {qa.items.length === 0 ? (
                            <Empty />
                        ) : (
                            <ul className="divide-y divide-current/10 border-y border-current/10">
                                {qa.items.map((i) => (
                                    <li key={i.id} className="py-5">
                                        <p className="flex gap-2 font-semibold">
                                            <span aria-hidden="true" className="text-sf-brand-text">
                                                Q
                                            </span>
                                            {i.question}
                                        </p>
                                        <p className="mt-2 flex gap-2 text-sf-muted">
                                            <span aria-hidden="true" className="font-semibold text-sf-ink">
                                                A
                                            </span>
                                            <span className="whitespace-pre-line">{i.answer}</span>
                                        </p>
                                        <p className="mt-2 pl-5 text-xs text-sf-muted">
                                            {i.name} · {day(i.date)}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {qa.total > qa.items.length && <p className="mt-3 text-sm text-sf-muted">{t('Showing the latest {n} of {total} questions.', { n: qa.items.length, total: qa.total })}</p>}
                    </div>
                    <div className="relative rounded-sf-lg border border-current/10 p-5">
                        <h3 className="mb-4 font-bold">{t('Ask a question')}</h3>
                        <AskForm slug={qa.productSlug} />
                    </div>
                </div>
            </section>
        </Container>
    );
}

/** Each question and answer in its own card, the ask form below. */
export function Cards({ props, data }: BlockProps<ProductQaProps>) {
    const qa = read(data);

    if (!qa.productSlug) {
        return null;
    }

    return (
        <Container>
            <section id="questions" aria-label={props.heading || t('Questions and answers')} className="scroll-mt-24">
                <Heading level={2} className="!text-2xl">
                    {props.heading || t('Questions and answers')}
                </Heading>
                {props.text && <p className="mt-2 text-sf-muted">{props.text}</p>}
                {qa.items.length === 0 ? (
                    <div className="mt-6">
                        <Empty />
                    </div>
                ) : (
                    <ul className="mt-6 grid gap-4 md:grid-cols-2">
                        {qa.items.map((i) => (
                            <li key={i.id} className="rounded-sf-lg border border-current/10 bg-sf-surface p-5 shadow-sm">
                                <p className="font-semibold">{i.question}</p>
                                <p className="mt-3 whitespace-pre-line text-sm text-sf-muted">{i.answer}</p>
                                <p className="mt-3 text-xs text-sf-muted">
                                    {i.name} · {day(i.date)}
                                </p>
                            </li>
                        ))}
                    </ul>
                )}
                <div className="mt-8 max-w-2xl rounded-sf-lg bg-sf-subtle p-5">
                    <h3 className="mb-4 font-bold">{t('Ask a question')}</h3>
                    <AskForm slug={qa.productSlug} />
                </div>
            </section>
        </Container>
    );
}

/** Each question is a row that opens to show the answer; the ask form sits underneath. The most compact layout. */
export function Accordion({ props, data }: BlockProps<ProductQaProps>) {
    const qa = read(data);

    if (!qa.productSlug) {
        return null;
    }

    return (
        <Container>
            <section id="questions" aria-label={props.heading || t('Questions and answers')} className="mx-auto max-w-3xl scroll-mt-24">
                <Heading level={2} className="!text-2xl">
                    {props.heading || t('Questions and answers')}
                </Heading>
                {props.text && <p className="mt-2 text-sf-muted">{props.text}</p>}
                {qa.items.length === 0 ? (
                    <div className="mt-6">
                        <Empty />
                    </div>
                ) : (
                    <div className="mt-6 border-t border-current/10">
                        {qa.items.map((i) => (
                            <details key={i.id} className="group border-b border-current/10 py-4">
                                <summary className="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold [&::-webkit-details-marker]:hidden">
                                    {i.question}
                                    <span aria-hidden="true" className="text-xl leading-none text-sf-muted transition-transform group-open:rotate-45">
                                        +
                                    </span>
                                </summary>
                                <p className="mt-3 whitespace-pre-line text-sf-muted">{i.answer}</p>
                                <p className="mt-2 text-xs text-sf-muted">
                                    {i.name} · {day(i.date)}
                                </p>
                            </details>
                        ))}
                    </div>
                )}
                <div className="relative mt-8 rounded-sf-lg border border-current/10 p-5">
                    <h3 className="mb-4 font-bold">{t('Ask a question')}</h3>
                    <AskForm slug={qa.productSlug} />
                </div>
            </section>
        </Container>
    );
}
