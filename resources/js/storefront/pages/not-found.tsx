import { Head } from '@inertiajs/react';

import { Container, Heading, SfButton } from '../components/ui';
import { StorefrontRenderer } from '../renderer/StorefrontRenderer';
import type { StorefrontPageProps } from '../types';

export default function NotFound(props: Pick<StorefrontPageProps, 'store' | 'tokens' | 'regions'>) {
    return (
        <>
            <Head title="Page not found" />
            <StorefrontRenderer pageProps={props}>
                <Container className="py-24 text-center">
                    <p className="text-sm font-semibold text-sf-brand-text">404</p>
                    <Heading level={1} className="mt-2">
                        We could not find that page
                    </Heading>
                    <p className="mt-3 text-sf-muted">The link may be broken, or the page may have moved.</p>
                    <div className="mt-8">
                        <SfButton link={{ kind: 'home', href: '/' }}>Back to home</SfButton>
                    </div>
                </Container>
            </StorefrontRenderer>
        </>
    );
}
