import { Play } from 'lucide-react';
import { useState } from 'react';

import { Container, cx, Eyebrow, Heading, Img } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { VideoProps } from './index';

/**
 * Only YouTube and Vimeo links are accepted, and they are rewritten to their
 * privacy-friendly embed addresses. Anything else renders nothing.
 */
export function embedUrl(url?: string): string | null {
    if (!url) {
        return null;
    }

    try {
        const u = new URL(url.trim());
        const host = u.hostname.replace(/^www\./, '');
        let id: string | null = null;

        if (host === 'youtube.com' || host === 'm.youtube.com') {
            id = u.searchParams.get('v') ?? (u.pathname.match(/^\/(?:embed|shorts)\/([\w-]{6,})/)?.[1] ?? null);
        } else if (host === 'youtu.be') {
            id = u.pathname.slice(1).split('/')[0] || null;
        } else if (host === 'vimeo.com') {
            const vid = u.pathname.match(/^\/(\d+)/)?.[1];

            return vid ? `https://player.vimeo.com/video/${vid}?autoplay=1&dnt=1` : null;
        }

        return id && /^[\w-]{6,}$/.test(id) ? `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0` : null;
    } catch {
        return null;
    }
}

function Player({ props, className }: { props: VideoProps; className?: string }) {
    const [playing, setPlaying] = useState(false);
    const src = embedUrl(props.url);

    return (
        <div className={cx('relative aspect-video overflow-hidden bg-sf-dark', className)}>
            {playing && src ? (
                <iframe src={src} title={props.heading || 'Video'} allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowFullScreen className="absolute inset-0 size-full border-0" />
            ) : (
                <>
                    <Img image={props.poster} ratio="absolute inset-0 h-full" className="!h-full" />
                    {src ? (
                        <button type="button" onClick={() => setPlaying(true)} aria-label={`Play video${props.heading ? `: ${props.heading}` : ''}`} className="group absolute inset-0 flex items-center justify-center">
                            <span className="flex size-16 items-center justify-center rounded-full bg-white/90 text-sf-dark shadow-xl transition group-hover:scale-110 sm:size-20">
                                <Play className="ml-1 size-7 fill-current" />
                            </span>
                        </button>
                    ) : (
                        <p className="absolute inset-0 flex items-center justify-center bg-black/30 px-6 text-center text-sm text-white">Add a YouTube or Vimeo link to show your video.</p>
                    )}
                </>
            )}
        </div>
    );
}

function Head({ props, center }: { props: VideoProps; center: boolean }) {
    return (
        <div className={cx('mb-8 flex max-w-2xl flex-col gap-2', center && 'mx-auto items-center text-center')}>
            <Eyebrow>{props.eyebrow}</Eyebrow>
            {props.heading && <Heading level={2}>{props.heading}</Heading>}
            {props.text && <p className="text-base text-sf-muted">{props.text}</p>}
        </div>
    );
}

export function Inline({ props }: BlockProps<VideoProps>) {
    return (
        <Container className="max-w-4xl">
            <Head props={props} center />
            <Player props={props} className="rounded-sf-lg shadow-xl" />
        </Container>
    );
}

export function Hero({ props }: BlockProps<VideoProps>) {
    return (
        <div className="relative">
            <Player props={props} className="sm:aspect-[21/9]" />
            {(props.heading || props.eyebrow) && (
                <div className="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent p-5 text-white sm:p-10" data-overlay>
                    <Eyebrow>{props.eyebrow}</Eyebrow>
                    {props.heading && <p className="sf-heading mt-1 text-2xl sm:text-4xl">{props.heading}</p>}
                </div>
            )}
        </div>
    );
}

export function Side({ props }: BlockProps<VideoProps>) {
    return (
        <Container className="grid items-center gap-8 md:grid-cols-[1fr_1.4fr] md:gap-14">
            <div className="flex flex-col items-start gap-3">
                <Eyebrow>{props.eyebrow}</Eyebrow>
                {props.heading && <Heading level={2}>{props.heading}</Heading>}
                {props.text && <p className="text-base leading-relaxed text-sf-muted">{props.text}</p>}
            </div>
            <Player props={props} className="rounded-sf-lg shadow-xl" />
        </Container>
    );
}
