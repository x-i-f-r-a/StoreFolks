export type Limits = { products: number | null; orders: number | null; storage_mb: number | null; domains: number | null };

const n = (v: number) => v.toLocaleString('en-IN');
const storage = (mb: number) => (mb >= 1024 ? `${n(Math.round((mb / 1024) * 10) / 10)} GB` : `${n(mb)} MB`);

/** One plan's limits as short lines for a pricing card. Null is shown as "Unlimited". */
export function limitLines(l: Limits): string[] {
    return [
        l.products === null ? 'Unlimited products' : `${n(l.products)} products`,
        l.orders === null ? 'Unlimited orders' : `${n(l.orders)} orders a month`,
        l.storage_mb === null ? 'Unlimited file storage' : `${storage(l.storage_mb)} of pictures and files`,
        l.domains === null ? 'Unlimited domains' : `${n(l.domains)} custom domain${l.domains === 1 ? '' : 's'}`,
    ];
}

export const usageRows: { key: keyof Limits; label: string; format: (v: number) => string }[] = [
    { key: 'products', label: 'Products', format: n },
    { key: 'orders', label: 'Orders this month', format: n },
    { key: 'storage_mb', label: 'File storage', format: storage },
    { key: 'domains', label: 'Custom domains', format: n },
];
