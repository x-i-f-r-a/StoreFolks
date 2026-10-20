import { defineBlock, f } from '../../defineBlock';
import { Compact, Minimal, Page } from './variants';

export type CartViewProps = {
    heading?: string;
    showDiscountBox?: boolean;
};

export default defineBlock<CartViewProps>({
    type: 'cart_view',
    label: 'Shopping cart',
    description: 'The items a customer is about to buy.',
    category: 'products',
    locked: true,
    pageType: 'cart',
    fields: {
        heading: f.text('Heading'),
        showDiscountBox: f.toggle('Show discount code box'),
    },
    defaultProps: { heading: 'Your cart', showDiscountBox: true },
    variants: {
        page: { label: 'Items and summary side by side', component: Page },
        compact: { label: 'Compact single column', component: Compact },
        minimal: { label: 'Minimal', component: Minimal },
    },
});
