import { Head } from '@inertiajs/react';
import { Gift, ShoppingBag, Sparkles, UserPlus } from 'lucide-react';

import { Container, Heading, SfButton } from '../components/ui';
import { t } from '../locale';
import { StorefrontRenderer } from '../renderer/StorefrontRenderer';
import type { StorefrontPageProps } from '../types';

type Props = Pick<StorefrontPageProps, 'store' | 'fonts' | 'cart' | 'customer' | 'tokens' | 'regions' | 'context' | 'page' | 'locale' | 'widgets'> & {
    rewards: {
        accounts: 'optional' | 'required' | 'off';
        customer: { name: string | null; balance: number } | null;
        per100: number;
        signupBonus: number;
        coinsPerRupee: number;
        minRedeem: number;
        history: { points: number; note: string | null; date: string }[];
    };
};

/** The page behind the Rewards button: what coins are, how to earn and spend them, and the shopper's own balance and history. */
export default function Rewards(props: Props) {
    const { rewards: r } = props;
    const worth = Math.floor((r.minRedeem * 100) / r.coinsPerRupee) / 100;

    return (
        <>
            <Head title="Rewards">
                <meta name="robots" content="noindex" />
            </Head>
            <StorefrontRenderer pageProps={{ ...props, context: props.context ?? {} }}>
                <section data-bg="brand" className="bg-sf-brand text-sf-brand-contrast">
                    <Container className="py-14 text-center">
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-bold tracking-wider uppercase">
                            <Sparkles className="size-3.5" aria-hidden="true" /> {props.store?.name} {t('Rewards')}
                        </span>
                        <Heading level={1} className="mx-auto mt-4 max-w-2xl !text-3xl sm:!text-4xl">
                            {r.customer ? t('You have {n} coins', { n: r.customer.balance }) : t('Shop, earn coins, save on your next order')}
                        </Heading>
                        <p className="mx-auto mt-3 max-w-xl opacity-90">
                            {r.customer ? t('Every {n} coins take ₹{m} off your next order.', { n: r.coinsPerRupee * 100, m: 100 }) : t('Every {n} coins take ₹{m} off. Free to join.', { n: r.coinsPerRupee * 100, m: 100 })}
                        </p>
                        {!r.customer && r.accounts !== 'off' && (
                            <div className="mt-6 flex flex-wrap justify-center gap-3">
                                <SfButton link={{ kind: 'url', href: '/account/register?next=/rewards' }} variant="secondary">
                                    {t('Join now')}
                                </SfButton>
                                <SfButton link={{ kind: 'url', href: '/account/login?next=/rewards' }} variant="secondary">
                                    {t('Log in')}
                                </SfButton>
                            </div>
                        )}
                    </Container>
                </section>

                <Container className="max-w-4xl py-12">
                    <h2 className="text-center text-xl font-bold">{t('Ways to earn')}</h2>
                    <div className="mt-6 grid gap-4 sm:grid-cols-2">
                        {r.per100 > 0 && (
                            <div className="rounded-sf-lg border border-current/15 p-5 text-center">
                                <ShoppingBag className="mx-auto size-7 text-sf-brand-text" aria-hidden="true" />
                                <p className="mt-3 font-semibold">{t('Shop')}</p>
                                <p className="mt-1 text-sm text-sf-muted">{t('{n} coins for every ₹100 you spend', { n: r.per100 })}</p>
                            </div>
                        )}
                        {r.signupBonus > 0 && r.accounts !== 'off' && (
                            <div className="rounded-sf-lg border border-current/15 p-5 text-center">
                                <UserPlus className="mx-auto size-7 text-sf-brand-text" aria-hidden="true" />
                                <p className="mt-3 font-semibold">{t('Create an account')}</p>
                                <p className="mt-1 text-sm text-sf-muted">{t('{n} coins welcome bonus', { n: r.signupBonus })}</p>
                            </div>
                        )}
                    </div>

                    <h2 className="mt-12 text-center text-xl font-bold">{t('How to use your coins')}</h2>
                    <ol className="mx-auto mt-6 grid max-w-3xl gap-4 sm:grid-cols-3">
                        {[
                            [t('Collect'), t('Earn coins as you shop. They are added once your order is paid.')],
                            [t('Spend'), t('At your cart, tap Use coins. You need at least {n} coins (worth ₹{m}).', { n: r.minRedeem, m: worth })],
                            [t('Save'), t('The coins turn into money off that order. Cancel the order and they come back.')],
                        ].map(([title, text], i) => (
                            <li key={i} className="rounded-sf-lg bg-sf-subtle p-5">
                                <span className="flex size-8 items-center justify-center rounded-full bg-sf-brand text-sm font-bold text-sf-brand-contrast">{i + 1}</span>
                                <p className="mt-3 font-semibold">{title}</p>
                                <p className="mt-1 text-sm text-sf-muted">{text}</p>
                            </li>
                        ))}
                    </ol>

                    {r.customer && (
                        <section className="mt-12" aria-label={t('Your coin history')}>
                            <h2 className="flex items-center gap-2 text-xl font-bold">
                                <Gift className="size-5" aria-hidden="true" /> {t('Your coin history')}
                            </h2>
                            {r.history.length === 0 ? (
                                <p className="mt-3 text-sm text-sf-muted">{t('Nothing yet. Your first order will show up here.')}</p>
                            ) : (
                                <ul className="mt-4 divide-y divide-current/10 rounded-sf-lg border border-current/15 text-sm">
                                    {r.history.map((h, i) => (
                                        <li key={i} className="flex items-center justify-between gap-4 px-4 py-3">
                                            <span>
                                                <span className="block font-medium">{h.note ?? t('Coins')}</span>
                                                <span className="block text-xs text-sf-muted">{new Date(h.date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' })}</span>
                                            </span>
                                            <span className={h.points > 0 ? 'font-bold text-emerald-700' : 'font-bold text-sf-muted'}>
                                                {h.points > 0 ? '+' : ''}
                                                {h.points}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                    )}
                </Container>
            </StorefrontRenderer>
        </>
    );
}
