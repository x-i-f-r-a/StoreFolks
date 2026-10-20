type Tokens = {
    brand: string;
    brandContrast: string;
    surface: string;
    subtle: string;
    ink: string;
    muted: string;
    dark: string;
    darkInk: string;
    radius: 'none' | 'sm' | 'md' | 'lg' | 'full';
    button: string;
    headingFont: string;
    card?: string;
};

const radii = { none: 0, sm: 3, md: 6, lg: 10, full: 12 };

/** A tiny drawing of a theme's look, made from its design tokens. */
export function ThemePreview({ tokens, layout, image }: { tokens: Tokens; layout?: { header: string; announcement?: string }; image?: string | null }) {
    // A real screenshot of the theme with sample products beats a drawing, so use it when we have one.
    if (image) {
        return <img src={image} alt="" loading="lazy" className="aspect-[64/45] w-full rounded-lg border object-cover object-top" />;
    }

    const r = radii[tokens.radius];
    const serif = ['serif', 'playfair-display', 'cormorant-garamond', 'lora', 'dm-serif-display', 'fraunces'].includes(tokens.headingFont);
    const overlay = tokens.card === 'overlay' || tokens.surface !== '#ffffff' && tokens.dark === tokens.ink;
    const centered = layout?.header === 'centered';

    return (
        <div aria-hidden="true" className="overflow-hidden rounded-lg border" style={{ background: tokens.surface, color: tokens.ink }}>
            <div className="flex items-center px-2.5 py-1.5" style={{ justifyContent: centered ? 'center' : 'space-between', borderBottom: `1px solid ${tokens.ink}15` }}>
                <span className="text-[9px] font-semibold" style={{ fontFamily: serif ? 'Georgia, serif' : 'inherit' }}>
                    Store
                </span>
                {!centered && <span className="h-1.5 w-8 rounded-full" style={{ background: `${tokens.ink}30` }} />}
            </div>
            <div className="p-2.5" style={{ background: overlay ? tokens.dark : tokens.subtle, color: overlay ? tokens.darkInk : tokens.ink }}>
                <p className="text-[11px] leading-tight font-semibold" style={{ fontFamily: serif ? 'Georgia, serif' : 'inherit' }}>
                    Make it yours
                </p>
                <span
                    className="mt-1.5 inline-block px-2 py-0.5 text-[7px] font-semibold"
                    style={{
                        borderRadius: r,
                        background: tokens.button !== 'outline' && tokens.button !== 'underline' ? tokens.brand : 'transparent',
                        color: tokens.button !== 'outline' && tokens.button !== 'underline' ? tokens.brandContrast : tokens.brand,
                        border: `1px solid ${tokens.brand}`,
                    }}
                >
                    Shop now
                </span>
            </div>
            <div className="grid grid-cols-3 gap-1.5 p-2.5">
                {[0, 1, 2].map((i) => (
                    <div key={i}>
                        <div className="aspect-[4/5]" style={{ borderRadius: r, background: `linear-gradient(135deg, ${tokens.subtle}, ${tokens.brand}33)` }} />
                        <div className="mt-1 h-1 w-3/4 rounded-full" style={{ background: `${tokens.ink}55` }} />
                    </div>
                ))}
            </div>
        </div>
    );
}
