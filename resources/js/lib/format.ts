const inr = new Intl.NumberFormat('en-IN', {
    style: 'currency',
    currency: 'INR',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

const inrWhole = new Intl.NumberFormat('en-IN', {
    style: 'currency',
    currency: 'INR',
    maximumFractionDigits: 0,
});

/** Format integer paise as ₹1,234.50 */
export function formatMoney(paise: number | null | undefined): string {
    return inr.format((paise ?? 0) / 100);
}

/** Compact rupees for dashboards: ₹1,23,456 */
export function formatMoneyWhole(paise: number | null | undefined): string {
    return inrWhole.format((paise ?? 0) / 100);
}

/** Paise to an editable rupee string: 12050 -> "120.50" */
export function toRupees(paise: number | null | undefined): string {
    if (paise === null || paise === undefined) {
        return '';
    }

    return (paise / 100).toFixed(2);
}

/** Rupee string to integer paise. Empty string gives null. */
export function toPaise(rupees: string | number | null | undefined): number | null {
    if (rupees === '' || rupees === null || rupees === undefined) {
        return null;
    }

    const n = Number(rupees);

    return Number.isFinite(n) ? Math.round(n * 100) : null;
}

export function formatDate(value: string | null | undefined, withTime = false): string {
    if (!value) {
        return '';
    }

    return new Date(value).toLocaleString('en-IN', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        ...(withTime ? { hour: 'numeric', minute: '2-digit' } : {}),
    });
}

export function initials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((p) => p[0]?.toUpperCase())
        .join('');
}
