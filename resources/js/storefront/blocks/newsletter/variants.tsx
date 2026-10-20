import { Container, Eyebrow, Heading } from '../../components/ui';
import { NewsletterForm } from '../../components/newsletter-form';
import type { BlockProps } from '../../types';
import type { NewsletterProps } from './index';

export function Banner({ props }: BlockProps<NewsletterProps>) {
    return (
        <Container className="max-w-2xl">
            <div className="flex flex-col items-center gap-3 text-center">
                <Eyebrow>{props.eyebrow}</Eyebrow>
                <Heading level={2}>{props.heading}</Heading>
                {props.text && <p className="text-base opacity-80">{props.text}</p>}
                <NewsletterForm placeholder={props.placeholder} button={props.button} className="mt-3 w-full" inverse />
            </div>
        </Container>
    );
}

export function Card({ props }: BlockProps<NewsletterProps>) {
    return (
        <Container className="max-w-3xl">
            <div className="rounded-sf-lg border border-current/10 bg-sf-subtle p-6 text-center text-sf-ink shadow-sm sm:p-12">
                <div className="mx-auto flex max-w-xl flex-col items-center gap-3">
                    <Eyebrow>{props.eyebrow}</Eyebrow>
                    <Heading level={2}>{props.heading}</Heading>
                    {props.text && <p className="text-base text-sf-muted">{props.text}</p>}
                    <NewsletterForm placeholder={props.placeholder} button={props.button} className="mt-3 w-full" />
                </div>
            </div>
        </Container>
    );
}

export function Inline({ props }: BlockProps<NewsletterProps>) {
    return (
        <Container className="grid items-center gap-6 md:grid-cols-2 md:gap-14">
            <div className="flex flex-col gap-2">
                <Eyebrow>{props.eyebrow}</Eyebrow>
                <Heading level={2}>{props.heading}</Heading>
                {props.text && <p className="text-base text-sf-muted">{props.text}</p>}
            </div>
            <NewsletterForm placeholder={props.placeholder} button={props.button} />
        </Container>
    );
}
