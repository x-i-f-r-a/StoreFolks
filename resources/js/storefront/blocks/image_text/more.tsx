import { alignClass, Container, cx, Eyebrow, Heading, Img, SfButton } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { ImageTextProps } from './index';

function Cta({ props, center = false }: { props: ImageTextProps; center?: boolean }) {
    return props.cta ? (
        <div className={cx('mt-6', center && 'flex justify-center')}>
            <SfButton link={props.cta.link}>{props.cta.label}</SfButton>
        </div>
    ) : null;
}

/** A text card that overlaps the edge of the picture. */
export function Overlap({ props }: BlockProps<ImageTextProps>) {
    return (
        <Container>
            <div className="relative grid items-center md:grid-cols-12">
                <Img image={props.image} ratio="aspect-[4/3] md:aspect-[16/10]" className="rounded-sf-lg md:col-span-8 md:col-start-1 md:row-start-1" />
                <div className="relative z-10 -mt-12 mr-4 ml-4 rounded-sf-lg bg-sf-surface p-6 text-sf-ink shadow-xl sm:p-9 md:col-span-6 md:col-start-7 md:row-start-1 md:mx-0 md:mt-0">
                    <Eyebrow>{props.eyebrow}</Eyebrow>
                    <Heading level={2} className="mt-2">
                        {props.heading}
                    </Heading>
                    {props.body && <p className="mt-3 whitespace-pre-line text-sf-muted">{props.body}</p>}
                    <Cta props={props} />
                </div>
            </div>
        </Container>
    );
}

/** Centred words with a wide picture underneath. */
export function Stacked({ props }: BlockProps<ImageTextProps>) {
    return (
        <Container className="flex flex-col items-center text-center">
            <Eyebrow>{props.eyebrow}</Eyebrow>
            <Heading level={2} className="mt-3 max-w-3xl">
                {props.heading}
            </Heading>
            {props.body && <p className="mt-4 max-w-2xl whitespace-pre-line text-sf-muted">{props.body}</p>}
            <Cta props={props} center />
            <Img image={props.image} ratio="aspect-[16/9]" className="mt-10 w-full rounded-sf-lg" />
        </Container>
    );
}

/** Picture and words side by side inside one rounded card with a tinted background. */
export function Boxed({ props, style }: BlockProps<ImageTextProps>) {
    return (
        <Container>
            <div className="grid overflow-hidden rounded-sf-lg bg-sf-subtle text-sf-ink md:grid-cols-2">
                <Img image={props.image} ratio="aspect-[4/3] md:aspect-auto md:min-h-[24rem]" className="!h-full" />
                <div className={cx('flex flex-col justify-center p-7 sm:p-12', alignClass(style))}>
                    <Eyebrow>{props.eyebrow}</Eyebrow>
                    <Heading level={2} className="mt-2">
                        {props.heading}
                    </Heading>
                    {props.body && <p className="mt-4 whitespace-pre-line text-sf-muted">{props.body}</p>}
                    <Cta props={props} />
                </div>
            </div>
        </Container>
    );
}
