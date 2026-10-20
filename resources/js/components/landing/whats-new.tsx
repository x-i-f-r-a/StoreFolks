import { Container, SectionHeading } from './section';

// Newest first. Only things that are built and working.
const updates = [
    { when: 'Oct 2026', title: 'Returns and replacements', body: 'Customers ask from their order page. You approve, receive the items, then refund or replace.' },
    { when: 'Oct 2026', title: 'Shiprocket and Delhivery', body: 'Book a courier from any order. The label, tracking number and delivery updates come back by themselves.' },
    { when: 'Oct 2026', title: 'Meta Pixel and Conversions API', body: 'Page views, add to cart, checkout and purchases, from the browser and from our server.' },
    { when: 'Oct 2026', title: 'Import from Shopify', body: 'Products, collections, customers and past orders, in one go.' },
    { when: 'Oct 2026', title: 'Smarter cash on delivery', body: 'Fees, order limits, areas, blocked numbers and a limit on waiting cash orders per phone.' },
    { when: 'Oct 2026', title: 'Reviews like the big marketplaces', body: 'Star breakdown, photos, verified purchases, helpful votes and filters.' },
    { when: 'Oct 2026', title: 'Themes from HTML and CSS', body: 'Designers can send in a zip and it becomes a theme with editable blocks.' },
];

export default function WhatsNew() {
    return (
        <section id="whats-new" className="scroll-mt-20 py-20 sm:py-28">
            <Container className="max-w-3xl">
                <SectionHeading eyebrow="What is new" title="We keep shipping" description="Recent additions, all live today." />
                <ol className="mt-10 divide-y rounded-3xl border bg-card">
                    {updates.map((u) => (
                        <li key={u.title} className="grid gap-1 p-5 sm:grid-cols-[6rem_1fr] sm:gap-6">
                            <time className="text-sm font-semibold text-muted-foreground">{u.when}</time>
                            <div>
                                <h3 className="font-bold">{u.title}</h3>
                                <p className="mt-1 text-sm leading-relaxed text-muted-foreground">{u.body}</p>
                            </div>
                        </li>
                    ))}
                </ol>
            </Container>
        </section>
    );
}
