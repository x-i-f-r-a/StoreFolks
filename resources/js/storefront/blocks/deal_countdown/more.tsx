import { Container, Eyebrow, Heading, Img, SfButton } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { DealCountdownProps } from './index';
import { Products, Timer } from './variants';

/** A tall picture across the whole width with the timer and words laid over it. */
export function Hero({ props, data }: BlockProps<DealCountdownProps>) {
    return (
        <div>
            <div data-overlay className="relative isolate flex min-h-[26rem] items-center justify-center overflow-hidden bg-sf-dark text-white sm:min-h-[34rem]">
                <Img image={props.image} ratio="absolute inset-0 -z-10 h-full" className="!h-full" />
                <div aria-hidden="true" className="absolute inset-0 -z-10 bg-black/50" />
                <div className="mx-auto flex max-w-2xl flex-col items-center gap-5 px-6 text-center">
                    <Eyebrow>{props.eyebrow}</Eyebrow>
                    <Heading level={2}>{props.heading}</Heading>
                    {props.text && <p className="text-base text-white/85 sm:text-lg">{props.text}</p>}
                    <Timer endsAt={props.endsAt} />
                    {props.cta?.label && (
                        <SfButton link={props.cta.link} variant="inverse">
                            {props.cta.label}
                        </SfButton>
                    )}
                </div>
            </div>
            <Container>
                <Products data={data} />
            </Container>
        </div>
    );
}

/** Words and a small timer on a plain background, with the deal products underneath. */
export function Minimal({ props, data }: BlockProps<DealCountdownProps>) {
    return (
        <Container>
            <div className="flex flex-col items-center gap-4 text-center">
                <Eyebrow>{props.eyebrow}</Eyebrow>
                <Heading level={2}>{props.heading}</Heading>
                {props.text && <p className="max-w-xl text-base text-sf-muted">{props.text}</p>}
                <Timer endsAt={props.endsAt} frame="rounded-sf-lg bg-sf-dark p-3 text-sf-dark-ink" />
                {props.cta?.label && <SfButton link={props.cta.link}>{props.cta.label}</SfButton>}
            </div>
            <Products data={data} />
        </Container>
    );
}
