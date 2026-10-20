import { alignClass, Container, cx, Heading } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { RichTextProps } from './index';

/** Plain text split on blank lines into paragraphs. No HTML is ever rendered. */
function Paragraphs({ text, className }: { text?: string; className?: string }) {
    const parts = (text ?? '').split(/\n{2,}/).filter((p) => p.trim());

    return (
        <div className={cx('space-y-4', className)}>
            {parts.map((p, i) => (
                <p key={i} className="whitespace-pre-line leading-relaxed text-sf-muted">
                    {p}
                </p>
            ))}
        </div>
    );
}

export function Narrow({ props, style }: BlockProps<RichTextProps>) {
    return (
        <Container className="max-w-2xl">
            <div className={cx('flex flex-col', alignClass(style))}>
                {props.heading && <Heading level={1} className="mb-6 !text-3xl sm:!text-4xl">{props.heading}</Heading>}
                <Paragraphs text={props.body} />
            </div>
        </Container>
    );
}

export function Wide({ props, style }: BlockProps<RichTextProps>) {
    return (
        <Container>
            <div className={cx('flex flex-col', alignClass(style))}>
                {props.heading && <Heading level={2} className="mb-6">{props.heading}</Heading>}
                <Paragraphs text={props.body} className="max-w-none" />
            </div>
        </Container>
    );
}

export function SideHeading({ props }: BlockProps<RichTextProps>) {
    return (
        <Container className="grid gap-6 md:grid-cols-[1fr_2fr] md:gap-12">
            {props.heading ? <Heading level={2}>{props.heading}</Heading> : <span />}
            <Paragraphs text={props.body} />
        </Container>
    );
}
