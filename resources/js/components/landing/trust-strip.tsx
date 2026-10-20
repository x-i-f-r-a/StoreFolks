import { Container } from './section';

const items = [
    'Razorpay',
    'Cashfree',
    'UPI',
    'Cash on Delivery',
    'Delhivery',
    'Shiprocket',
    'GST invoices',
    'Meta Pixel + CAPI',
    'Product reviews',
    'Shopify import',
    'Custom domains',
];

export default function TrustStrip() {
    const loop = [...items, ...items];

    return (
        <section aria-label="Built for India" className="border-y bg-cream py-6">
            <Container>
                <p className="mb-4 text-center text-xs font-bold tracking-widest text-muted-foreground uppercase">
                    Everything Indian sellers actually use, built in
                </p>
            </Container>
            <div className="relative overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_10%,black_90%,transparent)]">
                <div className="flex w-max animate-marquee gap-3 motion-reduce:animate-none">
                    {loop.map((item, i) => (
                        <span
                            key={`${item}-${i}`}
                            aria-hidden={i >= items.length}
                            className="rounded-full border bg-background px-5 py-2 text-sm font-semibold whitespace-nowrap"
                        >
                            {item}
                        </span>
                    ))}
                </div>
            </div>
        </section>
    );
}
