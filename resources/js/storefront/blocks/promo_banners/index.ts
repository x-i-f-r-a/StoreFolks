import { defineBlock, f } from '../../defineBlock';
import type { SfImageValue, SfLinkValue } from '../../types';
import { Mosaic, ThreeUp, TwoUp } from './variants';
import { Cards, Wide } from './more';

export type PromoBannersProps = {
    items: { image?: SfImageValue; eyebrow?: string; heading: string; text?: string; label?: string; link: SfLinkValue }[];
};

export default defineBlock<PromoBannersProps>({
    type: 'promo_banners',
    label: 'Promo banners',
    description: 'Picture banners for offers, collections and campaigns, side by side.',
    category: 'hero',
    fields: {
        items: f.list(
            'Banners',
            {
                image: f.image('Image'),
                eyebrow: f.text('Small heading above'),
                heading: f.text('Heading', { max: 60 }),
                text: f.text('Text', { max: 90 }),
                label: f.text('Button text'),
                link: f.link('Goes to'),
            },
            { heading: 'New banner', label: 'Shop now', link: { kind: 'home' } },
            { itemLabel: 'banner', max: 3 },
        ),
    },
    defaultProps: {
        items: [
            { heading: 'For her', label: 'Shop now', link: { kind: 'home' } },
            { heading: 'For him', label: 'Shop now', link: { kind: 'home' } },
        ],
    },
    variants: {
        two_up: { label: 'Two banners', component: TwoUp },
        three_up: { label: 'Three banners', component: ThreeUp },
        mosaic: { label: 'One large, two small', component: Mosaic },
        cards: { label: 'Picture cards', component: Cards },
        wide: { label: 'Wide rows', component: Wide },
    },
});
