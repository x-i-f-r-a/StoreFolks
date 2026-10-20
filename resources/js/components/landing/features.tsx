import { Blocks, CreditCard, FileText, Globe, Megaphone, PackageSearch, ShieldCheck, Star, Truck } from 'lucide-react';

import { Container, SectionHeading } from './section';

const features = [
    {
        icon: Blocks,
        title: 'A builder you can actually use',
        body: 'Click any section on your page and change its words, pictures and layout. Every block comes in several looks, and designers can ship full themes made from plain HTML and CSS.',
    },
    {
        icon: CreditCard,
        title: 'Payments that go straight to you',
        body: 'Connect your own Razorpay or Cashfree account and take UPI, cards and netbanking. The money never passes through us, and there is no commission.',
    },
    {
        icon: ShieldCheck,
        title: 'Cash on delivery without the losses',
        body: 'Set a fee, order limits, areas and blocked numbers, cap unpaid orders per phone, and keep risky products prepaid. Delivered cash orders are marked paid for you.',
    },
    {
        icon: Truck,
        title: 'Ship from the order',
        body: 'Book Shiprocket or Delhivery from the order page. You get the label and tracking number, the customer gets an email, and delivery updates itself.',
    },
    {
        icon: FileText,
        title: 'GST invoices, automatic',
        body: 'Invoices with the right CGST, SGST or IGST split for every order, ready to print or send.',
    },
    {
        icon: Megaphone,
        title: 'Ads that can see your sales',
        body: 'Meta Pixel plus the Conversions API, so Facebook and Instagram ads count purchases even when browsers block tracking.',
    },
    {
        icon: Star,
        title: 'Reviews that sell',
        body: 'Amazon-style ratings with photos, verified-purchase labels and your replies. Review requests go out by email after delivery.',
    },
    {
        icon: PackageSearch,
        title: 'Moving from Shopify?',
        body: 'Bring your products, collections, customers and past orders across with one connection. Run it again any time; it only adds what is missing.',
    },
    {
        icon: Globe,
        title: 'Your domain, your brand',
        body: 'Use your own domain with a simple CNAME. Your storefront carries no platform branding, ever.',
    },
];

export default function Features() {
    return (
        <section id="features" className="scroll-mt-20 py-20 sm:py-28">
            <Container>
                <SectionHeading eyebrow="Features" title="What you need to sell in India, already built" description="No plugin hunting. Payments, shipping, COD, GST and ad tracking are part of the store." />
                <div className="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {features.map((f) => (
                        <div key={f.title} className="group rounded-3xl border bg-card p-6 transition-all hover:-translate-y-1 hover:shadow-lg">
                            <span className="flex size-11 items-center justify-center rounded-2xl bg-brand-soft text-brand transition-colors group-hover:bg-brand group-hover:text-brand-foreground">
                                <f.icon className="size-5" />
                            </span>
                            <h3 className="mt-5 text-lg font-bold">{f.title}</h3>
                            <p className="mt-2 text-sm leading-relaxed text-muted-foreground">{f.body}</p>
                        </div>
                    ))}
                </div>
            </Container>
        </section>
    );
}
