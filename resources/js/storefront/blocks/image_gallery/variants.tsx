import { Carousel as Scroller, Container, cx, Eyebrow, Heading, Img, SfButton, SfLink } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { ImageGalleryProps } from './index';

type Item = ImageGalleryProps['images'][number];

function Head({ props, center }: { props: ImageGalleryProps; center: boolean }) {
    if (!props.heading && !props.text && !props.eyebrow) {
        return null;
    }

    return (
        <div className={cx('mb-8 flex max-w-2xl flex-col gap-2', center && 'mx-auto items-center text-center')}>
            <Eyebrow>{props.eyebrow}</Eyebrow>
            {props.heading && <Heading level={2}>{props.heading}</Heading>}
            {props.text && <p className="text-base text-sf-muted">{props.text}</p>}
        </div>
    );
}

function Tile({ item, ratio, className }: { item: Item; ratio: string; className?: string }) {
    const body = <Img image={item.image} ratio={ratio} className={cx('transition-transform duration-700 group-hover:scale-105', className)} />;
    const href = item.link?.href;

    return href && href !== '#' ? (
        <SfLink link={item.link} className="group block overflow-hidden rounded-sf-lg bg-sf-subtle">
            {body}
        </SfLink>
    ) : (
        <div className="group block overflow-hidden rounded-sf-lg bg-sf-subtle">{body}</div>
    );
}

const Foot = ({ props }: { props: ImageGalleryProps }) =>
    props.cta?.label ? (
        <div className="mt-8 flex justify-center">
            <SfButton link={props.cta.link} variant="secondary">{props.cta.label}</SfButton>
        </div>
    ) : null;

export function Grid({ props, style }: BlockProps<ImageGalleryProps>) {
    const items = props.images ?? [];

    return items.length ? (
        <Container>
            <Head props={props} center={style.align === 'center'} />
            <ul className="grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3 lg:grid-cols-6">
                {items.slice(0, 12).map((it, i) => (
                    <li key={i}>
                        <Tile item={it} ratio="aspect-square" />
                    </li>
                ))}
            </ul>
            <Foot props={props} />
        </Container>
    ) : null;
}

export function Masonry({ props, style }: BlockProps<ImageGalleryProps>) {
    const items = props.images ?? [];
    // A repeating rhythm of tall, wide and square tiles.
    const shapes = ['aspect-[3/4]', 'aspect-square', 'aspect-[4/5]', 'aspect-[4/3]', 'aspect-[3/4]', 'aspect-square'];

    return items.length ? (
        <Container>
            <Head props={props} center={style.align === 'center'} />
            <ul className="columns-2 gap-3 sm:columns-3 sm:gap-4">
                {items.slice(0, 12).map((it, i) => (
                    <li key={i} className="mb-3 break-inside-avoid sm:mb-4">
                        <Tile item={it} ratio={shapes[i % shapes.length]} />
                    </li>
                ))}
            </ul>
            <Foot props={props} />
        </Container>
    ) : null;
}

export function Carousel({ props, style }: BlockProps<ImageGalleryProps>) {
    const items = props.images ?? [];

    return items.length ? (
        <Container>
            <Head props={props} center={style.align === 'center'} />
            <Scroller label={props.heading || 'Gallery'} itemClass="w-[62%] sm:w-[34%] lg:w-[calc(25%-0.95rem)]">
                {items.slice(0, 12).map((it, i) => (
                    <Tile key={i} item={it} ratio="aspect-[4/5]" />
                ))}
            </Scroller>
            <Foot props={props} />
        </Container>
    ) : null;
}
