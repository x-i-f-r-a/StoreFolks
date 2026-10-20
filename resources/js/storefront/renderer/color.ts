/**
 * Colour maths for readable text. A merchant can pick any brand colour, and a pale gold or bright blue
 * that looks lovely on a button is often too faint as small text on the page. These helpers find the
 * nearest shade that stays readable, so the brand stays recognisable and the text stays legible.
 */

type Rgb = [number, number, number];

function parse(hex: string): Rgb | null {
    const m = /^#?([0-9a-f]{6})$/i.exec(hex.trim());

    if (!m) {
        return null;
    }

    const n = parseInt(m[1], 16);

    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
}

const toHex = ([r, g, b]: Rgb) => `#${[r, g, b].map((v) => Math.round(v).toString(16).padStart(2, '0')).join('')}`;

function luminance([r, g, b]: Rgb): number {
    const [lr, lg, lb] = [r, g, b].map((v) => {
        const c = v / 255;

        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * lr + 0.7152 * lg + 0.0722 * lb;
}

/** True when two colours are too alike to tell apart (a black button on a near-black footer, say). */
export function tooClose(a: string, b: string, min = 2): boolean {
    const x = parse(a);
    const y = parse(b);

    return !!x && !!y && contrast(x, y) < min;
}

export function contrast(a: Rgb, b: Rgb): number {
    const [hi, lo] = [luminance(a), luminance(b)].sort((x, y) => y - x);

    return (hi + 0.05) / (lo + 0.05);
}

/**
 * The brand colour, nudged toward `toward` (usually the text colour on light pages, or the light
 * text colour on dark ones) until it reads at 4.5:1 or better on every background given.
 * Returns the brand unchanged when it already does.
 */
export function readable(brand: string, backgrounds: string[], toward: string, min = 4.5): string {
    const fg = parse(brand);
    const target = parse(toward);
    const bgs = backgrounds.map(parse).filter((c): c is Rgb => c !== null);

    if (!fg || !target || bgs.length === 0) {
        return brand;
    }

    const ok = (c: Rgb) => bgs.every((bg) => contrast(c, bg) >= min);

    if (ok(fg)) {
        return brand;
    }

    for (let step = 1; step <= 20; step++) {
        const t = step / 20;
        const mixed: Rgb = [fg[0] + (target[0] - fg[0]) * t, fg[1] + (target[1] - fg[1]) * t, fg[2] + (target[2] - fg[2]) * t];

        if (ok(mixed)) {
            return toHex(mixed);
        }
    }

    return toward;
}
