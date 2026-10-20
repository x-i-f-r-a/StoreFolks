import { Head } from '@inertiajs/react';
import { Wallet } from 'lucide-react';

import { Container, Heading, rupees, SfButton } from '../components/ui';
import { t } from '../locale';
import { StorefrontRenderer } from '../renderer/StorefrontRenderer';
import type { StorefrontPageProps } from '../types';

type Props = Pick<StorefrontPageProps, 'store' | 'fonts' | 'cart' | 'customer' | 'tokens' | 'regions' | 'context' | 'page' | 'locale' | 'widgets'> & {
    credit: {
        accounts: 'optional' | 'required' | 'off';
        customer: { name: string | null; balance: number } | null;
        history: { amount: number; note: string | null; date: string }[];
    };
};

/** The shopper's store credit: what they hold and how it came and went. They spend it from the cart. */
export default function Credit(props: Props) {
    const { credit: c } = props;

    return (
        <>
            <Head title={t('Store credit')}>
                <meta name="robots" content="noindex" />
            </Head>
            <StorefrontRenderer pageProps={{ ...props, context: props.context ?? {} }}>
                <Container className="max-w-2xl py-12">
                    <Heading level={1} className="!text-3xl">
                        {t('Store credit')}
                    </Heading>

                    {!c.customer ? (
                        <div className="mt-6 rounded-sf-lg bg-sf-subtle p-6 text-sm">
                            <p>{t('Log in to see your store credit.')}</p>
                            {c.accounts !== 'off' && (
                                <div className="mt-4">
                                    <SfButton link={{ kind: 'url', href: '/account/login?next=/credit' }}>{t('Log in')}</SfButton>
                                </div>
                            )}
                        </div>
                    ) : (
                        <>
                            <div data-bg="brand" className="mt-6 flex items-center gap-4 rounded-sf-lg bg-sf-brand p-6 text-sf-brand-contrast">
                                <Wallet className="size-9 shrink-0" aria-hidden="true" />
                                <div>
                                    <p className="text-sm opacity-90">{t('Your balance')}</p>
                                    <p className="text-3xl font-bold tabular-nums">{rupees(c.customer.balance)}</p>
                                </div>
                            </div>
                            <p className="mt-3 text-sm text-sf-muted">{t('At your cart, tap Use credit to take it off your order.')}</p>

                            <h2 className="mt-10 text-lg font-bold">{t('History')}</h2>
                            {c.history.length === 0 ? (
                                <p className="mt-3 text-sm text-sf-muted">{t('Nothing yet.')}</p>
                            ) : (
                                <ul className="mt-3 divide-y divide-current/10 rounded-sf-lg border border-current/15 text-sm">
                                    {c.history.map((h, i) => (
                                        <li key={i} className="flex items-center justify-between gap-4 px-4 py-3">
                                            <span>
                                                <span className="block font-medium">{h.note ?? t('Store credit')}</span>
                                                <span className="block text-xs text-sf-muted">{new Date(h.date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })}</span>
                                            </span>
                                            <span className={h.amount > 0 ? 'font-bold text-emerald-700' : 'font-bold text-sf-muted'}>
                                                {h.amount > 0 ? '+' : '-'}
                                                {rupees(Math.abs(h.amount))}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </>
                    )}
                </Container>
            </StorefrontRenderer>
        </>
    );
}
