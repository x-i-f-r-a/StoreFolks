import { alignClass, Container, cx, Eyebrow, Heading, Img, SfButton } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { HeroProps } from './index';

function Actions({ props, inverse = false, center = false }: { props: HeroProps; inverse?: boolean; center?: boolean }) {
    if (!props.cta && !props.secondaryCta) {
        return null;
    }

    return (
        <div className={cx('mt-7 flex flex-wrap gap-3', center && 'justify-center')}>
            {props.cta && (
                <SfButton link={props.cta.link} variant={inverse ? 'inverse' : 'primary'}>
                    {props.cta.label}
                </SfButton>
            )}
            {props.secondaryCta && (
                <SfButton link={props.secondaryCta.link} variant="secondary">
                    {props.secondaryCta.label}
                </SfButton>
            )}
        </div>
    );
}

/** Same as "text beside image" with the picture first. */
export function SplitReverse({ props, style }: BlockProps<HeroProps>) {
    return (
        <Container className="grid items-center gap-8 md:grid-cols-2 md:gap-14">
            <Img image={props.image} ratio="aspect-[4/3] md:aspect-[4/5]" priority className="rounded-sf-lg md:order-1" />
            <div className={cx('flex flex-col md:order-2', alignClass(style))}>
                <Eyebrow>{props.eyebrow}</Eyebrow>
                <Heading level={1} className="mt-3">
                    {props.heading}
                </Heading>
                {props.subheading && <p className="mt-4 max-w-prose text-base text-sf-muted sm:text-lg">{props.subheading}</p>}
                <Actions props={props} />
            </div>
        </Container>
    );
}

/** A large rounded picture with a floating text card on top of it. */
export function Floating({ props, style }: BlockProps<HeroProps>) {
    return (
        <Container>
            <div className="relative isolate overflow-hidden rounded-sf-lg bg-sf-subtle">
                <Img image={props.image} ratio="aspect-[4/5] sm:aspect-[21/9] sm:min-h-[30rem]" priority className="!h-full" />
                <div className={cx('p-4 sm:absolute sm:inset-y-0 sm:flex sm:items-center sm:p-10', style.align === 'center' ? 'sm:inset-x-0 sm:justify-center' : 'sm:left-0')}>
                    <div className="rounded-sf-lg bg-sf-surface/95 p-6 text-sf-ink shadow-xl backdrop-blur sm:max-w-md sm:p-9">
                        <Eyebrow>{props.eyebrow}</Eyebrow>
                        <Heading level={1} className="mt-2 !text-3xl sm:!text-4xl">
                            {props.heading}
                        </Heading>
                        {props.subheading && <p className="mt-3 text-sm text-sf-muted sm:text-base">{props.subheading}</p>}
                        <Actions props={props} />
                    </div>
                </div>
            </div>
        </Container>
    );
}

/** Words only, set very large. For brands that lead with a statement. */
export function Statement({ props }: BlockProps<HeroProps>) {
    return (
        <Container className="flex flex-col items-center py-6 text-center sm:py-12">
            <Eyebrow>{props.eyebrow}</Eyebrow>
            <Heading level={1} className="mt-4 max-w-5xl !text-[2.5rem] sm:!text-7xl lg:!text-[5.5rem]">
                {props.heading}
            </Heading>
            {props.subheading && <p className="mt-6 max-w-xl text-base text-sf-muted sm:text-lg">{props.subheading}</p>}
            <Actions props={props} center />
        </Container>
    );
}

/** Picture on one side, a solid colour panel with the words on the other, edge to edge. */
export function Panel({ props, style }: BlockProps<HeroProps>) {
    return (
        <div className="grid md:grid-cols-2">
            <Img image={props.image} ratio="aspect-[4/3] md:aspect-auto md:min-h-[32rem]" priority className="!h-full" />
            <div data-bg="dark" className={cx('flex flex-col justify-center bg-sf-dark p-8 text-sf-dark-ink sm:p-14', alignClass(style))}>
                <Eyebrow>{props.eyebrow}</Eyebrow>
                <Heading level={1} className="mt-3">
                    {props.heading}
                </Heading>
                {props.subheading && <p className="mt-4 max-w-md text-base opacity-80 sm:text-lg">{props.subheading}</p>}
                <Actions props={props} inverse />
            </div>
        </div>
    );
}
