import { defineBlock, f } from '../../defineBlock';
import type { SfImageValue, SfLinkValue } from '../../types';
import { Offset, Trio, Words } from './variants';

export type CollageProps = {
    eyebrow?: string;
    heading: string;
    text?: string;
    cta?: { label: string; link: SfLinkValue };
    images: { image?: SfImageValue }[];
};

export default defineBlock<CollageProps>({
    type: 'collage',
    label: 'Picture collage',
    description: 'Two or three pictures arranged with a story beside them. Good for a lookbook or a brand moment.',
    category: 'content',
    fields: {
        eyebrow: f.text('Small heading above'),
        heading: f.text('Heading', { max: 90 }),
        text: f.textarea('Text', { max: 400 }),
        cta: f.group('Button', { label: f.text('Button text'), link: f.link('Goes to') }, { label: 'Learn more', link: { kind: 'home' } }),
        images: f.list('Pictures', { image: f.image('Image') }, {}, { itemLabel: 'picture', max: 3 }),
    },
    defaultProps: { heading: 'Made for everyday', text: 'Tell the story behind your pieces here.', images: [{}, {}, {}] },
    variants: {
        offset: { label: 'Overlapping pictures', component: Offset },
        trio: { label: 'Three in a row', component: Trio },
        words: { label: 'Words over pictures', component: Words },
    },
});
