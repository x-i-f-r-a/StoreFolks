import { defineBlock, f } from '../../defineBlock';
import type { SfImageValue, SfLinkValue } from '../../types';
import { Banner, Split, Strip } from './variants';
import { Hero, Minimal } from './more';

export type DealCountdownProps = {
    eyebrow?: string;
    heading: string;
    text?: string;
    endsAt?: string;
    image?: SfImageValue;
    cta?: { label: string; link: SfLinkValue };
    source?: 'newest' | 'category' | 'selected';
    category_id?: number;
    product_ids?: number[];
};

export default defineBlock<DealCountdownProps>({
    type: 'deal_countdown',
    label: 'Deal with countdown',
    description: 'A limited-time offer with a live timer. Optionally shows products from the deal.',
    category: 'products',
    fields: {
        eyebrow: f.text('Small heading above'),
        heading: f.text('Heading', { max: 80 }),
        text: f.text('Text', { max: 120 }),
        endsAt: f.text('Ends on (date and time, like 2026-12-31T23:59)'),
        image: f.image('Image'),
        cta: f.group('Button', { label: f.text('Button text'), link: f.link('Goes to') }, { label: 'Shop the deal', link: { kind: 'home' } }),
        source: f.select('Products to show with the deal', [
            { value: 'newest', label: 'Newest products' },
            { value: 'category', label: 'A category' },
            { value: 'selected', label: 'Hand-picked' },
        ]),
        category_id: f.category('Category'),
        product_ids: f.products('Products'),
    },
    defaultProps: { eyebrow: 'Limited time', heading: 'Festive sale ends soon', text: 'Grab your favourites before the timer runs out.', source: 'newest', cta: { label: 'Shop the deal', link: { kind: 'home' } } },
    variants: {
        banner: { label: 'Banner with products below', component: Banner },
        split: { label: 'Picture and timer', component: Split },
        strip: { label: 'Slim strip', component: Strip },
        hero: { label: 'Full width picture', component: Hero, flush: true },
        minimal: { label: 'Plain with timer', component: Minimal },
    },
});
