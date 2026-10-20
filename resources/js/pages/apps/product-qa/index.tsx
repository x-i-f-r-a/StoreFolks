import { Head, router, useForm } from '@inertiajs/react';
import { EyeOff, MessageCircleQuestion, Trash2 } from 'lucide-react';

import { EmptyState } from '@/components/admin/empty-state';
import { ListCard, ListToolbar } from '@/components/admin/list';
import { PageContainer, PageHeader } from '@/components/admin/page-header';
import { Pagination } from '@/components/admin/pagination';
import type { Paginated } from '@/components/admin/pagination';
import { FilterTabs } from '@/components/admin/search-filters';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';

type Question = { id: number; name: string; email: string | null; question: string; answer: string | null; status: string; date: string; product: { id: number; title: string } | null };

function Row({ q }: { q: Question }) {
    const form = useForm({ answer: q.answer ?? '' });

    return (
        <li className="grid gap-3 border-b px-4 py-4 last:border-b-0">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div className="min-w-0">
                    <p className="font-semibold">{q.question}</p>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {q.name}
                        {q.email ? ` · ${q.email}` : ''} · {new Date(q.date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })}
                        {q.product ? ` · on ${q.product.title}` : ''}
                    </p>
                </div>
                <div className="flex gap-1">
                    {q.status !== 'hidden' && (
                        <Button size="sm" variant="ghost" onClick={() => router.patch(`/questions/${q.id}/hide`, {}, { preserveScroll: true })}>
                            <EyeOff /> Hide
                        </Button>
                    )}
                    <Button size="sm" variant="ghost" aria-label="Delete question" onClick={() => confirm('Delete this question?') && router.delete(`/questions/${q.id}`, { preserveScroll: true })}>
                        <Trash2 />
                    </Button>
                </div>
            </div>
            <form
                className="grid gap-2"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.patch(`/questions/${q.id}/answer`, { preserveScroll: true });
                }}
            >
                <label htmlFor={`answer-${q.id}`} className="sr-only">
                    Your answer
                </label>
                <Textarea id={`answer-${q.id}`} rows={2} maxLength={1500} value={form.data.answer} onChange={(e) => form.setData('answer', e.target.value)} placeholder="Write your answer. Everyone who views the product will see it." />
                {form.errors.answer && <p className="text-sm text-destructive">{form.errors.answer}</p>}
                <div>
                    <Button type="submit" size="sm" disabled={form.processing || form.data.answer.trim().length < 2}>
                        {q.status === 'answered' ? 'Update answer' : 'Publish answer'}
                    </Button>
                </div>
            </form>
        </li>
    );
}

export default function ProductQa({ questions, status, counts }: { questions: Paginated<Question>; status: string; counts: Record<string, number> }) {
    return (
        <>
            <Head title="Questions" />
            <PageContainer>
                <PageHeader title="Product questions" description="Answer a question and it appears on that product's page. Unanswered and hidden questions never show on your store." />
                <ListCard>
                    <ListToolbar>
                        <FilterTabs
                            param="status"
                            current={status}
                            tabs={[
                                { value: 'pending', label: `Waiting (${counts.pending})` },
                                { value: 'answered', label: `Answered (${counts.answered})` },
                                { value: 'hidden', label: `Hidden (${counts.hidden})` },
                            ]}
                        />
                    </ListToolbar>
                    {questions.data.length === 0 ? (
                        <EmptyState icon={MessageCircleQuestion} title={status === 'pending' ? 'No questions waiting' : 'Nothing here'} description="Questions from shoppers on your product pages show up here." />
                    ) : (
                        <ul aria-label="Questions">
                            {questions.data.map((q) => (
                                <Row key={`${q.id}-${q.status}`} q={q} />
                            ))}
                        </ul>
                    )}
                </ListCard>
                <Pagination page={questions} />
            </PageContainer>
        </>
    );
}

ProductQa.layout = { breadcrumbs: [{ title: 'Questions', href: '/questions' }] };
