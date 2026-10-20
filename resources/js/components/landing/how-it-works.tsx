import { Container, SectionHeading } from './section';

const steps = [
    { n: '01', title: 'Start free', body: 'Sign up, name your store and pick a theme. It is live on a free address in minutes, with 14 days to try everything.' },
    { n: '02', title: 'Add products and switch on apps', body: 'Add products by hand, or import from Shopify. Turn on Razorpay or Cashfree, cash on delivery and your courier from the Apps page.' },
    { n: '03', title: 'Launch on your domain', body: 'Connect your domain, share the link on Instagram and WhatsApp, and ship your first order from the dashboard.' },
];

export default function HowItWorks() {
    return (
        <section className="bg-ink py-20 text-ink-foreground sm:py-28">
            <Container>
                <SectionHeading inverted eyebrow="How it works" title="From idea to first order in three steps" />
                <ol className="mt-12 grid gap-4 md:grid-cols-3">
                    {steps.map((s) => (
                        <li key={s.n} className="relative rounded-3xl border border-white/10 bg-white/5 p-7">
                            <span className="text-5xl font-extrabold text-brand">{s.n}</span>
                            <h3 className="mt-4 text-xl font-bold">{s.title}</h3>
                            <p className="mt-2 text-sm leading-relaxed text-ink-foreground/70">{s.body}</p>
                        </li>
                    ))}
                </ol>
            </Container>
        </section>
    );
}
