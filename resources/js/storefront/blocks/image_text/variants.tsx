import { alignClass, Container, cx, Eyebrow, Heading, Img, SfButton } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { ImageTextProps } from './index';

function Copy({ props, className, inverse = false }: { props: ImageTextProps; className?: string; inverse?: boolean }) {
    return (
        <div className={cx('flex flex-col', className)}>
            <Eyebrow>{props.eyebrow}</Eyebrow>
            <Heading level={2} className="mt-3">{props.heading}</Heading>
            {props.body && <p className={cx('mt-4 max-w-prose whitespace-pre-line', inverse ? 'text-white/85' : 'text-sf-muted')}>{props.body}</p>}
            {props.cta && (
                <div className="mt-6">
                    <SfButton link={props.cta.link} variant={inverse ? 'inverse' : 'primary'}>{props.cta.label}</SfButton>
                </div>
            )}
        </div>
    );
}

function Side({ props, style, imageFirst }: BlockProps<ImageTextProps> & { imageFirst: boolean }) {
    return (
        <Container className="grid items-center gap-8 md:grid-cols-2 md:gap-14">
            <Img image={props.image} ratio="aspect-[4/3]" className={cx('rounded-sf-lg', imageFirst ? 'md:order-1' : 'md:order-2')} />
            <Copy props={props} className={cx(alignClass(style), imageFirst ? 'md:order-2' : 'md:order-1')} />
        </Container>
    );
}

export const Left = (p: BlockProps<ImageTextProps>) => <Side {...p} imageFirst />;
export const Right = (p: BlockProps<ImageTextProps>) => <Side {...p} imageFirst={false} />;

export function Overlay({ props, style }: BlockProps<ImageTextProps>) {
    return (
        <div data-overlay className="relative isolate flex min-h-[22rem] items-center overflow-hidden bg-sf-dark text-white">
            <Img image={props.image} ratio="absolute inset-0 -z-10 h-full" className="!h-full" />
            <div aria-hidden="true" className="absolute inset-0 -z-10 bg-black/55" />
            <Container className="py-12 sm:py-16">
                <Copy props={props} inverse className={cx('max-w-xl', style.align === 'center' ? 'mx-auto text-center items-center' : 'items-start')} />
            </Container>
        </div>
    );
}
