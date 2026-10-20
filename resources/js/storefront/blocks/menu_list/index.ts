import { defineBlock, f } from '../../defineBlock';
import { Elegant, Ordering, Photos, Rows } from './variants';

export type MenuListProps = {
    heading?: string;
    subheading?: string;
    limit?: number;
};

export default defineBlock<MenuListProps>({
    type: 'menu_list',
    label: 'Menu',
    description: 'Your whole menu on one page: a sticky bar of sections, a search box and every dish with a quick add button. Sections come from your categories.',
    category: 'products',
    verticals: ['restaurant'],
    fields: {
        heading: f.text('Heading'),
        subheading: f.text('Text under the heading'),
        limit: f.number('Most dishes per section', { min: 1, max: 60 }),
    },
    defaultProps: { heading: 'Our menu', subheading: '', limit: 40 },
    variants: {
        ordering: { label: 'Sections left, dishes, your order on the right', component: Ordering },
        rows: { label: 'Rows with a picture on the right', component: Rows },
        photos: { label: 'Two columns with big pictures', component: Photos },
        elegant: { label: 'Printed menu with dotted prices', component: Elegant },
    },
});
