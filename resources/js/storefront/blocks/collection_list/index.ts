import { defineBlock, f } from '../../defineBlock';
import type { SfImageValue, SfLinkValue } from '../../types';
import { Cards, Circles, Tiles } from './variants';
import { Links, Showcase } from './more';

export type CollectionListProps = {
    heading?: string;
    subheading?: string;
    source: 'all' | 'selected' | 'custom';
    category_ids?: number[];
    limit?: number;
    items?: { image?: SfImageValue; label: string; link: SfLinkValue }[];
    cta?: { label: string; link: SfLinkValue };
};

export default defineBlock<CollectionListProps>({
    type: 'collection_list',
    label: 'Category tiles',
    description: 'Shop by category with pictures. Also good for gift ideas, price points or audiences.',
    category: 'products',
    fields: {
        heading: f.text('Heading'),
        subheading: f.text('Text'),
        source: f.select('Which tiles', [
            { value: 'all', label: 'All my categories' },
            { value: 'selected', label: 'Choose categories' },
            { value: 'custom', label: 'Make my own tiles' },
        ]),
        limit: f.number('How many (all categories)', { min: 1, max: 24 }),
        items: f.list('My own tiles', { image: f.image('Image'), label: f.text('Label', { max: 40 }), link: f.link('Goes to') }, { label: 'New tile', link: { kind: 'home' } }, { itemLabel: 'tile', max: 12 }),
        cta: f.group('"View all" link', { label: f.text('Link text'), link: f.link('Goes to') }, { label: 'View all', link: { kind: 'home' } }),
    },
    defaultProps: { heading: 'Shop by category', source: 'all', limit: 8, items: [] },
    variants: {
        circles: { label: 'Round pictures', component: Circles },
        tiles: { label: 'Square tiles', component: Tiles },
        cards: { label: 'Tall cards', component: Cards },
        showcase: { label: 'One large, rest small', component: Showcase },
        links: { label: 'Text list', component: Links },
    },
});
