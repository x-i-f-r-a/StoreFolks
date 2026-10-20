import { Container, cx, Eyebrow, Heading, Img, SfLink } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { ImageGalleryProps } from './index';

type Item = ImageGalleryProps['images'][number];

function Head({ props }: { props: ImageGalleryProps }) {
    if (!props.heading && !props.text && !props.eyebrow) {
        return null;
    }

    return (
        <div className="mx-auto mb-8 flex max-w-2xl flex-col items-center gap-2 text-center">
            <Eyebrow>{props.eyebrow}</Eyebrow>
            {props.heading && <Heading level={2}>{props.heading}</Heading>}
            {props.text && <p className="text-base text-sf-muted">{props.text}</p>}
        </div>
    );
}

function Tile({ item, ratio, className }: { item: Item; ratio: string; className?: string }) {
    const body = <Img image={item.image} ratio={ratio} className="!h-full transition-transform duration-700 group-hover:scale-105" />;
    const cls = cx('group block overflow-hidden rounded-sf-lg bg-sf-subtle', className);

    return item.link?.href && item.link.href !== '#' ? (
        <SfLink link={item.link} className={cls}>
            {body}
        </SfLink>
    ) : (
        <div className={cls}>{body}</div>
    );
}

/** One long, edge-to-edge row of square pictures with no gaps, like an Instagram strip. */
export function Strip({ props }: BlockProps<ImageGalleryProps>) {
    const images = (props.images ?? []).slice(0, 8);

    return (
        <div>
            <Container>
                <Head props={props} />
            </Container>
            <ul className="grid grid-cols-3 sm:grid-cols-4 lg:grid-cols-6">
                {images.slice(0, 6).map((it, i) => (
                    <li key={i} className={cx(i > 2 && 'max-sm:hidden', i > 3 && 'max-lg:hidden')}>
                        <Tile item={it} ratio="aspect-square" className="!rounded-none" />
                    </li>
                ))}
            </ul>
        </div>
    );
}

/** A mix of tall, wide and small pictures fitted together. */
export function Bento({ props }: BlockProps<ImageGalleryProps>) {
    const images = (props.images ?? []).slice(0, 6);
    const shapes = ['col-span-2 row-span-2', '', '', 'row-span-2', '', 'col-span-2'];

    return (
        <Container>
            <Head props={props} />
            <ul className="grid auto-rows-[9rem] grid-cols-2 gap-3 sm:auto-rows-[12rem] sm:grid-cols-4 sm:gap-4">
                {images.map((it, i) => (
                    <li key={i} className={shapes[i]}>
                        <Tile item={it} ratio="h-full" className="h-full" />
                    </li>
                ))}
            </ul>
        </Container>
    );
}
