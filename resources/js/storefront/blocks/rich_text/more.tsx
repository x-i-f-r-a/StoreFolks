import { alignClass, Container, cx, Heading } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { RichTextProps } from './index';

const parts = (text?: string) => (text ?? '').split(/\n{2,}/).filter((p) => p.trim());

/** Text in a tinted box, good for a note, a policy highlight or a shipping promise. */
export function Callout({ props, style }: BlockProps<RichTextProps>) {
    return (
        <Container className="max-w-3xl">
            <div className={cx('flex flex-col rounded-sf-lg border-l-4 border-sf-brand bg-sf-subtle p-6 text-sf-ink sm:p-9', alignClass(style))}>
                {props.heading && (
                    <Heading level={3} className="mb-3">
                        {props.heading}
                    </Heading>
                )}
                <div className="space-y-3">
                    {parts(props.body).map((p, i) => (
                        <p key={i} className="whitespace-pre-line leading-relaxed text-sf-muted">
                            {p}
                        </p>
                    ))}
                </div>
            </div>
        </Container>
    );
}

/** The text set large like a pull quote, centred. */
export function Quote({ props }: BlockProps<RichTextProps>) {
    const first = parts(props.body)[0];

    return (
        <Container className="max-w-4xl text-center">
            {first && <p className="sf-heading text-2xl leading-snug sm:text-4xl">&ldquo;{first}&rdquo;</p>}
            {props.heading && <p className="mt-5 text-sm font-semibold tracking-[0.18em] text-sf-muted uppercase">{props.heading}</p>}
        </Container>
    );
}

/** Two columns of running text under a heading, like a magazine article. */
export function Columns({ props }: BlockProps<RichTextProps>) {
    return (
        <Container>
            {props.heading && (
                <Heading level={2} className="mb-6 max-w-2xl">
                    {props.heading}
                </Heading>
            )}
            <div className="gap-10 space-y-4 leading-relaxed text-sf-muted md:columns-2">
                {parts(props.body).map((p, i) => (
                    <p key={i} className="break-inside-avoid whitespace-pre-line">
                        {p}
                    </p>
                ))}
            </div>
        </Container>
    );
}
