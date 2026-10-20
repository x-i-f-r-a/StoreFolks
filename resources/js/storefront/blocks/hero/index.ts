import { defineBlock, f } from '../../defineBlock';
import type { SfImageValue, SfLinkValue } from '../../types';
import { Centered, Overlay, Split } from './variants';
import { Floating, Panel, SplitReverse, Statement } from './more';

export type HeroProps = {
    eyebrow?: string;
    heading: string;
    subheading?: string;
    image?: SfImageValue;
    cta?: { label: string; link: SfLinkValue };
    secondaryCta?: { label: string; link: SfLinkValue };
};

export default defineBlock<HeroProps>({
    type: 'hero',
    label: 'Hero banner',
    description: 'A big first impression with a headline and a button.',
    category: 'hero',
    fields: {
        eyebrow: f.text('Small heading above'),
        heading: f.text('Heading', { max: 90 }),
        subheading: f.textarea('Text', { max: 240 }),
        image: f.image('Image'),
        cta: f.group('Main button', { label: f.text('Button text'), link: f.link('Goes to') }, { label: 'Shop now', link: { kind: 'home' } }),
    },
    defaultProps: { eyebrow: 'New arrivals', heading: 'Your headline here', subheading: 'One short line about what makes your store worth a visit.', cta: { label: 'Shop now', link: { kind: 'home' } } },
    variants: {
        split: { label: 'Text beside image', component: Split },
        overlay: { label: 'Text over image', component: Overlay, flush: true },
        centered: { label: 'Centred text', component: Centered },
        split_reverse: { label: 'Image first, text beside', component: SplitReverse },
        floating: { label: 'Text card over image', component: Floating },
        panel: { label: 'Image and colour panel', component: Panel, flush: true },
        statement: { label: 'Big words only', component: Statement },
    },
});
