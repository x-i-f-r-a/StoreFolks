import { defineBlock, f } from '../../defineBlock';
import type { SfImageValue, SfLinkValue } from '../../types';
import { Grid, Marquee, Row } from './variants';
import { Cards, Dark } from './more';

export type BrandLogosProps = {
    heading?: string;
    items: { name: string; image?: SfImageValue; link?: SfLinkValue }[];
};

export default defineBlock<BrandLogosProps>({
    type: 'brand_logos',
    label: 'Logos and press',
    description: 'Brands you stock, partners, or places that featured you.',
    category: 'trust',
    fields: {
        heading: f.text('Heading'),
        items: f.list('Logos', { name: f.text('Name', { max: 40 }), image: f.image('Logo'), link: f.link('Goes to (optional)') }, { name: 'Brand', link: { kind: 'home' } }, { itemLabel: 'logo', max: 12 }),
    },
    defaultProps: { heading: 'As seen in', items: [{ name: 'Brand one' }, { name: 'Brand two' }, { name: 'Brand three' }, { name: 'Brand four' }] },
    variants: {
        row: { label: 'Row', component: Row },
        marquee: { label: 'Scrolling', component: Marquee },
        grid: { label: 'Boxed grid', component: Grid },
        cards: { label: 'Logo cards', component: Cards },
        dark: { label: 'Dark band', component: Dark, flush: true },
    },
});
