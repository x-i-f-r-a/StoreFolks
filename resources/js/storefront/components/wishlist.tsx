import { router } from '@inertiajs/react';
import { Heart } from 'lucide-react';

import { t } from '../locale';
import { useStorefront } from '../renderer/StorefrontContext';
import { cx } from './ui';

/** What the wishlist app shares with every page (nothing when the app is off). */
export const useWishlist = () => (useStorefront().apps?.wishlist ?? null) as { ids: number[]; headerIcon: boolean } | null;

/** The heart on a product card or a product page. Draws nothing unless the store has the wishlist app on. */
export function WishlistHeart({ productId, title, className }: { productId: number; title: string; className?: string }) {
    const wishlist = useWishlist();

    if (!wishlist || productId <= 0) {
        return null;
    }

    const saved = wishlist.ids.includes(productId);

    return (
        <button
            type="button"
            aria-pressed={saved}
            aria-label={saved ? t('Remove {title} from wishlist', { title }) : t('Save {title} to wishlist', { title })}
            onClick={(e) => {
                e.preventDefault();
                e.stopPropagation();
                router.post('/wishlist/toggle', { product_id: productId }, { preserveScroll: true, preserveState: true });
            }}
            className={cx('inline-flex size-9 cursor-pointer items-center justify-center rounded-full bg-sf-surface/95 text-sf-ink shadow-sm ring-1 ring-black/5 transition hover:scale-105', className)}
        >
            <Heart className={cx('size-[18px]', saved && 'fill-red-500 text-red-500')} aria-hidden="true" />
        </button>
    );
}

/** The header icon: a heart with how many products are saved. */
export function WishlistButton() {
    const wishlist = useWishlist();

    if (!wishlist?.headerIcon) {
        return null;
    }

    return (
        <a href="/wishlist" className="relative inline-flex size-11 items-center justify-center rounded-full hover:bg-sf-subtle max-sm:hidden">
            <Heart className="size-[22px]" aria-hidden="true" />
            <span className="sr-only">{t('Wishlist')}</span>
            {wishlist.ids.length > 0 && (
                <span aria-hidden="true" className="absolute top-0.5 right-0.5 flex min-w-[1.15rem] items-center justify-center rounded-full bg-sf-brand px-1 text-[11px] leading-[1.15rem] font-bold text-sf-brand-contrast">
                    {wishlist.ids.length}
                </span>
            )}
        </a>
    );
}
