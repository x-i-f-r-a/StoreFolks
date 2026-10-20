import { ChevronLeft, ChevronRight, Pause, Play } from 'lucide-react';

import { Container, cx, Eyebrow, Heading, Img, SfButton, SfLink } from '../../components/ui';
import { useSlider } from '../../components/slider';
import type { BlockProps } from '../../types';
import type { SlideshowProps } from './index';

type Slide = SlideshowProps['slides'][number];

function Controls({ s, count, light }: { s: ReturnType<typeof useSlider>; count: number; light?: boolean }) {
    if (count < 2) {
        return null;
    }

    const btn = cx('inline-flex size-10 items-center justify-center rounded-full backdrop-blur transition', light ? 'bg-white/15 text-white hover:bg-white/30' : 'bg-sf-surface text-sf-ink shadow ring-1 ring-black/5 hover:scale-105');

    return (
        <div className="flex items-center gap-3">
            <button type="button" onClick={s.prev} className={btn} aria-label="Previous slide">
                <ChevronLeft className="size-5" />
            </button>
            <div className="flex items-center gap-1.5" role="tablist" aria-label="Slides">
                {Array.from({ length: count }, (_, i) => (
                    <button
                        key={i}
                        type="button"
                        role="tab"
                        aria-selected={i === s.index}
                        aria-label={`Slide ${i + 1}`}
                        onClick={() => s.goTo(i)}
                        className={cx('h-1.5 rounded-full transition-all', i === s.index ? 'w-7' : 'w-1.5 opacity-50', light ? 'bg-white' : 'bg-sf-ink')}
                    />
                ))}
            </div>
            <button type="button" onClick={s.next} className={btn} aria-label="Next slide">
                <ChevronRight className="size-5" />
            </button>
            <button type="button" onClick={s.togglePause} className={btn} aria-label={s.paused ? 'Play slideshow' : 'Pause slideshow'}>
                {s.paused ? <Play className="size-4" /> : <Pause className="size-4" />}
            </button>
        </div>
    );
}

const slides = (props: SlideshowProps): Slide[] => (props.slides ?? []).filter((s) => s.heading?.trim() || s.image?.url);

/** Edge-to-edge slides with text over the picture. */
export function Full({ props, style }: BlockProps<SlideshowProps>) {
    const items = slides(props);
    const s = useSlider(items.length, props.autoplay !== false, props.seconds);

    if (!items.length) {
        return null;
    }

    return (
        <div data-overlay className="relative bg-sf-dark text-white" {...s.hoverProps}>
            <ul ref={s.track} tabIndex={0} className="sf-scroller flex snap-x snap-mandatory overflow-x-auto" aria-roledescription="carousel" aria-label="Featured">
                {items.map((slide, i) => (
                    <li key={i} className="relative isolate min-h-[28rem] w-full shrink-0 snap-start sm:min-h-[36rem] lg:min-h-[40rem]" aria-roledescription="slide" aria-label={`${i + 1} of ${items.length}`}>
                        <Img image={slide.image} ratio="absolute inset-0 -z-10 h-full" className="!h-full" priority={i === 0} />
                        <div aria-hidden="true" className="absolute inset-0 -z-10 bg-gradient-to-t from-black/70 via-black/25 to-black/10 sm:bg-gradient-to-r sm:from-black/65 sm:via-black/25 sm:to-transparent" />
                        <Container className="flex min-h-[28rem] items-end pb-20 sm:min-h-[36rem] sm:items-center sm:pb-0 lg:min-h-[40rem]">
                            <div className={cx('flex max-w-xl flex-col', style.align === 'center' ? 'mx-auto items-center text-center' : 'items-start text-left')}>
                                <Eyebrow>{slide.eyebrow}</Eyebrow>
                                <Heading level={i === 0 ? 1 : 2} className="mt-3">{slide.heading}</Heading>
                                {slide.text && <p className="mt-4 text-base text-white/85 sm:text-lg">{slide.text}</p>}
                                {slide.cta?.label && (
                                    <div className="mt-7">
                                        <SfButton link={slide.cta.link} variant="inverse">{slide.cta.label}</SfButton>
                                    </div>
                                )}
                            </div>
                        </Container>
                    </li>
                ))}
            </ul>
            <div className="absolute inset-x-0 bottom-5 flex justify-center sm:bottom-7">
                <Controls s={s} count={items.length} light />
            </div>
        </div>
    );
}

/** A framed slider: picture on one side, words on the other. */
export function Split({ props, style }: BlockProps<SlideshowProps>) {
    const items = slides(props);
    const s = useSlider(items.length, props.autoplay !== false, props.seconds);

    if (!items.length) {
        return null;
    }

    return (
        <Container>
            <div className="relative overflow-hidden rounded-sf-lg bg-sf-subtle" {...s.hoverProps}>
                <ul ref={s.track} tabIndex={0} className="sf-scroller flex snap-x snap-mandatory overflow-x-auto" aria-roledescription="carousel" aria-label="Featured">
                    {items.map((slide, i) => (
                        <li key={i} className="grid w-full shrink-0 snap-start items-center md:grid-cols-2" aria-roledescription="slide" aria-label={`${i + 1} of ${items.length}`}>
                            <div className={cx('order-2 flex flex-col p-6 pb-20 sm:p-12 md:order-1 md:pb-12', style.align === 'center' ? 'items-center text-center' : 'items-start')}>
                                <Eyebrow>{slide.eyebrow}</Eyebrow>
                                <Heading level={i === 0 ? 1 : 2} className="mt-3">{slide.heading}</Heading>
                                {slide.text && <p className="mt-4 max-w-md text-base text-sf-muted">{slide.text}</p>}
                                {slide.cta?.label && (
                                    <div className="mt-7">
                                        <SfButton link={slide.cta.link}>{slide.cta.label}</SfButton>
                                    </div>
                                )}
                            </div>
                            <Img image={slide.image} ratio="aspect-[4/3] md:aspect-auto md:h-full md:min-h-[26rem]" className="order-1 md:order-2" priority={i === 0} />
                        </li>
                    ))}
                </ul>
                <div className="absolute bottom-4 left-6 sm:left-12">
                    <Controls s={s} count={items.length} />
                </div>
            </div>
        </Container>
    );
}

/** Rounded cards with a peek of the next one, easy to swipe on a phone. */
export function Cards({ props, style }: BlockProps<SlideshowProps>) {
    const items = slides(props);
    const s = useSlider(items.length, props.autoplay !== false, props.seconds);

    if (!items.length) {
        return null;
    }

    return (
        <div {...s.hoverProps}>
            <Container>
                <ul ref={s.track} tabIndex={0} className="sf-scroller -mx-4 flex snap-x snap-mandatory scroll-px-4 gap-3 overflow-x-auto px-4 sm:-mx-6 sm:scroll-px-6 sm:gap-5 sm:px-6 lg:mx-0 lg:scroll-px-0 lg:px-0" aria-roledescription="carousel" aria-label="Featured">
                    {items.map((slide, i) => (
                        <li key={i} className="w-[88%] shrink-0 snap-start sm:w-[70%] lg:w-[calc(50%-0.625rem)]" aria-roledescription="slide" aria-label={`${i + 1} of ${items.length}`}>
                            <div data-overlay className="relative isolate flex min-h-[18rem] items-end overflow-hidden rounded-sf-lg bg-sf-dark text-white sm:min-h-[22rem]">
                                <Img image={slide.image} ratio="absolute inset-0 -z-10 h-full" className="!h-full" priority={i === 0} />
                                <div aria-hidden="true" className="absolute inset-0 -z-10 bg-gradient-to-t from-black/70 via-black/20 to-transparent" />
                                <div className={cx('flex w-full flex-col p-6 sm:p-8', style.align === 'center' ? 'items-center text-center' : 'items-start')}>
                                    <Eyebrow>{slide.eyebrow}</Eyebrow>
                                    <Heading level={2} className="mt-2 !text-2xl sm:!text-3xl">{slide.heading}</Heading>
                                    {slide.cta?.label && (
                                        <div className="mt-4">
                                            <SfLink link={slide.cta.link} className="sf-btn sf-btn-inverse !min-h-10">{slide.cta.label}</SfLink>
                                        </div>
                                    )}
                                </div>
                            </div>
                        </li>
                    ))}
                </ul>
                <div className="mt-5 flex justify-center">
                    <Controls s={s} count={items.length} />
                </div>
            </Container>
        </div>
    );
}
