import { Head } from '@inertiajs/react';
import { Heart } from 'lucide-react';

import { Container, Heading, ProductCard, SfButton } from '../components/ui';
import { t } from '../locale';
import { StorefrontRenderer } from '../renderer/StorefrontRenderer';
import type { ProductCardData, StorefrontPageProps } from '../types';

type Props = Pick<StorefrontPageProps, 'store' | 'fonts' | 'cart' | 'customer' | 'tokens' | 'regions' | 'context' | 'page' | 'locale' | 'widgets' | 'apps'> & {
    wishlist: { products: ProductCardData[] };
};

/** Everything the shopper saved, as the same product cards the rest of the store uses. */
export default function Wishlist(props: Props) {
    const { products } = props.wishlist;

    return (
        <>
            <Head title={t('Wishlist')}>
                <meta name="robots" content="noindex" />
            </Head>
            <StorefrontRenderer pageProps={{ ...props, context: props.context ?? {} }}>
                <Container className="py-12">
                    <Heading level={1} className="!text-3xl sm:!text-4xl">
                        {t('Wishlist')}
                    </Heading>
                    {products.length === 0 ? (
                        <div className="mt-8 flex flex-col items-center gap-4 rounded-sf-lg bg-sf-subtle px-6 py-14 text-center">
                            <Heart className="size-9 text-sf-muted" aria-hidden="true" />
                            <p className="font-semibold">{t('Your wishlist is empty')}</p>
                            <p className="max-w-sm text-sm text-sf-muted">{t('Tap the heart on a product to save it here for later.')}</p>
                            <SfButton link={{ kind: 'home', href: '/' }}>{t('Start shopping')}</SfButton>
                        </div>
                    ) : (
                        <ul className="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-4">
                            {products.map((p) => (
                                <li key={p.id}>
                                    <ProductCard product={p} />
                                </li>
                            ))}
                        </ul>
                    )}
                </Container>
            </StorefrontRenderer>
        </>
    );
}
