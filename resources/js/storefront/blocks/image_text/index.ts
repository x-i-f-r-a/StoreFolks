import { defineBlock, f } from '../../defineBlock';
import type { SfImageValue, SfLinkValue } from '../../types';
import { Left, Overlay, Right } from './variants';
import { Boxed, Overlap, Stacked } from './more';

export type ImageTextProps = {
    eyebrow?: string;
    heading: string;
    body?: string;
    image?: SfImageValue;
    cta?: { label: string; link: SfLinkValue };
};

export default defineBlock<ImageTextProps>({
    type: 'image_text',
    label: 'Image with text',
    description: 'Tell your story next to a picture.',
    category: 'content',
    fields: {
        eyebrow: f.text('Small heading above'),
        heading: f.text('Heading'),
        body: f.textarea('Text', { max: 800 }),
        image: f.image('Image'),
        cta: f.group('Button', { label: f.text('Button text'), link: f.link('Goes to') }, { label: 'Learn more', link: { kind: 'home' } }),
    },
    defaultProps: { eyebrow: 'Our story', heading: 'Who we are', body: 'A few lines about who you are, how you started and what you care about. Shoppers buy from people they feel they know.' },
    variants: {
        left: { label: 'Image on left', component: Left },
        right: { label: 'Image on right', component: Right },
        overlay: { label: 'Text over image', component: Overlay, flush: true },
        overlap: { label: 'Card overlapping image', component: Overlap },
        boxed: { label: 'Boxed card', component: Boxed },
        stacked: { label: 'Centred with wide image', component: Stacked },
    },
});
