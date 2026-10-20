import { Head, usePage } from '@inertiajs/react';

import Apps from '@/components/landing/apps';
import { FinalCta, Footer } from '@/components/landing/cta-footer';
import Faq from '@/components/landing/faq';
import Features from '@/components/landing/features';
import Header from '@/components/landing/header';
import Hero from '@/components/landing/hero';
import HowItWorks from '@/components/landing/how-it-works';
import Pricing from '@/components/landing/pricing';
import Templates from '@/components/landing/templates';
import TrustStrip from '@/components/landing/trust-strip';
import WhatsNew from '@/components/landing/whats-new';

export default function Welcome() {
    const { name, demos } = usePage().props as unknown as { name: string; demos?: Record<string, string> };

    return (
        <>
            <Head title="Build your online store. Keep what you earn.">
                <meta
                    name="description"
                    content={`${name} helps Indian sellers launch a mobile-first online store with Razorpay, Cashfree, COD, Shiprocket, Delhivery, GST invoices and Meta Pixel built in. Zero sales commission.`}
                />
            </Head>
            <div className="min-h-screen overflow-x-clip bg-background text-foreground">
                <Header />
                <main>
                    <Hero />
                    <TrustStrip />
                    <Features />
                    <HowItWorks />
                    <Templates demos={demos} />
                    <Apps />
                    <Pricing />
                    <WhatsNew />
                    <Faq />
                    <FinalCta />
                </main>
                <Footer />
            </div>
        </>
    );
}
