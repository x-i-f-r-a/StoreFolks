import { ChevronLeft, ChevronRight } from 'lucide-react';

import { useSlider } from '../../components/slider';
import { Container, cx, Eyebrow, Heading, Img, SfButton } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { SlideshowProps } from './index';

const slides = (props: SlideshowProps) => (props.slides ?? []).filter((s) => s.heading?.trim() || s.image?.url);

/** Slides fade into each other, with the words centred over the picture. */
export function Centered({ props }: BlockProps<SlideshowProps>) {
    const items = slides(props);
    const s = useSlider(items.length, props.autoplay !== false, props.seconds);

    if (!items.length) {
        return null;
    }

    return (
        <div data-overlay className="relative isolate overflow-hidden bg-sf-dark text-white" {...s.hoverProps}>
            <ul ref={s.track} tabIndex={0} className="sf-scroller flex snap-x snap-mandatory overflow-x-auto" aria-roledescription="carousel" aria-label="Featured">
                {items.map((slide, i) => (
                    <li key={i} className="relative isolate flex min-h-[26rem] w-full shrink-0 snap-start items-center justify-center sm:min-h-[34rem]" aria-roledescription="slide" aria-label={`${i + 1} of ${items.length}`}>
                        <Img image={slide.image} ratio="absolute inset-0 -z-10 h-full" className="!h-full" priority={i === 0} />
                        <div aria-hidden="true" className="absolute inset-0 -z-10 bg-black/38" />
                        <div className="flex max-w-2xl flex-col items-center px-6 text-center">
                            <Eyebrow>{slide.eyebrow}</Eyebrow>
                            <Heading level={i === 0 ? 1 : 2} className="mt-3">
                                {slide.heading}
                            </Heading>
                            {slide.text && <p className="mt-4 text-base text-white/85 sm:text-lg">{slide.text}</p>}
                            {slide.cta?.label && (
                                <div className="mt-7">
                                    <SfButton link={slide.cta.link} variant="inverse">
                                        {slide.cta.label}
                                    </SfButton>
                                </div>
                            )}
                        </div>
                    </li>
                ))}
            </ul>
            {items.length > 1 && (
                <>
                    <button type="button" onClick={s.prev} aria-label="Previous slide" className="absolute top-1/2 left-3 hidden size-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-white/15 backdrop-blur hover:bg-white/30 sm:flex">
                        <ChevronLeft className="size-5" />
                    </button>
                    <button type="button" onClick={s.next} aria-label="Next slide" className="absolute top-1/2 right-3 hidden size-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-white/15 backdrop-blur hover:bg-white/30 sm:flex">
                        <ChevronRight className="size-5" />
                    </button>
                    <div className="absolute inset-x-0 bottom-5 flex justify-center gap-2" role="tablist" aria-label="Slides">
                        {items.map((_, i) => (
                            <button key={i} type="button" role="tab" aria-selected={i === s.index} aria-label={`Slide ${i + 1}`} onClick={() => s.goTo(i)} className={cx('h-1.5 cursor-pointer rounded-full bg-white transition-all', i === s.index ? 'w-8' : 'w-1.5 opacity-50')} />
                        ))}
                    </div>
                </>
            )}
        </div>
    );
}

/** A large picture with a row of numbered thumbnails to pick a slide. */
export function Thumbs({ props, style }: BlockProps<SlideshowProps>) {
    const items = slides(props);
    const s = useSlider(items.length, props.autoplay !== false, props.seconds);

    if (!items.length) {
        return null;
    }

    return (
        <Container>
            <div {...s.hoverProps}>
                <ul ref={s.track} tabIndex={0} className="sf-scroller flex snap-x snap-mandatory overflow-x-auto rounded-sf-lg" aria-roledescription="carousel" aria-label="Featured">
                    {items.map((slide, i) => (
                        <li key={i} data-overlay className="relative isolate flex min-h-[22rem] w-full shrink-0 snap-start items-end overflow-hidden bg-sf-dark text-white sm:min-h-[32rem]" aria-roledescription="slide" aria-label={`${i + 1} of ${items.length}`}>
                            <Img image={slide.image} ratio="absolute inset-0 -z-10 h-full" className="!h-full" priority={i === 0} />
                            <div aria-hidden="true" className="absolute inset-0 -z-10 bg-linear-to-t from-black/70 via-black/10 to-transparent" />
                            <div className={cx('flex w-full flex-col p-6 sm:p-10', style.align === 'center' ? 'items-center text-center' : 'items-start')}>
                                <Eyebrow>{slide.eyebrow}</Eyebrow>
                                <Heading level={2} className="mt-2 max-w-xl">
                                    {slide.heading}
                                </Heading>
                                {slide.cta?.label && (
                                    <div className="mt-5">
                                        <SfButton link={slide.cta.link} variant="inverse">
                                            {slide.cta.label}
                                        </SfButton>
                                    </div>
                                )}
                            </div>
                        </li>
                    ))}
                </ul>
                {items.length > 1 && (
                    <ol className="mt-3 grid gap-3" style={{ gridTemplateColumns: `repeat(${Math.min(items.length, 5)}, minmax(0, 1fr))` }}>
                        {items.map((slide, i) => (
                            <li key={i}>
                                <button type="button" onClick={() => s.goTo(i)} aria-label={`Show slide ${i + 1}`} aria-current={i === s.index} className={cx('block w-full cursor-pointer overflow-hidden rounded-sf ring-2 ring-offset-2 ring-offset-sf-surface transition', i === s.index ? 'ring-sf-ink' : 'opacity-60 ring-transparent hover:opacity-100')}>
                                    <Img image={slide.image} ratio="aspect-[16/9]" />
                                </button>
                            </li>
                        ))}
                    </ol>
                )}
            </div>
        </Container>
    );
}
