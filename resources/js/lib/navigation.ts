import {
    BarChart3,
    Blocks,
    Boxes,
    Code2,
    FilePlus2,
    Home,
    Layers,
    LayoutTemplate,
    Mail,
    Package,
    PackagePlus,
    ReceiptText,
    Settings,
    ShoppingCart,
    Tag,
    Ticket,
    UserPlus,
    Users,
} from 'lucide-react';

import { analytics, dashboard } from '@/routes';
import { create as createCategory, index as categoriesIndex } from '@/routes/categories';
import { create as createCustomer, index as customersIndex } from '@/routes/customers';
import { create as createDiscount, index as discountsIndex } from '@/routes/discounts';
import { index as inventoryIndex } from '@/routes/inventory';
import { index as onlineStore } from '@/routes/online-store';
import { create as createOrder, index as ordersIndex } from '@/routes/orders';
import { create as createProduct, index as productsIndex } from '@/routes/products';
import { edit as storeSettings } from '@/routes/settings/store';
import type { NavItem } from '@/types';

/**
 * The dashboard's information architecture, organised by what a merchant is
 * doing rather than by database table. The sidebar and the command menu both
 * read this, so a destination is defined once.
 */
export type NavGroup = { label?: string; items: NavItem[] };

export const navGroups: NavGroup[] = [
    {
        items: [{ title: 'Overview', href: dashboard(), icon: Home }],
    },
    {
        label: 'Sell',
        items: [
            { title: 'Orders', href: ordersIndex(), icon: ReceiptText },
            { title: 'Abandoned checkouts', href: '/abandoned-checkouts', icon: ShoppingCart },
            { title: 'Customers', href: customersIndex(), icon: Users },
            { title: 'Subscribers', href: '/subscribers', icon: Mail },
            { title: 'Discounts', href: discountsIndex(), icon: Tag },
        ],
    },
    {
        label: 'Catalogue',
        items: [
            { title: 'Products', href: productsIndex(), icon: Package },
            { title: 'Categories', href: categoriesIndex(), icon: Layers },
            { title: 'Stock', href: inventoryIndex(), icon: Boxes },
        ],
    },
    {
        label: 'Storefront',
        items: [
            { title: 'Design', href: onlineStore(), icon: LayoutTemplate },
            { title: 'Apps', href: '/apps', icon: Blocks },
        ],
    },
    {
        label: 'Insights',
        items: [{ title: 'Reports', href: analytics(), icon: BarChart3 }],
    },
    // Last: for people who build themes and blocks, not for running a store.
    {
        label: 'Build',
        items: [{ title: 'Developers', href: '/developers', icon: Code2 }],
    },
];

export const settingsNav: NavItem = { title: 'Settings', href: storeSettings(), icon: Settings };

/** Things a merchant creates, offered from the "Create" menu and the command menu. */
export const createActions: NavItem[] = [
    { title: 'New product', href: createProduct(), icon: PackagePlus },
    { title: 'New order', href: createOrder(), icon: FilePlus2 },
    { title: 'New discount', href: createDiscount(), icon: Ticket },
    { title: 'New category', href: createCategory(), icon: Layers },
    { title: 'New customer', href: createCustomer(), icon: UserPlus },
];
