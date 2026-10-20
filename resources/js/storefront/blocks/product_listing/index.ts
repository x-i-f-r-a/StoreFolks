import { defineBlock, f } from '../../defineBlock';
import { Compact, Grid, List } from './variants';

export type ProductListingProps = {
    showDescription?: boolean;
    showSort?: boolean;
};

export default defineBlock<ProductListingProps>({
    type: 'product_listing',
    label: 'Product list',
    description: 'The products in a category or search, with sorting and pages.',
    category: 'products',
    locked: true,
    pageType: 'category',
    fields: {
        showDescription: f.toggle('Show category description'),
        showSort: f.toggle('Show sort menu'),
    },
    defaultProps: { showDescription: true, showSort: true },
    variants: {
        grid: { label: 'Large grid', component: Grid },
        compact: { label: 'Compact grid', component: Compact },
        list: { label: 'List', component: List },
    },
});
