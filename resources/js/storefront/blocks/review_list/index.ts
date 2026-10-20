import { defineBlock, f } from '../../defineBlock';
import { Grid, List, SummaryFirst } from './variants';

export type ReviewListProps = {
    heading?: string;
};

export default defineBlock<ReviewListProps>({
    type: 'review_list',
    label: 'Customer reviews',
    description: 'The reviews for this product: average and star bars, filters (stars, photos, verified), customer photos, sorting and paging. Shows only reviews you have approved.',
    category: 'social-proof',
    appId: 'reviews',
    fields: {
        heading: f.text('Heading'),
    },
    defaultProps: { heading: 'Customer reviews' },
    variants: {
        list: { label: 'Rating banner on top (Flipkart style)', component: List },
        grid: { label: 'Cards in two columns', component: Grid },
        summary_first: { label: 'Summary beside the reviews (Amazon style)', component: SummaryFirst },
    },
});
