import { Clock, Mail, MapPin, Phone } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

import { Container, cx, Eyebrow, Heading } from '../../components/ui';
import type { BlockProps } from '../../types';
import type { ContactInfoProps } from './index';

type Row = { icon: LucideIcon; label: string; body: ReactNode };

/** Only the details the merchant filled in. Phone and email become tap-to-call and tap-to-write links. */
function rows(props: ContactInfoProps): Row[] {
    const out: Row[] = [];
    const digits = (props.phone ?? '').replace(/\D/g, '');
    const national = digits.length === 12 && digits.startsWith('91') ? digits.slice(2) : digits;
    const email = (props.email ?? '').trim();

    if (props.address?.trim()) {
        out.push({ icon: MapPin, label: 'Visit us', body: <span className="whitespace-pre-line">{props.address}</span> });
    }

    if (props.phone?.trim()) {
        out.push({
            icon: Phone,
            label: 'Call us',
            body: /^[6-9]\d{9}$/.test(national) ? (
                <a href={`tel:+91${national}`} className="hover:underline">
                    {props.phone}
                </a>
            ) : (
                <span>{props.phone}</span>
            ),
        });
    }

    if (email) {
        out.push({
            icon: Mail,
            label: 'Email us',
            body: /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ? (
                <a href={`mailto:${email}`} className="break-all hover:underline">
                    {email}
                </a>
            ) : (
                <span>{email}</span>
            ),
        });
    }

    if (props.hours?.trim()) {
        out.push({ icon: Clock, label: 'Opening hours', body: <span className="whitespace-pre-line">{props.hours}</span> });
    }

    return out;
}

function Head({ props, center }: { props: ContactInfoProps; center?: boolean }) {
    return (
        <div className={cx('flex flex-col gap-2', center && 'mx-auto mb-10 max-w-2xl items-center text-center')}>
            <Eyebrow>{props.eyebrow}</Eyebrow>
            {props.heading && <Heading level={2}>{props.heading}</Heading>}
            {props.text && <p className="text-base text-sf-muted">{props.text}</p>}
        </div>
    );
}

export function Cards({ props }: BlockProps<ContactInfoProps>) {
    const list = rows(props);

    return (
        <Container>
            <Head props={props} center />
            {list.length > 0 && (
                <ul className={cx('grid gap-4 sm:grid-cols-2', list.length >= 4 ? 'lg:grid-cols-4' : list.length === 3 ? 'lg:grid-cols-3' : '')}>
                    {list.map((r) => (
                        <li key={r.label} className="rounded-sf-lg border border-current/10 bg-sf-surface p-6 text-sf-ink shadow-sm">
                            <span className="flex size-11 items-center justify-center rounded-full bg-sf-brand/10 text-sf-brand-text">
                                <r.icon className="size-5" />
                            </span>
                            <p className="mt-4 text-sm font-semibold tracking-wide text-sf-muted uppercase">{r.label}</p>
                            <div className="mt-1 text-[15px] leading-relaxed">{r.body}</div>
                        </li>
                    ))}
                </ul>
            )}
        </Container>
    );
}

export function Split({ props }: BlockProps<ContactInfoProps>) {
    const list = rows(props);

    return (
        <Container className="grid gap-8 md:grid-cols-[1fr_1.3fr] md:gap-16">
            <Head props={props} />
            <ul className="divide-y divide-current/10 border-y border-current/10">
                {list.map((r) => (
                    <li key={r.label} className="flex gap-4 py-5">
                        <r.icon className="mt-0.5 size-5 shrink-0 text-sf-brand-text" />
                        <div>
                            <p className="text-sm font-semibold tracking-wide text-sf-muted uppercase">{r.label}</p>
                            <div className="mt-1 text-[15px] leading-relaxed">{r.body}</div>
                        </div>
                    </li>
                ))}
            </ul>
        </Container>
    );
}

export function Simple({ props }: BlockProps<ContactInfoProps>) {
    const list = rows(props);

    return (
        <Container className="max-w-xl">
            <Head props={props} />
            <ul className="mt-6 grid gap-4">
                {list.map((r) => (
                    <li key={r.label} className="flex items-start gap-3 text-[15px]">
                        <r.icon className="mt-0.5 size-5 shrink-0 text-sf-brand-text" />
                        <div>{r.body}</div>
                    </li>
                ))}
            </ul>
        </Container>
    );
}
