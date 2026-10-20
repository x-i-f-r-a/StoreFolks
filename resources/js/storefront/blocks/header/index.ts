import { defineBlock, f } from '../../defineBlock';
import type { HeaderProps } from './parts';
import { Bold, Centered, Classic, Mega, Minimal } from './variants';

export type { HeaderProps };

const link = { label: f.text('Name', { max: 30 }), link: f.link('Goes to') };

export default defineBlock<HeaderProps>({
    type: 'header',
    label: 'Header',
    description: 'Your logo, menu, search and cart, shown on every page.',
    category: 'global',
    region: 'header',
    locked: true,
    fields: {
        logoText: f.text('Store name'),
        logo: f.image('Logo'),
        showSearch: f.toggle('Show search'),
        searchPlaceholder: f.text('Search box text'),
        links: f.list(
            'Menu',
            {
                ...link,
                children: f.list('Dropdown links', link, { label: 'Sub link', link: { kind: 'home' } }, { itemLabel: 'link', max: 12 }),
                feature: f.group('Featured picture in the menu (mega menu)', { image: f.image('Image'), heading: f.text('Title'), link: f.link('Goes to') }, { heading: '', link: { kind: 'home' } }),
            },
            { label: 'New link', link: { kind: 'home' }, children: [] },
            { itemLabel: 'link', max: 8 },
        ),
    },
    defaultProps: { logoText: '', showSearch: true, searchPlaceholder: 'Search products', links: [] },
    variants: {
        classic: { label: 'Classic with search', component: Classic },
        centered: { label: 'Centred logo', component: Centered },
        mega: { label: 'Mega menu', component: Mega },
        minimal: { label: 'Minimal', component: Minimal },
        bold: { label: 'Logo, search and dark menu bar', component: Bold },
    },
});
