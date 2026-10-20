import { defineBlock, f } from '../../defineBlock';
import type { SfLinkValue } from '../../types';
import { Columns, Newsletter, Simple, Social } from './variants';

export type FooterProps = {
    about?: string;
    columns?: { title: string; links: { label: string; link: SfLinkValue }[] }[];
    links: { label: string; link: SfLinkValue }[];
    social: { label: string; link: SfLinkValue }[];
    newsletterHeading?: string;
    newsletterText?: string;
    showPayments?: boolean;
    copyright?: string;
};

const link = { label: f.text('Name', { max: 30 }), link: f.link('Goes to') };

export default defineBlock<FooterProps>({
    type: 'footer',
    label: 'Footer',
    description: 'Links, contact and newsletter, shown on every page.',
    category: 'global',
    region: 'footer',
    locked: true,
    fields: {
        about: f.textarea('About your store', { max: 300 }),
        columns: f.list('Link columns', { title: f.text('Column title', { max: 30 }), links: f.list('Links', link, { label: 'New link', link: { kind: 'home' } }, { itemLabel: 'link', max: 8 }) }, { title: 'Shop', links: [] }, { itemLabel: 'column', max: 4 }),
        links: f.list('Quick links', link, { label: 'New link', link: { kind: 'home' } }, { itemLabel: 'link', max: 10 }),
        social: f.list('Social and contact', link, { label: 'Instagram', link: { kind: 'url', value: '' } }, { itemLabel: 'link', max: 6 }),
        newsletterHeading: f.text('Newsletter heading'),
        newsletterText: f.text('Newsletter text'),
        showPayments: f.toggle('Show accepted payment methods'),
        copyright: f.text('Copyright line'),
    },
    defaultProps: { links: [], social: [], columns: [], showPayments: true },
    variants: {
        simple: { label: 'Simple', component: Simple },
        columns: { label: 'Link columns', component: Columns },
        newsletter: { label: 'Newsletter and columns', component: Newsletter },
        social: { label: 'Centred with social links', component: Social },
    },
});
