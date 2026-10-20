import { defineBlock, f } from '../../defineBlock';
import { Cards, Carousel, Single } from './variants';
import { Stars5, Summary, Wall } from './more';

export type TestimonialsProps = {
    heading?: string;
    items: { quote: string; name: string; detail?: string; rating?: number }[];
};

export default defineBlock<TestimonialsProps>({
    type: 'testimonials',
    label: 'Customer reviews',
    description: 'Quotes from real customers. Only add reviews you actually received.',
    category: 'social-proof',
    fields: {
        heading: f.text('Heading'),
        items: f.list(
            'Reviews',
            {
                quote: f.textarea('What they said', { max: 300 }),
                name: f.text('Name', { max: 60 }),
                detail: f.text('City or detail', { max: 60 }),
                rating: f.number('Stars given (1 to 5)', { min: 1, max: 5 }),
            },
            { quote: '', name: '', detail: '' },
            { itemLabel: 'review', max: 12 },
        ),
    },
    defaultProps: {
        heading: 'What customers say',
        items: [
            { quote: 'Replace this with a few words from a happy customer. Real quotes build the most trust.', name: 'Customer name', detail: 'City', rating: 5 },
            { quote: 'Short and specific works best: what they bought and what they loved about it.', name: 'Customer name', detail: 'City', rating: 5 },
            { quote: 'Ask your regular customers if you may share what they told you.', name: 'Customer name', detail: 'City', rating: 5 },
        ],
    },
    variants: {
        cards: { label: 'Cards', component: Cards },
        single: { label: 'One large quote', component: Single },
        carousel: { label: 'Slider', component: Carousel },
        stars: { label: 'Cards with stars', component: Stars5 },
        wall: { label: 'Wall of notes', component: Wall },
        summary: { label: 'Rating summary and list', component: Summary },
    },
});
