import { NewsletterForm } from '../../components/newsletter-form';
import { Container, Eyebrow, Heading, Img } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { NewsletterProps } from './index';

/** A picture on one side, the sign-up on the other, in one rounded card. */
export function Split({ props }: BlockProps<NewsletterProps>) {
    return (
        <Container>
            <div className="grid overflow-hidden rounded-sf-lg bg-sf-subtle text-sf-ink md:grid-cols-2">
                <Img image={props.image} ratio="aspect-[16/9] md:aspect-auto md:min-h-[22rem]" className="!h-full" />
                <div className="flex flex-col justify-center gap-3 p-7 sm:p-12">
                    <Eyebrow>{props.eyebrow}</Eyebrow>
                    <Heading level={2}>{props.heading}</Heading>
                    {props.text && <p className="text-base text-sf-muted">{props.text}</p>}
                    <NewsletterForm placeholder={props.placeholder} button={props.button} className="mt-3" />
                </div>
            </div>
        </Container>
    );
}

/** A dark, centred card that floats over a tinted band. */
export function Floating({ props }: BlockProps<NewsletterProps>) {
    return (
        <div className="bg-sf-subtle py-2">
            <Container className="max-w-3xl">
                <div data-bg="dark" className="flex flex-col items-center gap-3 rounded-sf-lg bg-sf-dark p-8 text-center text-sf-dark-ink shadow-xl sm:p-12">
                    <Eyebrow>{props.eyebrow}</Eyebrow>
                    <Heading level={2}>{props.heading}</Heading>
                    {props.text && <p className="max-w-md text-base opacity-80">{props.text}</p>}
                    <NewsletterForm placeholder={props.placeholder} button={props.button} className="mt-3 w-full max-w-md" inverse />
                </div>
            </Container>
        </div>
    );
}

/** Just a line of text and the email box, small enough to sit above a footer. */
export function Slim({ props }: BlockProps<NewsletterProps>) {
    return (
        <Container className="flex flex-col items-center justify-between gap-4 border-y border-current/10 py-6 md:flex-row">
            <div className="text-center md:text-left">
                <p className="font-semibold">{props.heading}</p>
                {props.text && <p className="text-sm text-sf-muted">{props.text}</p>}
            </div>
            <NewsletterForm placeholder={props.placeholder} button={props.button} className="w-full md:max-w-md" />
        </Container>
    );
}
