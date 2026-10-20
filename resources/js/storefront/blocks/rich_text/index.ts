import { defineBlock, f } from '../../defineBlock';
import { Narrow, SideHeading, Wide } from './variants';
import { Callout, Columns, Quote } from './more';

export type RichTextProps = {
    heading?: string;
    body?: string;
};

export default defineBlock<RichTextProps>({
    type: 'rich_text',
    label: 'Text',
    description: 'A heading and paragraphs. Good for About, policies and contact details.',
    category: 'content',
    fields: {
        heading: f.text('Heading'),
        body: f.textarea('Text', { max: 6000 }),
    },
    defaultProps: { heading: 'A note from us', body: 'Use this space for anything worth saying in a few lines: a welcome, your promise, or what makes your store different.' },
    variants: {
        narrow: { label: 'Narrow column', component: Narrow },
        wide: { label: 'Wide', component: Wide },
        side_heading: { label: 'Heading on the side', component: SideHeading },
        callout: { label: 'Highlighted box', component: Callout },
        columns: { label: 'Two columns', component: Columns },
        quote: { label: 'Large quote', component: Quote },
    },
});
