import { defineBlock, f } from '../../defineBlock';
import { Cards, Icons, Numbered } from './variants';
import { Split, Tiles, Timeline } from './more';

export type FeatureColumnsProps = {
    eyebrow?: string;
    heading?: string;
    text?: string;
    items: { icon?: string; title: string; text?: string }[];
};

export default defineBlock<FeatureColumnsProps>({
    type: 'feature_columns',
    label: 'Features in columns',
    description: 'Explain benefits, ingredients, steps or how it works in 3 or 4 columns.',
    category: 'content',
    fields: {
        eyebrow: f.text('Small heading above'),
        heading: f.text('Heading'),
        text: f.text('Text'),
        items: f.list(
            'Columns',
            {
                icon: f.select('Icon', [
                    { value: 'star', label: 'Star' },
                    { value: 'truck', label: 'Delivery' },
                    { value: 'shield', label: 'Secure' },
                    { value: 'return', label: 'Returns' },
                    { value: 'support', label: 'Support' },
                    { value: 'gift', label: 'Gift' },
                    { value: 'cod', label: 'Payment' },
                ]),
                title: f.text('Title', { max: 40 }),
                text: f.textarea('Text', { max: 160 }),
            },
            { icon: 'star', title: 'New feature', text: '' },
            { itemLabel: 'column', max: 4 },
        ),
    },
    defaultProps: {
        heading: 'Why you will love it',
        items: [
            { icon: 'star', title: 'Chosen with care', text: 'Every piece is checked before it is packed.' },
            { icon: 'shield', title: 'Safe, simple checkout', text: 'UPI, cards or cash on delivery, with updates at every step.' },
            { icon: 'gift', title: 'Ready to gift', text: 'Wrapped with care, so it arrives looking its best.' },
        ],
    },
    variants: {
        icons: { label: 'Icons', component: Icons },
        numbered: { label: 'Numbered steps', component: Numbered },
        cards: { label: 'Cards', component: Cards },
        split: { label: 'Heading beside list', component: Split },
        tiles: { label: 'Colour tiles', component: Tiles },
        timeline: { label: 'Steps in a line', component: Timeline },
    },
});
