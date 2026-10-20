import { useCallback, useEffect, useRef, useState } from 'react';

/**
 * Snap-scroll slider logic shared by slideshows: native swipe on phones,
 * arrows, dots and optional autoplay that pauses when the shopper interacts
 * and never runs for people who asked for reduced motion.
 */
export function useSlider(count: number, autoplay: boolean, seconds = 5) {
    const track = useRef<HTMLUListElement>(null);
    const [index, setIndex] = useState(0);
    const [paused, setPaused] = useState(false);
    const [hovering, setHovering] = useState(false);

    const goTo = useCallback(
        (i: number) => {
            const el = track.current;

            if (!el || count === 0) {
                return;
            }

            const next = (i + count) % count;
            const child = el.children[next] as HTMLElement | undefined;

            if (child) {
                el.scrollTo({ left: child.offsetLeft - el.offsetLeft, behavior: 'smooth' });
            }

            setIndex(next);
        },
        [count],
    );

    // Keep the dots in step when the shopper swipes.
    useEffect(() => {
        const el = track.current;

        if (!el) {
            return;
        }

        let raf = 0;
        const onScroll = () => {
            cancelAnimationFrame(raf);
            raf = requestAnimationFrame(() => {
                const children = Array.from(el.children) as HTMLElement[];
                const nearest = children.reduce((best, c, i) => (Math.abs(c.offsetLeft - el.offsetLeft - el.scrollLeft) < Math.abs(children[best].offsetLeft - el.offsetLeft - el.scrollLeft) ? i : best), 0);
                setIndex(nearest);
            });
        };

        el.addEventListener('scroll', onScroll, { passive: true });

        return () => {
            el.removeEventListener('scroll', onScroll);
            cancelAnimationFrame(raf);
        };
    }, [count]);

    useEffect(() => {
        if (!autoplay || count < 2 || paused || hovering || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const t = setInterval(() => goTo(index + 1), Math.max(3, seconds) * 1000);

        return () => clearInterval(t);
    }, [autoplay, count, paused, hovering, index, seconds, goTo]);

    return {
        track,
        index,
        goTo,
        next: () => goTo(index + 1),
        prev: () => goTo(index - 1),
        paused,
        togglePause: () => setPaused((p) => !p),
        hoverProps: { onMouseEnter: () => setHovering(true), onMouseLeave: () => setHovering(false), onFocus: () => setHovering(true), onBlur: () => setHovering(false) },
    };
}
