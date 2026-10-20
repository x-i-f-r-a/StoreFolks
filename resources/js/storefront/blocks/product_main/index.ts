import { defineBlock, f } from '../../defineBlock';
import { GalleryBelow, GalleryLeft, GalleryStack } from './variants';

/** One part of the product's info column, in the order the merchant set (like Shopify's blocks inside a section). */
export type ProductPart = { part: string; title?: string; text?: string };

export type ProductMainProps = {
    showVendor?: boolean;
    showDescription?: boolean;
    stickyBar?: boolean;
    parts?: ProductPart[];
};

/** The column as it has always been. A store that never touched the parts list gets exactly this. */
export const DEFAULT_PARTS: ProductPart[] = ['breadcrumbs', 'title', 'price', 'options', 'buy_buttons', 'delivery', 'offers', 'promises', 'description', 'details'].map((part) => ({ part }));

export default defineBlock<ProductMainProps>({
    type: 'product_main',
    label: 'Product details',
    description: 'Photos, price, options and the add to cart button.',
    category: 'products',
    locked: true,
    pageType: 'product',
    fields: {
        showVendor: f.toggle('Show brand name'),
        showDescription: f.toggle('Show description'),
        stickyBar: f.toggle('Sticky add to cart bar on phones'),
        parts: f.list(
            'Parts of the info column (drag to reorder)',
            {
                part: f.select('Part', [
                    { value: 'breadcrumbs', label: 'Breadcrumbs' },
                    { value: 'title', label: 'Title, brand and rating' },
                    { value: 'price', label: 'Price and stock' },
                    { value: 'options', label: 'Options (size, colour)' },
                    { value: 'buy_buttons', label: 'Quantity and buy buttons' },
                    { value: 'delivery', label: 'Delivery check (PIN code)' },
                    { value: 'offers', label: 'Best offers (Offers app)' },
                    { value: 'promises', label: 'Delivery, returns and payment promises' },
                    { value: 'description', label: 'Description' },
                    { value: 'details', label: 'Product details (brand, category, SKU)' },
                    { value: 'text', label: 'Your own text' },
                    { value: 'collapsible', label: 'Collapsible tab (size guide, care, shipping)' },
                    { value: 'divider', label: 'Divider line' },
                ]),
                title: f.text('Heading (for your own text or a collapsible tab)', { max: 60 }),
                text: f.textarea('Text (for your own text or a collapsible tab)', { max: 1500 }),
            },
            { part: 'collapsible', title: 'Size guide', text: '' },
            { itemLabel: 'part', max: 16 },
        ),
    },
    defaultProps: { showVendor: true, showDescription: true, stickyBar: true, parts: DEFAULT_PARTS },
    variants: {
        gallery_left: { label: 'Thumbnails on the side', component: GalleryLeft },
        gallery_stack: { label: 'Photos stacked', component: GalleryStack },
        gallery_below: { label: 'Thumbnails below', component: GalleryBelow },
    },
});
