import { defineBlock, f } from '../../defineBlock';
import type { SfLinkValue } from '../../types';
import { Marquee, Rotating, Static } from './variants';

export type AnnouncementProps = {
    messages: { text: string; link?: SfLinkValue }[];
};

export default defineBlock<AnnouncementProps>({
    type: 'announcement_bar',
    label: 'Announcement bar',
    description: 'A slim strip above the header for offers, free shipping or launch news.',
    category: 'global',
    region: 'announcement_bar',
    fields: {
        messages: f.list('Messages', { text: f.text('Message', { max: 100 }), link: f.link('Goes to (optional)') }, { text: 'Free shipping on orders above ₹999' }, { itemLabel: 'message', max: 6 }),
    },
    defaultProps: { messages: [] },
    variants: {
        static: { label: 'One message', component: Static },
        rotating: { label: 'Rotating messages', component: Rotating },
        marquee: { label: 'Scrolling strip', component: Marquee },
    },
});
