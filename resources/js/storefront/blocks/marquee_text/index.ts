import { defineBlock, f } from '../../defineBlock';
import { Bold, Outline, Strip } from './variants';

export type MarqueeTextProps = {
    items: { text: string }[];
};

export default defineBlock<MarqueeTextProps>({
    type: 'marquee_text',
    label: 'Scrolling text',
    description: 'A big moving line of words, popular for streetwear and bold brands.',
    category: 'content',
    fields: {
        items: f.list('Words or phrases', { text: f.text('Text', { max: 40 }) }, { text: 'New drop' }, { itemLabel: 'phrase', max: 8 }),
    },
    defaultProps: { items: [{ text: 'New drop' }, { text: 'Free shipping' }, { text: 'Limited stock' }] },
    variants: {
        bold: { label: 'Bold and filled', component: Bold, flush: true },
        outline: { label: 'Outlined letters', component: Outline, flush: true },
        strip: { label: 'Slim strip', component: Strip, flush: true },
    },
});
