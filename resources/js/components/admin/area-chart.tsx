import { useId } from 'react';

import { formatMoneyWhole } from '@/lib/format';

type Point = { date: string; sales: number; orders: number };

/** Smooth line through the points (Catmull-Rom turned into cubic curves). */
function curve(points: [number, number][]): string {
    if (points.length < 2) {
        return '';
    }

    let d = `M${points[0][0]},${points[0][1]}`;

    for (let i = 0; i < points.length - 1; i++) {
        const p0 = points[i - 1] ?? points[i];
        const p1 = points[i];
        const p2 = points[i + 1];
        const p3 = points[i + 2] ?? p2;
        // Keep control points between the two neighbours' heights so the line never dips below zero or overshoots a peak.
        const lo = Math.min(p1[1], p2[1]);
        const hi = Math.max(p1[1], p2[1]);
        const c1: [number, number] = [p1[0] + (p2[0] - p0[0]) / 6, Math.min(hi, Math.max(lo, p1[1] + (p2[1] - p0[1]) / 6))];
        const c2: [number, number] = [p2[0] - (p3[0] - p1[0]) / 6, Math.min(hi, Math.max(lo, p2[1] - (p3[1] - p1[1]) / 6))];
        d += ` C${c1[0].toFixed(1)},${c1[1].toFixed(1)} ${c2[0].toFixed(1)},${c2[1].toFixed(1)} ${p2[0]},${p2[1]}`;
    }

    return d;
}

function useScale(values: number[], w: number, h: number, pad: number) {
    const max = Math.max(1, ...values);
    const step = values.length > 1 ? w / (values.length - 1) : w;

    return values.map((v, i): [number, number] => [Number((i * step).toFixed(1)), Number((h - pad - (v / max) * (h - pad * 2)).toFixed(1))]);
}

/** Daily sales as a soft area chart with a few labelled dates. Dependency-free SVG. */
export function AreaChart({ series }: { series: Point[] }) {
    const id = useId();
    const w = 640;
    const h = 220;
    const total = series.reduce((s, p) => s + p.sales, 0);
    const points = useScale(
        series.map((p) => p.sales),
        w,
        h,
        14,
    );
    const line = curve(points);
    const area = points.length > 1 ? `${line} L${w},${h} L0,${h} Z` : '';
    const ticks = [0, Math.floor((series.length - 1) / 2), series.length - 1].filter((v, i, a) => a.indexOf(v) === i);
    const short = (d?: string) => (d ? new Date(`${d}T00:00:00`).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' }) : '');

    return (
        <figure>
            <svg viewBox={`0 0 ${w} ${h + 24}`} className="h-auto w-full overflow-visible" role="img" aria-label={`Daily sales, total ${formatMoneyWhole(total)}`}>
                <defs>
                    <linearGradient id={id} x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" className="[stop-color:var(--brand)]" stopOpacity="0.32" />
                        <stop offset="100%" className="[stop-color:var(--brand)]" stopOpacity="0" />
                    </linearGradient>
                </defs>
                {[0.25, 0.5, 0.75].map((f) => (
                    <line key={f} x1={0} x2={w} y1={h - h * f} y2={h - h * f} className="stroke-border" strokeDasharray="3 5" />
                ))}
                <line x1={0} x2={w} y1={h} y2={h} className="stroke-border" />
                {area && <path d={area} fill={`url(#${id})`} />}
                {line && <path d={line} fill="none" className="stroke-brand" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" />}
                {points.map(([x, y], i) =>
                    series[i].sales > 0 ? (
                        <circle key={series[i].date} cx={x} cy={y} r="3.5" className="fill-card stroke-brand" strokeWidth="2">
                            <title>{`${series[i].date}: ${formatMoneyWhole(series[i].sales)} · ${series[i].orders} order${series[i].orders === 1 ? '' : 's'}`}</title>
                        </circle>
                    ) : null,
                )}
                {ticks.map((i) => (
                    <text key={i} x={i === 0 ? 0 : i === series.length - 1 ? w : (points[i]?.[0] ?? 0)} y={h + 18} textAnchor={i === 0 ? 'start' : i === series.length - 1 ? 'end' : 'middle'} className="fill-muted-foreground text-[11px]">
                        {short(series[i]?.date)}
                    </text>
                ))}
            </svg>
        </figure>
    );
}

/** A tiny trend line for a stat card. */
export function Sparkline({ values, className }: { values: number[]; className?: string }) {
    const w = 96;
    const h = 32;
    const points = useScale(values, w, h, 3);

    if (points.length < 2 || values.every((v) => v === 0)) {
        return <div className={className} aria-hidden="true" />;
    }

    return (
        <svg viewBox={`0 0 ${w} ${h}`} className={className} aria-hidden="true" preserveAspectRatio="none">
            <path d={curve(points)} fill="none" className="stroke-brand" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" vectorEffect="non-scaling-stroke" />
        </svg>
    );
}
