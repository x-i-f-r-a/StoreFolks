import { BadgePercent, CreditCard, FileText, Megaphone, PackageSearch, Palette, Star, Truck, Wallet } from 'lucide-react';

import { Container, SectionHeading } from './section';

const apps = [
    { icon: CreditCard, name: 'Razorpay', body: 'Your own keys. Payments go straight to your account.', tag: 'Payments' },
    { icon: Wallet, name: 'Cashfree', body: 'Your own keys, with refunds from the order screen.', tag: 'Payments' },
    { icon: BadgePercent, name: 'Cash on delivery', body: 'Fee, limits, areas, blocked numbers and repeat-order limits.', tag: 'Payments' },
    { icon: Truck, name: 'Shiprocket', body: 'Book couriers, print labels and track deliveries.', tag: 'Shipping' },
    { icon: Truck, name: 'Delhivery', body: 'Create shipments and packing slips from the order.', tag: 'Shipping' },
    { icon: Megaphone, name: 'Meta Pixel and CAPI', body: 'Browser and server events for accurate ad results.', tag: 'Marketing' },
    { icon: Star, name: 'Product reviews', body: 'Ratings, photos, replies and review request emails.', tag: 'Marketing' },
    { icon: PackageSearch, name: 'Import from Shopify', body: 'Products, collections, customers and past orders.', tag: 'Migration' },
    { icon: FileText, name: 'Order emails', body: 'Confirmation, shipped, cancelled and refunded, in your store name.', tag: 'Orders' },
];

export default function Apps() {
    return (
        <section id="apps" className="scroll-mt-20 bg-cream py-20 sm:py-28">
            <Container>
                <SectionHeading eyebrow="Apps" title="Switch on what you need. Every app is included." description="Each one is a toggle on the Apps page, with its own settings. No extra charge, and nothing you do not use gets in the way." />

                <div className="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {apps.map((a) => (
                        <div key={a.name} className="flex flex-col rounded-3xl border bg-card p-5">
                            <div className="flex items-center justify-between">
                                <span className="flex size-10 items-center justify-center rounded-xl bg-ink text-ink-foreground">
                                    <a.icon className="size-5" />
                                </span>
                                <span className="rounded-full bg-brand-soft px-2.5 py-1 text-[11px] font-bold text-brand">{a.tag}</span>
                            </div>
                            <h3 className="mt-4 font-bold">{a.name}</h3>
                            <p className="mt-1 flex-1 text-sm text-muted-foreground">{a.body}</p>
                        </div>
                    ))}
                </div>

                <div className="mt-14 grid items-center gap-6 rounded-4xl bg-ink p-6 text-ink-foreground sm:p-10 md:grid-cols-[auto_1fr]">
                    <span className="flex size-14 items-center justify-center rounded-2xl bg-white/10 text-brand">
                        <Palette className="size-7" />
                    </span>
                    <div>
                        <h3 className="text-2xl font-extrabold sm:text-3xl">Designers can build themes for it</h3>
                        <p className="mt-2 max-w-2xl text-ink-foreground/70">
                            Write a theme in plain HTML and CSS, zip it and send it in. Each block you write becomes something your customers can drag, edit and rearrange in the page editor. Every submission is checked and reviewed before it reaches a store.
                        </p>
                    </div>
                </div>
            </Container>
        </section>
    );
}
