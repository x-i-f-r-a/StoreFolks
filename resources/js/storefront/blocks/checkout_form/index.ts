import { defineBlock, f } from '../../defineBlock';
import { Single, Split, Steps } from './variants';

export type CheckoutFormProps = {
    heading?: string;
    notice?: string;
    askNotes?: boolean;
};

export default defineBlock<CheckoutFormProps>({
    type: 'checkout_form',
    label: 'Checkout',
    description: 'Contact, delivery address, shipping and payment. The steps and security are fixed; the layout and wording are yours.',
    category: 'products',
    locked: true,
    pageType: 'checkout',
    fields: {
        heading: f.text('Heading'),
        notice: f.textarea('Message above the form', { max: 200 }),
        askNotes: f.toggle('Ask for order notes'),
    },
    defaultProps: { heading: 'Checkout', askNotes: true },
    variants: {
        single: { label: 'One column', component: Single },
        split: { label: 'Form and summary side by side', component: Split },
        steps: { label: 'Step by step', component: Steps },
    },
});
