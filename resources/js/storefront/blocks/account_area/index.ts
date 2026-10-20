import { defineBlock, f } from '../../defineBlock';
import { Cards, Sidebar, Tabs } from './variants';

export type AccountAreaProps = {
    heading?: string;
};

export default defineBlock<AccountAreaProps>({
    type: 'account_area',
    label: 'Customer account',
    description: 'Orders, saved addresses and profile for a logged-in shopper.',
    category: 'support',
    locked: true,
    pageType: 'account',
    fields: {
        heading: f.text('Heading'),
    },
    defaultProps: { heading: 'My account' },
    variants: {
        sidebar: { label: 'Menu on the side', component: Sidebar },
        tabs: { label: 'Tabs across the top', component: Tabs },
        cards: { label: 'Big menu cards', component: Cards },
    },
});
