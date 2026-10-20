import { Star } from 'lucide-react';

import { cx } from './ui';

/** Five stars, filled to the rating (halves shown). The words are for screen readers; the stars are decoration. */
export function Stars({ value, size = 'size-4', className }: { value: number; size?: string; className?: string }) {
    return (
        <span className={cx('inline-flex items-center gap-0.5', className)}>
            <span className="sr-only">{value.toFixed(1)} out of 5 stars</span>
            {[1, 2, 3, 4, 5].map((n) => {
                const fill = Math.max(0, Math.min(1, value - (n - 1)));

                return (
                    <span key={n} aria-hidden="true" className={cx('relative inline-block', size)}>
                        <Star className={cx('absolute inset-0 text-sf-muted/40', size)} />
                        <span className="absolute inset-0 overflow-hidden" style={{ width: `${fill * 100}%` }}>
                            <Star className={cx('fill-current text-amber-500', size)} />
                        </span>
                    </span>
                );
            })}
        </span>
    );
}
