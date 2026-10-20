import { Head, Link, usePage } from '@inertiajs/react';
import { Download, Search } from 'lucide-react';
import { useMemo, useState } from 'react';

import { FinalCta, Footer } from '@/components/landing/cta-footer';
import Logo from '@/components/landing/logo';
import { Container } from '@/components/landing/section';
import { Button } from '@/components/ui/button';
import { docSections } from '@/lib/docs-content';
import type { DocBlock } from '@/lib/docs-content';
import { cn } from '@/lib/utils';
import { dashboard, login, register } from '@/routes';

function Block({ b }: { b: DocBlock }) {
    if ('p' in b) return <p className="leading-relaxed">{b.p}</p>;

    if ('steps' in b) {
        return (
            <ol className="list-decimal space-y-2 pl-5 leading-relaxed marker:font-semibold">
                {b.steps.map((s) => (
                    <li key={s}>{s}</li>
                ))}
            </ol>
        );
    }

    if ('list' in b) {
        return (
            <ul className="list-disc space-y-2 pl-5 leading-relaxed">
                {b.list.map((s) => (
                    <li key={s}>{s}</li>
                ))}
            </ul>
        );
    }

    if ('note' in b) return <p className="rounded-xl border-l-4 border-brand bg-brand-soft/50 px-4 py-3 text-sm leading-relaxed">{b.note}</p>;

    return (
        <div className="overflow-x-auto rounded-xl border">
            <table className="w-full min-w-[28rem] text-sm">
                <thead className="bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                    <tr>
                        {b.table.head.map((h) => (
                            <th key={h} scope="col" className="p-3">
                                {h}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {b.table.rows.map((row) => (
                        <tr key={row[0]} className="border-t align-top">
                            <th scope="row" className="w-1/3 p-3 text-left font-semibold">
                                {row[0]}
                            </th>
                            <td className="p-3 text-muted-foreground">{row[1]}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

const text = (blocks: DocBlock[]) =>
    blocks
        .map((b) => ('p' in b ? b.p : 'steps' in b ? b.steps.join(' ') : 'list' in b ? b.list.join(' ') : 'note' in b ? b.note : [...b.table.head, ...b.table.rows.flat()].join(' ')))
        .join(' ')
        .toLowerCase();

/** The help centre for shop owners. The articles are plain data in lib/docs-content.ts. */
export default function Docs() {
    const { auth } = usePage().props;
    const [query, setQuery] = useState('');
    const q = query.trim().toLowerCase();

    const sections = useMemo(() => docSections.map((s) => ({ ...s, articles: q ? s.articles.filter((a) => a.title.toLowerCase().includes(q) || text(a.blocks).includes(q)) : s.articles })).filter((s) => s.articles.length > 0), [q]);

    return (
        <>
            <Head title="Help centre">
                <meta name="description" content="Step-by-step guides for running your online store: products, orders, payments, shipping, design, apps, domains and billing." />
            </Head>
            <div className="min-h-screen overflow-x-clip bg-background text-foreground">
                <header className="sticky top-0 z-40 border-b bg-background/85 backdrop-blur-lg">
                    <Container className="flex h-16 items-center justify-between gap-4">
                        <div className="flex items-center gap-4">
                            <Link href="/" aria-label="Home">
                                <Logo />
                            </Link>
                            <span className="hidden text-sm font-semibold text-muted-foreground sm:inline">Help centre</span>
                        </div>
                        <div className="flex items-center gap-2">
                            {auth.user ? (
                                <Button asChild size="sm">
                                    <Link href={dashboard()}>Dashboard</Link>
                                </Button>
                            ) : (
                                <>
                                    <Button asChild variant="ghost" size="sm">
                                        <Link href={login()}>Log in</Link>
                                    </Button>
                                    <Button asChild size="sm">
                                        <Link href={register()}>Start free</Link>
                                    </Button>
                                </>
                            )}
                        </div>
                    </Container>
                </header>

                <main>
                    <section className="border-b bg-muted/30 py-12 sm:py-16">
                        <Container className="max-w-3xl text-center">
                            <h1 className="text-3xl font-extrabold tracking-tight sm:text-4xl">How can we help?</h1>
                            <p className="mt-3 text-muted-foreground">Step-by-step guides for running your store. Search, or pick a topic.</p>
                            <div className="relative mx-auto mt-6 max-w-xl">
                                <Search className="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                                <input
                                    type="search"
                                    aria-label="Search the help centre"
                                    placeholder="Search, for example refund, Razorpay, domain"
                                    value={query}
                                    onChange={(e) => setQuery(e.target.value)}
                                    className="h-12 w-full rounded-full border bg-background pr-4 pl-11 text-base outline-none focus-visible:ring-2 focus-visible:ring-brand/40"
                                />
                            </div>
                        </Container>
                    </section>

                    <Container className="grid gap-10 py-10 lg:grid-cols-[14rem_1fr]">
                        <nav aria-label="Topics" className="lg:sticky lg:top-24 lg:self-start">
                            <ul className="flex gap-2 overflow-x-auto pb-2 lg:block lg:space-y-1 lg:overflow-visible lg:pb-0">
                                {docSections.map((s) => (
                                    <li key={s.id} className="shrink-0">
                                        <a
                                            href={`#${s.id}`}
                                            className={cn(
                                                'block rounded-full px-3 py-1.5 text-sm font-medium whitespace-nowrap text-muted-foreground hover:bg-accent hover:text-foreground lg:rounded-lg',
                                                !sections.some((x) => x.id === s.id) && 'opacity-40',
                                            )}
                                        >
                                            {s.title}
                                        </a>
                                    </li>
                                ))}
                                <li className="shrink-0">
                                    <Link href="/developers/docs" className="block rounded-full px-3 py-1.5 text-sm font-medium whitespace-nowrap text-muted-foreground hover:bg-accent hover:text-foreground lg:rounded-lg">
                                        For developers
                                    </Link>
                                </li>
                            </ul>
                        </nav>

                        <div className="min-w-0 max-w-3xl space-y-14">
                            {sections.length === 0 && <p className="rounded-xl border p-6 text-center text-muted-foreground">Nothing matches &quot;{query}&quot;. Try a shorter word, like &quot;order&quot; or &quot;payment&quot;.</p>}

                            {sections.map((s) => (
                                <section key={s.id} id={s.id} className="scroll-mt-24">
                                    <h2 className="text-2xl font-extrabold tracking-tight">{s.title}</h2>
                                    <p className="mt-1 text-muted-foreground">{s.summary}</p>
                                    <div className="mt-6 space-y-8">
                                        {s.articles.map((a) => (
                                            <article key={a.id} id={`${s.id}-${a.id}`} className="scroll-mt-24 space-y-3 text-[15px]">
                                                <h3 className="text-lg font-bold">{a.title}</h3>
                                                {a.blocks.map((b, i) => (
                                                    <Block key={i} b={b} />
                                                ))}
                                            </article>
                                        ))}
                                    </div>
                                </section>
                            ))}

                            <section className="rounded-2xl border bg-muted/30 p-6">
                                <h2 className="text-lg font-bold">Build themes and blocks for other stores</h2>
                                <p className="mt-2 text-sm text-muted-foreground">Designers can make themes from plain HTML and CSS and blocks from one JSON file. The guide covers every field, every rule and what the checker looks for.</p>
                                <div className="mt-4 flex flex-wrap gap-2">
                                    <Button asChild size="sm">
                                        <Link href="/developers/docs">Developer documentation</Link>
                                    </Button>
                                    <Button asChild size="sm" variant="outline">
                                        <a href="/developer-samples/sample-theme.zip" download>
                                            <Download /> Sample theme
                                        </a>
                                    </Button>
                                    <Button asChild size="sm" variant="outline">
                                        <a href="/developer-samples/sample-block.zip" download>
                                            <Download /> Sample block
                                        </a>
                                    </Button>
                                </div>
                            </section>
                        </div>
                    </Container>
                </main>

                <FinalCta />
                <Footer />
            </div>
        </>
    );
}
