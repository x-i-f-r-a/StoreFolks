import { defineBlock, f } from '../../defineBlock';
import { Cards, Large, Row } from './variants';

export type StatsProps = {
    eyebrow?: string;
    heading?: string;
    items: { value: string; label: string; text?: string }[];
};

export default defineBlock<StatsProps>({
    type: 'stats',
    label: 'Numbers',
    description: 'Big figures that build trust: years in business, orders shipped, happy customers. Only use numbers that are true.',
    category: 'trust',
    fields: {
        eyebrow: f.text('Small heading above'),
        heading: f.text('Heading'),
        items: f.list('Numbers', { value: f.text('Number (like 10,000+)', { max: 14 }), label: f.text('Label', { max: 40 }), text: f.text('Extra line', { max: 80 }) }, { value: '', label: '' }, { itemLabel: 'number', max: 4 }),
    },
    defaultProps: {
        items: [
            { value: '100%', label: 'Secure payments', text: 'UPI, cards and netbanking' },
            { value: 'Pan-India', label: 'Delivery', text: 'Tracked from our door to yours' },
            { value: '24x7', label: 'Order tracking', text: 'Check your order any time' },
        ],
    },
    variants: {
        row: { label: 'Row', component: Row },
        cards: { label: 'Cards', component: Cards },
        large: { label: 'Very large', component: Large },
    },
});
