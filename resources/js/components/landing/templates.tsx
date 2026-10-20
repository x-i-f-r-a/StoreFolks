import { ExternalLink, Smartphone } from 'lucide-react';

import PhoneMock, { mockThemes } from './phone-mock';
import { Container, SectionHeading } from './section';

const templates = [
    { key: 'fashion', label: 'Fashion & apparel', shot: 'aurora' },
    { key: 'beauty', label: 'Beauty & skincare', shot: 'bloom' },
    { key: 'electronics', label: 'Electronics', shot: 'voltage' },
    { key: 'jewellery', label: 'Jewellery', shot: 'heirloom' },
];

export default function Templates({ demos = {} }: { demos?: Record<string, string> }) {
    return (
        <section id="templates" className="scroll-mt-20 py-20 sm:py-28">
            <Container>
                <SectionHeading eyebrow="Templates" title="Different kinds of store, different layouts" description="Each theme is built for its kind of store, on desktop and on a phone." />
            </Container>

            <Container>
                <div className="mt-12 grid gap-x-8 gap-y-12 sm:grid-cols-2">
                    {templates.map((t) => (
                        <figure key={t.key} className="relative pr-10 pb-10">
                            <div className="overflow-hidden rounded-xl border bg-card shadow-xl">
                                <div className="flex items-center gap-1.5 border-b px-3 py-2">
                                    <span className="size-2 rounded-full bg-muted-foreground/30" />
                                    <span className="size-2 rounded-full bg-muted-foreground/30" />
                                    <span className="size-2 rounded-full bg-muted-foreground/30" />
                                </div>
                                <img src={`/theme-previews/${t.shot}.jpg`} alt={`${t.label} store template`} loading="lazy" className="aspect-[640/380] w-full object-cover object-top" />
                            </div>
                            {/* The mock is built for a 224px-wide phone, so it is drawn at that size and scaled down to keep its proportions. */}
                            <div className="absolute right-0 bottom-0 h-[288px] w-[140px]">
                                <div className="w-56 origin-top-left scale-[0.625]">
                                    <PhoneMock theme={mockThemes[t.key]} className="shadow-2xl" />
                                </div>
                            </div>
                            <figcaption className="mt-4 flex items-center gap-3 text-sm font-semibold">
                                {t.label}
                                {demos[t.shot] && (
                                    <a href={demos[t.shot]} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-1 font-medium text-brand hover:underline">
                                        View live demo <ExternalLink className="size-3.5" aria-hidden="true" />
                                    </a>
                                )}
                            </figcaption>
                        </figure>
                    ))}
                </div>
            </Container>

            <Container>
                <p className="mx-auto mt-6 flex max-w-md items-center justify-center gap-2 text-center text-sm text-muted-foreground">
                    <Smartphone className="size-4 shrink-0 text-brand" />
                    Every block has multiple variants you can swap in one click.
                </p>
            </Container>
        </section>
    );
}
