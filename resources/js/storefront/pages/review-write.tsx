import { Head } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';

import { ReviewFields } from '../blocks/review_form/variants';
import { Container, Heading, SfButton } from '../components/ui';
import { StorefrontRenderer } from '../renderer/StorefrontRenderer';
import type { StorefrontPageProps } from '../types';

type Props = Pick<StorefrontPageProps, 'store' | 'fonts' | 'cart' | 'customer' | 'tokens' | 'regions' | 'context' | 'page'> & {
    review: { token: string; done: boolean; product: { title: string; image: string | null; href: string }; name: string; photos: boolean; held: boolean };
};

/** The page an emailed review link opens: one product, one form, no account needed. */
export default function ReviewWrite(props: Props) {
    const { review } = props;

    return (
        <>
            <Head title={`Review ${review.product.title}`}>
                <meta name="robots" content="noindex" />
            </Head>
            <StorefrontRenderer pageProps={{ ...props, context: props.context ?? {} }}>
                <Container className="max-w-xl py-12">
                    <div className="mb-8 flex items-center gap-4">
                        {review.product.image && <img src={review.product.image} alt="" className="size-20 rounded-sf object-cover" />}
                        <div>
                            <p className="text-sm text-sf-muted">Your review of</p>
                            <Heading level={1} className="!text-2xl">
                                {review.product.title}
                            </Heading>
                        </div>
                    </div>
                    {review.done ? (
                        <div role="status" className="grid gap-4 rounded-sf-lg bg-sf-subtle p-6">
                            <p className="flex items-start gap-2 font-semibold">
                                <CheckCircle2 className="mt-0.5 size-5 shrink-0" aria-hidden="true" /> Thank you for your review!
                            </p>
                            <p className="text-sm text-sf-muted">{review.held ? 'It will appear on the product page once the store has read it.' : 'It is now on the product page.'}</p>
                            <div>
                                <SfButton link={{ kind: 'url', href: review.product.href }} variant="secondary">
                                    Back to the product
                                </SfButton>
                            </div>
                        </div>
                    ) : (
                        <ReviewFields action={`/reviews/write/${review.token}`} photos={review.photos} held={review.held} defaultName={review.name} needEmail={false} />
                    )}
                </Container>
            </StorefrontRenderer>
        </>
    );
}
