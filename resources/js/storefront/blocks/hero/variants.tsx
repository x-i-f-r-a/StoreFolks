import { alignClass, Container, cx, Eyebrow, Heading, Img, SfButton } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { HeroProps } from './index';

function Actions({ props, inverse = false }: { props: HeroProps; inverse?: boolean }) {
    if (!props.cta && !props.secondaryCta) {
        return null;
    }

    return (
        <div className="mt-6 flex flex-wrap gap-3">
            {props.cta && <SfButton link={props.cta.link} variant={inverse ? 'inverse' : 'primary'}>{props.cta.label}</SfButton>}
            {props.secondaryCta && <SfButton link={props.secondaryCta.link} variant="secondary">{props.secondaryCta.label}</SfButton>}
        </div>
    );
}

export function Split({ props, style }: BlockProps<HeroProps>) {
    return (
        <Container className="grid items-center gap-8 md:grid-cols-2 md:gap-12">
            <div className={cx('flex flex-col', alignClass(style))}>
                <Eyebrow>{props.eyebrow}</Eyebrow>
                <Heading level={1} className="mt-3">{props.heading}</Heading>
                {props.subheading && <p className="mt-4 max-w-prose text-base text-sf-muted sm:text-lg">{props.subheading}</p>}
                <Actions props={props} />
            </div>
            <Img image={props.image} ratio="aspect-[4/3] md:aspect-square" priority className="rounded-sf-lg" />
        </Container>
    );
}

export function Overlay({ props, style }: BlockProps<HeroProps>) {
    return (
        <div data-overlay className="relative isolate flex min-h-[26rem] items-end overflow-hidden bg-sf-dark text-white sm:min-h-[34rem] sm:items-center">
            <Img image={props.image} ratio="absolute inset-0 -z-10 h-full" priority className="!h-full" />
            <div aria-hidden="true" className="absolute inset-0 -z-10 bg-gradient-to-t from-black/70 via-black/30 to-black/10 sm:bg-gradient-to-r sm:from-black/65 sm:via-black/30 sm:to-transparent" />
            <Container className="py-10 sm:py-16">
                <div className={cx('flex max-w-xl flex-col', style.align === 'center' ? 'mx-auto text-center items-center' : 'text-left items-start')}>
                    <Eyebrow>{props.eyebrow}</Eyebrow>
                    <Heading level={1} className="mt-3">{props.heading}</Heading>
                    {props.subheading && <p className="mt-4 text-base text-white/85 sm:text-lg">{props.subheading}</p>}
                    <Actions props={props} inverse />
                </div>
            </Container>
        </div>
    );
}

export function Centered({ props }: BlockProps<HeroProps>) {
    return (
        <Container className="flex flex-col items-center text-center">
            <Eyebrow>{props.eyebrow}</Eyebrow>
            <Heading level={1} className="mt-3 max-w-3xl">{props.heading}</Heading>
            {props.subheading && <p className="mt-4 max-w-2xl text-base text-sf-muted sm:text-lg">{props.subheading}</p>}
            <Actions props={props} />
            {props.image && <Img image={props.image} ratio="aspect-[16/9]" priority className="mt-10 rounded-sf-lg" />}
        </Container>
    );
}
