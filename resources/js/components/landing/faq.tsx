import { usePage } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';

import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';

import { Container, SectionHeading } from './section';

export default function Faq() {
    const { name } = usePage().props;

    const faqs = [
        {
            q: `Does ${name} take a commission on my sales?`,
            a: 'No. You pay a flat monthly or yearly plan and keep 100% of your sales. Payment gateway fees, if any, are charged by the gateway you choose.',
        },
        {
            q: 'Is there a free trial? What happens after?',
            a: 'Every store gets 14 days with everything included, no card needed. After that you pick a plan and pay on Razorpay. Before then you will see reminders in your dashboard.',
        },
        {
            q: 'Who holds my money?',
            a: 'You do. Customer payments go to your own Razorpay or Cashfree account, or you take cash on delivery. We never collect or hold your sales revenue.',
        },
        {
            q: 'Can I accept Cash on Delivery safely?',
            a: 'Yes. Beyond the option itself you can add a fee, set order limits, restrict areas, block numbers, limit unpaid cash orders per phone and keep some products prepaid.',
        },
        {
            q: 'How does shipping work?',
            a: 'Connect your own Shiprocket or Delhivery account, then book from the order page. You get the label and tracking number, the customer is emailed, and delivery status updates automatically.',
        },
        {
            q: 'I am on Shopify today. Can I move?',
            a: 'Yes. Connect your Shopify store and bring over products with variants and pictures, collections, customers and past orders. Past orders arrive as history only: no emails go out and no stock changes. You can run it again to add anything missing.',
        },
        {
            q: 'Can I use my own domain?',
            a: 'Yes. Point your domain at us with a simple CNAME and your store is served from it with HTTPS. Your storefront carries no platform branding.',
        },
        {
            q: 'Are the apps really included?',
            a: 'Yes. Every app is part of your plan.',
        },
        {
            q: 'Can designers build themes for it?',
            a: 'Yes. Developers can send in themes made from HTML and CSS, and blocks made the same way. Each one is checked automatically and reviewed before stores can use it.',
        },
    ];

    return (
        <section id="faq" className="scroll-mt-20 bg-cream py-20 sm:py-28">
            <Container className="max-w-3xl">
                <SectionHeading eyebrow="FAQ" title="Questions, answered" />
                <div className="mt-10 space-y-3">
                    {faqs.map((f) => (
                        <Collapsible
                            key={f.q}
                            className="group rounded-2xl border bg-card"
                        >
                            <CollapsibleTrigger className="flex w-full items-center justify-between gap-4 p-5 text-left font-semibold">
                                {f.q}
                                <ChevronDown className="size-5 shrink-0 text-muted-foreground transition-transform group-data-[state=open]:rotate-180" />
                            </CollapsibleTrigger>
                            <CollapsibleContent className="px-5 pb-5 text-sm leading-relaxed text-muted-foreground">
                                {f.a}
                            </CollapsibleContent>
                        </Collapsible>
                    ))}
                </div>
            </Container>
        </section>
    );
}
