import { defineBlock, f } from '../../defineBlock';
import { Accordion, Cards, List } from './variants';

export type ProductQaProps = {
    heading?: string;
    text?: string;
};

export default defineBlock<ProductQaProps>({
    type: 'product_qa',
    label: 'Questions and answers',
    description: 'Questions shoppers asked about this product, with your answers, and a form to ask a new one.',
    category: 'social-proof',
    appId: 'product-qa',
    fields: {
        heading: f.text('Heading'),
        text: f.text('Short line under the heading'),
    },
    defaultProps: { heading: 'Questions and answers' },
    variants: {
        list: { label: 'List', component: List },
        cards: { label: 'Cards', component: Cards },
        accordion: { label: 'Rows that open', component: Accordion },
    },
});
