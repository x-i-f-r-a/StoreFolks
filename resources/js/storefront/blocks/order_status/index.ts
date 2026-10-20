import { defineBlock, f } from '../../defineBlock';
import { Friendly, Receipt, Simple } from './variants';

export type OrderStatusProps = {
    heading?: string;
    message?: string;
};

export default defineBlock<OrderStatusProps>({
    type: 'order_status',
    label: 'Order confirmation',
    description: 'What the customer sees after ordering and when they open their order link.',
    category: 'support',
    locked: true,
    pageType: 'order_status',
    fields: {
        heading: f.text('Heading'),
        message: f.textarea('Thank you message', { max: 240 }),
    },
    defaultProps: { heading: 'Thank you for your order', message: 'We have received your order and will start preparing it soon.' },
    variants: {
        simple: { label: 'Simple', component: Simple },
        receipt: { label: 'Receipt', component: Receipt },
        friendly: { label: 'Friendly', component: Friendly },
    },
});
