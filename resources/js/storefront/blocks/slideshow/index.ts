import { defineBlock, f } from '../../defineBlock';
import type { SfImageValue, SfLinkValue } from '../../types';
import { Cards, Full, Split } from './variants';
import { Centered, Thumbs } from './more';

export type SlideshowProps = {
    slides: { image?: SfImageValue; eyebrow?: string; heading: string; text?: string; cta?: { label: string; link: SfLinkValue } }[];
    autoplay?: boolean;
    seconds?: number;
};

export default defineBlock<SlideshowProps>({
    type: 'slideshow',
    label: 'Slideshow',
    description: 'Big rotating banners for your biggest offers and new collections.',
    category: 'hero',
    fields: {
        slides: f.list(
            'Slides',
            {
                image: f.image('Image'),
                eyebrow: f.text('Small heading above'),
                heading: f.text('Heading', { max: 80 }),
                text: f.textarea('Text', { max: 200 }),
                cta: f.group('Button', { label: f.text('Button text'), link: f.link('Goes to') }, { label: 'Shop now', link: { kind: 'home' } }),
            },
            { heading: 'New slide', text: '', cta: { label: 'Shop now', link: { kind: 'home' } } },
            { itemLabel: 'slide', max: 8 },
        ),
        autoplay: f.toggle('Change slides automatically'),
        seconds: f.number('Seconds per slide', { min: 3, max: 12 }),
    },
    defaultProps: { slides: [{ heading: 'Your headline here', text: 'Say something short and clear.', cta: { label: 'Shop now', link: { kind: 'home' } } }], autoplay: true, seconds: 5 },
    variants: {
        full: { label: 'Full width, text over image', component: Full, flush: true },
        split: { label: 'Text beside image', component: Split },
        cards: { label: 'Cards with a peek of the next', component: Cards },
        centered: { label: 'Centred text, fading', component: Centered, flush: true },
        thumbs: { label: 'Large with thumbnails', component: Thumbs },
    },
});
