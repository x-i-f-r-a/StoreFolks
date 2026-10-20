import { defineBlock, f } from '../../defineBlock';
import { Card, Minimal, Split } from './variants';

export type ProductSpotlightProps = {
    eyebrow?: string;
    heading?: string;
    text?: string;
    product_ids?: number[];
    buttonText?: string;
};

export default defineBlock<ProductSpotlightProps>({
    type: 'product_spotlight',
    label: 'Featured product',
    description: 'One product shown large, with its price and an add to cart button. Pick the product, or it shows your newest.',
    category: 'products',
    fields: {
        eyebrow: f.text('Small heading above'),
        heading: f.text('Heading (leave empty to use the product name)'),
        text: f.textarea('Text (leave empty to use the product description)', { max: 300 }),
        product_ids: f.products('Product'),
        buttonText: f.text('Button text'),
    },
    defaultProps: { eyebrow: 'Featured', buttonText: 'Add to cart' },
    variants: {
        split: { label: 'Picture and details', component: Split },
        card: { label: 'Card on a tinted band', component: Card },
        minimal: { label: 'Centred', component: Minimal },
    },
});
