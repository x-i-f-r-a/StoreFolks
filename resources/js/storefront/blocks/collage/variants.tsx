import { Container, cx, Eyebrow, Heading, Img, SfButton } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { CollageProps } from './index';

function Copy({ props, center = false }: { props: CollageProps; center?: boolean }) {
    return (
        <div className={cx('flex flex-col gap-3', center && 'items-center text-center')}>
            <Eyebrow>{props.eyebrow}</Eyebrow>
            <Heading level={2}>{props.heading}</Heading>
            {props.text && <p className="max-w-prose whitespace-pre-line text-base text-sf-muted">{props.text}</p>}
            {props.cta?.label && (
                <div className="mt-3">
                    <SfButton link={props.cta.link}>{props.cta.label}</SfButton>
                </div>
            )}
        </div>
    );
}

const pics = (props: CollageProps) => (props.images ?? []).slice(0, 3);

/** Words on one side, two pictures overlapping on the other. */
export function Offset({ props }: BlockProps<CollageProps>) {
    const [a, b] = pics(props);

    return (
        <Container className="grid items-center gap-10 md:grid-cols-2 md:gap-16">
            <Copy props={props} />
            <div className="relative pb-16 sm:pb-24">
                <div className="w-[75%]">
                    <Img image={a?.image} ratio="aspect-[4/5]" className="rounded-sf-lg" />
                </div>
                <div className="absolute right-0 bottom-0 w-[55%] overflow-hidden rounded-sf-lg border-4 border-sf-surface shadow-xl">
                    <Img image={b?.image} ratio="aspect-square" />
                </div>
            </div>
        </Container>
    );
}

/** Three pictures of different heights in a row, with the words above. */
export function Trio({ props }: BlockProps<CollageProps>) {
    const images = pics(props);

    return (
        <Container>
            <div className="mx-auto mb-10 max-w-2xl">
                <Copy props={props} center />
            </div>
            <div className="grid grid-cols-3 items-end gap-3 sm:gap-6">
                {images.map((it, i) => (
                    <Img key={i} image={it.image} ratio={i === 1 ? 'aspect-[3/5]' : 'aspect-[3/4]'} className="rounded-sf-lg" />
                ))}
            </div>
        </Container>
    );
}

/** Pictures side by side with the heading laid across the middle. */
export function Words({ props }: BlockProps<CollageProps>) {
    const images = pics(props);

    return (
        <Container>
            <div data-overlay className="relative isolate overflow-hidden rounded-sf-lg bg-sf-dark text-white">
                <div className="grid grid-cols-3">
                    {images.map((it, i) => (
                        <Img key={i} image={it.image} ratio="aspect-[3/5] sm:aspect-[3/4] lg:aspect-[16/12]" className="!h-full" />
                    ))}
                </div>
                <div aria-hidden="true" className="absolute inset-0 bg-black/45" />
                <div className="absolute inset-0 flex items-center justify-center p-6">
                    <div className="flex max-w-xl flex-col items-center gap-3 text-center">
                        <Eyebrow>{props.eyebrow}</Eyebrow>
                        <Heading level={2}>{props.heading}</Heading>
                        {props.text && <p className="text-base text-white/85">{props.text}</p>}
                        {props.cta?.label && (
                            <div className="mt-2">
                                <SfButton link={props.cta.link} variant="inverse">
                                    {props.cta.label}
                                </SfButton>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </Container>
    );
}
