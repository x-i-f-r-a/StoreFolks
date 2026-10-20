import { defineBlock, f } from '../../defineBlock';
import type { SfImageValue } from '../../types';
import { Banner, Card, Inline } from './variants';
import { Floating, Slim, Split } from './more';

export type NewsletterProps = {
    eyebrow?: string;
    image?: SfImageValue;
    heading: string;
    text?: string;
    placeholder?: string;
    button?: string;
};

export default defineBlock<NewsletterProps>({
    type: 'newsletter',
    label: 'Newsletter signup',
    description: 'Collect email addresses. Subscribers appear in Settings, Import and export.',
    category: 'support',
    fields: {
        eyebrow: f.text('Small heading above'),
        image: f.image('Picture (for the picture layout)'),
        heading: f.text('Heading', { max: 80 }),
        text: f.text('Text', { max: 140 }),
        placeholder: f.text('Email box text'),
        button: f.text('Button text'),
    },
    defaultProps: { heading: 'Join our list', text: 'Be the first to hear about new arrivals and offers.', placeholder: 'Your email address', button: 'Subscribe' },
    variants: {
        banner: { label: 'Full width banner', component: Banner },
        card: { label: 'Centred card', component: Card },
        inline: { label: 'Side by side', component: Inline },
        split: { label: 'Picture and sign up', component: Split },
        floating: { label: 'Dark floating card', component: Floating },
        slim: { label: 'Slim line', component: Slim },
    },
});
