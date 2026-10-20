import { defineBlock, f } from '../../defineBlock';
import { Accordion, List, TwoColumn } from './variants';
import { Cards, Sidebar } from './more';

export type FaqProps = {
    heading?: string;
    subheading?: string;
    items: { question: string; answer: string }[];
};

export default defineBlock<FaqProps>({
    type: 'faq',
    label: 'Questions and answers',
    description: 'Answer the questions customers ask most.',
    category: 'support',
    fields: {
        heading: f.text('Heading'),
        subheading: f.text('Text'),
        items: f.list('Questions', { question: f.text('Question', { max: 140 }), answer: f.textarea('Answer', { max: 600 }) }, { question: '', answer: '' }, { itemLabel: 'question', max: 20 }),
    },
    defaultProps: {
        heading: 'Frequently asked questions',
        items: [
            { question: 'How long does delivery take?', answer: 'Orders are packed and shipped within a few working days. You get a tracking link by email and SMS as soon as your order leaves us.' },
            { question: 'Can I pay cash on delivery?', answer: 'Yes, where it is available for your PIN code. You can also pay by UPI, card or netbanking at checkout.' },
            { question: 'How do I track my order?', answer: 'Use the link in your order email, or log in to your account and open Orders.' },
            { question: 'What if something is not right with my order?', answer: 'Write to us or call us with your order number and we will sort it out with you.' },
        ],
    },
    variants: {
        accordion: { label: 'Open and close', component: Accordion },
        two_column: { label: 'Two columns', component: TwoColumn },
        list: { label: 'Everything visible', component: List },
        cards: { label: 'Separate cards', component: Cards },
        sidebar: { label: 'Heading on the side', component: Sidebar },
    },
});
