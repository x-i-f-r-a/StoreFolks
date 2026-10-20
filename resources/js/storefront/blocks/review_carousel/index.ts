import { defineBlock, f } from '../../defineBlock';
import { Cards, Quotes, Strip } from './variants';

export type ReviewCarouselProps = {
    eyebrow?: string;
    heading?: string;
    limit?: number;
};

export default defineBlock<ReviewCarouselProps>({
    type: 'review_carousel',
    label: 'What customers say',
    description: 'Your best recent reviews (4 and 5 stars you approved) from across the store. Real reviews only: nothing shows until you have some.',
    category: 'social-proof',
    appId: 'reviews',
    fields: {
        eyebrow: f.text('Small heading above'),
        heading: f.text('Heading'),
        limit: f.number('How many to show', { min: 1, max: 12 }),
    },
    defaultProps: { heading: 'What customers say', limit: 6 },
    variants: {
        cards: { label: 'Cards', component: Cards },
        quotes: { label: 'Large quotes', component: Quotes },
        strip: { label: 'Scrolling strip', component: Strip },
    },
});
