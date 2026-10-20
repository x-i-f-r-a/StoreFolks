import { defineBlock, f } from '../../defineBlock';
import { Cards, Row, Strip } from './variants';
import { Bar, Icons, Pills } from './more';

export type TrustBadgesProps = {
    items: { icon: string; title: string; text?: string }[];
};

export default defineBlock<TrustBadgesProps>({
    type: 'trust_badges',
    label: 'Why shop with us',
    description: 'Short reasons customers can trust you: delivery, returns, support.',
    category: 'trust',
    fields: {
        items: f.list(
            'Badges',
            {
                icon: f.select('Icon', [
                    { value: 'truck', label: 'Delivery' },
                    { value: 'shield', label: 'Secure' },
                    { value: 'return', label: 'Returns' },
                    { value: 'cod', label: 'Cash on delivery' },
                    { value: 'support', label: 'Support' },
                    { value: 'star', label: 'Quality' },
                    { value: 'gift', label: 'Gifting' },
                ]),
                title: f.text('Title', { max: 40 }),
                text: f.text('Text', { max: 80 }),
            },
            { icon: 'star', title: 'Great quality', text: '' },
            { itemLabel: 'badge', max: 6 },
        ),
    },
    defaultProps: {
        items: [
            { icon: 'truck', title: 'Delivered to your door', text: 'Shipping across India' },
            { icon: 'cod', title: 'Cash on delivery', text: 'Pay when it arrives' },
            { icon: 'shield', title: 'Secure checkout', text: 'UPI, cards and netbanking' },
            { icon: 'support', title: 'Here to help', text: 'Reach us any time' },
        ],
    },
    variants: {
        row: { label: 'Row', component: Row },
        cards: { label: 'Cards', component: Cards },
        strip: { label: 'Compact strip', component: Strip },
        bar: { label: 'Dark bar', component: Bar, flush: true },
        icons: { label: 'Big icons', component: Icons },
        pills: { label: 'Small pills', component: Pills },
    },
});
