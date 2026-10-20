import { defineBlock, f } from '../../defineBlock';
import { Cards, Simple, Split } from './variants';

export type ContactInfoProps = {
    eyebrow?: string;
    heading?: string;
    text?: string;
    address?: string;
    phone?: string;
    email?: string;
    hours?: string;
};

export default defineBlock<ContactInfoProps>({
    type: 'contact_info',
    label: 'Contact details',
    description: 'Your address, phone, email and opening hours, with tap-to-call and tap-to-email.',
    category: 'support',
    fields: {
        eyebrow: f.text('Small heading above'),
        heading: f.text('Heading'),
        text: f.textarea('Text', { max: 240 }),
        address: f.textarea('Address', { max: 240 }),
        phone: f.text('Phone number'),
        email: f.text('Email'),
        hours: f.textarea('Opening hours', { max: 200 }),
    },
    defaultProps: { heading: 'Get in touch', text: 'We are happy to help with orders, sizes and anything else.' },
    variants: {
        cards: { label: 'Cards', component: Cards },
        split: { label: 'Heading beside details', component: Split },
        simple: { label: 'Simple list', component: Simple },
    },
});
