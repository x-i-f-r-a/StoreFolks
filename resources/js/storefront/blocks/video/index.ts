import { defineBlock, f } from '../../defineBlock';
import type { SfImageValue } from '../../types';
import { Hero, Inline, Side } from './variants';

export type VideoProps = {
    eyebrow?: string;
    heading?: string;
    text?: string;
    url?: string;
    poster?: SfImageValue;
};

export default defineBlock<VideoProps>({
    type: 'video',
    label: 'Video',
    description: 'A YouTube or Vimeo video. It only loads when the shopper presses play, so the page stays fast.',
    category: 'content',
    fields: {
        eyebrow: f.text('Small heading above'),
        heading: f.text('Heading'),
        text: f.text('Text'),
        url: f.text('YouTube or Vimeo link', { placeholder: 'https://www.youtube.com/watch?v=...' }),
        poster: f.image('Cover picture'),
    },
    defaultProps: { heading: 'See how we make it', url: '' },
    variants: {
        inline: { label: 'Centred', component: Inline },
        hero: { label: 'Full width cover', component: Hero, flush: true },
        side: { label: 'Text beside video', component: Side },
    },
});
