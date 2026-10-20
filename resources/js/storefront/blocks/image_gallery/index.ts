import { defineBlock, f } from '../../defineBlock';
import type { SfImageValue, SfLinkValue } from '../../types';
import { Carousel, Grid, Masonry } from './variants';
import { Bento, Strip } from './more';

export type ImageGalleryProps = {
    eyebrow?: string;
    heading?: string;
    text?: string;
    images: { image?: SfImageValue; link?: SfLinkValue }[];
    cta?: { label: string; link: SfLinkValue };
};

export default defineBlock<ImageGalleryProps>({
    type: 'image_gallery',
    label: 'Image gallery',
    description: 'A grid of pictures: lookbook, customer photos, Instagram-style feed or behind the scenes.',
    category: 'content',
    fields: {
        eyebrow: f.text('Small heading above'),
        heading: f.text('Heading'),
        text: f.text('Text'),
        images: f.list('Pictures', { image: f.image('Image'), link: f.link('Goes to (optional)') }, { link: { kind: 'home' } }, { itemLabel: 'picture', max: 12 }),
        cta: f.group('Link', { label: f.text('Link text'), link: f.link('Goes to') }, { label: 'Follow us', link: { kind: 'url', value: '' } }),
    },
    defaultProps: { heading: 'Follow our story', images: [{}, {}, {}, {}, {}, {}] },
    variants: {
        grid: { label: 'Even grid', component: Grid },
        masonry: { label: 'Mixed sizes', component: Masonry },
        carousel: { label: 'Slider', component: Carousel },
        strip: { label: 'Edge to edge strip', component: Strip, flush: true },
        bento: { label: 'Mixed sizes', component: Bento },
    },
});
