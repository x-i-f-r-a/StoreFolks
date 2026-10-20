import { defineBlock, f } from '../../defineBlock';
import { Card, Inline, Minimal } from './variants';

export type ReviewFormProps = {
    heading?: string;
    text?: string;
};

export default defineBlock<ReviewFormProps>({
    type: 'review_form',
    label: 'Write a review',
    description: 'A form where customers rate the product and write a review, with photos if you allow them.',
    category: 'social-proof',
    appId: 'reviews',
    fields: {
        heading: f.text('Heading'),
        text: f.text('Short line under the heading'),
    },
    defaultProps: { heading: 'Write a review' },
    variants: {
        card: { label: 'Card', component: Card },
        inline: { label: 'Open form', component: Inline },
        minimal: { label: 'Collapsed until clicked', component: Minimal },
    },
});
