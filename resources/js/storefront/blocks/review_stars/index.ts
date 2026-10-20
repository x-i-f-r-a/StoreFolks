import { defineBlock, f } from '../../defineBlock';
import { Badge, Detailed, Inline } from './variants';

export type ReviewStarsProps = {
    emptyText?: string;
};

export default defineBlock<ReviewStarsProps>({
    type: 'review_stars',
    label: 'Star rating',
    description: 'The average rating and number of reviews for the product, shown only once it has real reviews.',
    category: 'social-proof',
    appId: 'reviews',
    fields: {
        emptyText: f.text('Text when there are no reviews yet (leave empty to show nothing)'),
    },
    defaultProps: {},
    variants: {
        inline: { label: 'Stars and count', component: Inline },
        badge: { label: 'Rounded badge', component: Badge },
        detailed: { label: 'Large with the spread of ratings', component: Detailed },
    },
});
