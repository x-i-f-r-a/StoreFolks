import { createContext, useContext, useEffect, useState } from 'react';
import type { CSSProperties, ReactNode } from 'react';

import type { FontStacks, Tokens } from '../types';
import { readable, tooClose } from './color';

const radii: Record<Tokens['radius'], string> = {
    none: '0px',
    sm: '0.25rem',
    md: '0.5rem',
    lg: '0.875rem',
    full: '1.5rem',
};

const containers: Record<Tokens['container'], string> = {
    normal: '72rem',
    wide: '85rem',
    full: '100%',
};

/** Vertical space between sections, scaled by the theme's density. */
const spaces: Record<Tokens['density'], [string, string, string]> = {
    compact: ['1.5rem', '2.75rem', '3.75rem'],
    normal: ['2.5rem', '4.5rem', '6.5rem'],
    roomy: ['3.5rem', '6.5rem', '9.5rem'],
};

const weights: Record<Tokens['headingWeight'], number> = {
    medium: 500,
    semibold: 600,
    bold: 700,
    black: 800,
};

const ratios: Record<Tokens['ratio'], string> = {
    portrait: '4 / 5',
    square: '1 / 1',
    landscape: '4 / 3',
    tall: '3 / 4',
};

/** How product cards look everywhere: read by the .sf-card rules in storefront-tokens.css. Older themes without these tokens get the defaults. */
const cardAttributes = (t: Tokens) => ({
    'data-card-align': t.cardAlign ?? 'left',
    'data-card-label': t.cardLabel ?? 'show',
    'data-card-badges': t.cardBadges ?? 'show',
    'data-quick-add': t.quickAdd ?? 'show',
    'data-card-hover': t.cardHover ?? 'swap',
});

const TokensContext = createContext<Tokens | null>(null);

/**
 * Where platform overlays (the review dialog, photo viewer) are drawn: beside the store, not inside it. It carries
 * the store's colours and fonts, but not a theme's own stylesheet, so a theme's CSS (say Bootstrap's dialog or
 * legend rules) can restyle the store without breaking the platform's dialogs.
 */
const LayerContext = createContext<HTMLElement | null>(null);

export const useOverlayLayer = (): HTMLElement | null => useContext(LayerContext);

/**
 * The class that fences a theme's stylesheet. It goes on the theme's own blocks only (see custom/register), never on
 * the whole store: built-in blocks (header, product page, reviews, cart, checkout) follow the theme's tokens, so a
 * theme's broad rules (Bootstrap's reboot of h1 to h6, legend, section padding) cannot reshape them.
 */
const ThemeScopeContext = createContext<string | null>(null);

export const useThemeScope = (): string | null => useContext(ThemeScopeContext);

export const useTokens = (): Tokens => {
    const tokens = useContext(TokensContext);

    if (!tokens) {
        throw new Error('useTokens must be used inside <ThemeProvider>.');
    }

    return tokens;
};

const FALLBACK_STACK = 'ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Noto Sans", sans-serif';

/**
 * Applies the store's design tokens as CSS variables and data attributes on a
 * wrapper element. Everything a theme changes (cards, buttons, spacing, width,
 * type) flows from here, so blocks never hard-code a theme's look.
 */
export function ThemeProvider({ tokens, fonts, themeStyle, children }: { tokens: Tokens; fonts?: FontStacks; themeStyle?: { href: string; scope: string } | null; children: ReactNode }) {
    // A theme written in HTML brings a stylesheet fenced to its scope class (put on its own blocks).
    useEffect(() => {
        if (!themeStyle?.href || document.querySelector(`link[data-sf-theme][href="${themeStyle.href}"]`)) {
            return;
        }

        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = themeStyle.href;
        link.setAttribute('data-sf-theme', '');
        document.head.appendChild(link);
    }, [themeStyle?.href]);

    // Load the theme's web fonts. On the live store the server already links them;
    // in the editor they change while you work, so make sure the right stylesheet is present.
    useEffect(() => {
        if (!fonts?.url) {
            return;
        }

        const doc = document;

        if (!doc.querySelector(`link[data-sf-fonts][href="${fonts.url}"]`)) {
            const link = doc.createElement('link');
            link.rel = 'stylesheet';
            link.href = fonts.url;
            link.setAttribute('data-sf-fonts', '');
            doc.head.appendChild(link);
        }
    }, [fonts?.url]);

    const [tight, base, roomy] = spaces[tokens.density];

    const style = {
        '--sf-brand': tokens.brand,
        '--sf-brand-contrast': tokens.brandContrast,
        // The brand colour as small text: same hue, nudged until it is readable on the page and on soft backgrounds.
        '--sf-brand-text': readable(tokens.brand, [tokens.surface, tokens.subtle], tokens.ink),
        '--sf-brand-on-dark': readable(tokens.brand, [tokens.dark], tokens.darkInk),
        // A brand button that would vanish on a dark section (black on near-black) turns light there instead.
        '--sf-btn-dark-bg': tooClose(tokens.brand, tokens.dark) ? tokens.darkInk : tokens.brand,
        '--sf-btn-dark-fg': tooClose(tokens.brand, tokens.dark) ? tokens.dark : tokens.brandContrast,
        '--sf-surface': tokens.surface,
        '--sf-subtle': tokens.subtle,
        '--sf-ink': tokens.ink,
        '--sf-muted': tokens.muted,
        '--sf-dark': tokens.dark,
        '--sf-dark-ink': tokens.darkInk,
        '--sf-radius': radii[tokens.radius],
        '--sf-container': containers[tokens.container],
        '--sf-space-compact': tight,
        '--sf-space-normal': base,
        '--sf-space-roomy': roomy,
        '--sf-heading-weight': weights[tokens.headingWeight],
        '--sf-heading-transform': tokens.headingCase === 'uppercase' ? 'uppercase' : 'none',
        '--sf-heading-tracking': tokens.headingCase === 'uppercase' ? '0.05em' : '-0.022em',
        '--sf-card-ratio': ratios[tokens.ratio],
        '--sf-font-heading': fonts?.heading ?? FALLBACK_STACK,
        '--sf-font-body': fonts?.body ?? FALLBACK_STACK,
        fontFamily: 'var(--sf-font-body)',
        color: 'var(--sf-ink)',
        background: 'var(--sf-surface)',
    } as CSSProperties;

    const [layer, setLayer] = useState<HTMLElement | null>(null);

    return (
        <TokensContext.Provider value={tokens}>
            <LayerContext.Provider value={layer}>
                <ThemeScopeContext.Provider value={themeStyle?.scope ?? null}>
                    <div style={style} data-sf-root data-card={tokens.card} data-button={tokens.button} {...cardAttributes(tokens)} className="flex min-h-svh flex-col antialiased">
                        {children}
                    </div>
                </ThemeScopeContext.Provider>
                <div ref={setLayer} style={{ ...style, background: undefined }} data-sf-layer data-card={tokens.card} data-button={tokens.button} {...cardAttributes(tokens)} className="antialiased" />
            </LayerContext.Provider>
        </TokensContext.Provider>
    );
}
