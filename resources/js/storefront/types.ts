import type { ComponentType } from 'react';

/** A link after the server resolved its reference. */
export type SfLinkValue = {
    kind: string;
    /** Filled in by the server; absent in editor defaults. */
    href?: string;
    label?: string;
    [key: string]: unknown;
};

/** An image after the server resolved its reference. `placeholder` means "not chosen yet". */
export type SfImageValue = {
    url?: string | null;
    alt?: string;
    placeholder?: string;
    [key: string]: unknown;
};

export type Tokens = {
    brand: string;
    brandContrast: string;
    surface: string;
    subtle: string;
    ink: string;
    muted: string;
    dark: string;
    darkInk: string;
    radius: 'none' | 'sm' | 'md' | 'lg' | 'full';
    button: 'solid' | 'outline' | 'pill' | 'underline';
    headingFont: string;
    bodyFont: string;
    card: 'plain' | 'bordered' | 'elevated' | 'overlay';
    ratio: 'portrait' | 'square' | 'landscape' | 'tall';
    density: 'compact' | 'normal' | 'roomy';
    container: 'normal' | 'wide' | 'full';
    headingCase: 'normal' | 'uppercase';
    headingWeight: 'medium' | 'semibold' | 'bold' | 'black';
    cardAlign: 'left' | 'center';
    cardLabel: 'show' | 'hide';
    cardBadges: 'show' | 'hide';
    quickAdd: 'show' | 'hide';
    cardHover: 'swap' | 'zoom' | 'none';
};

/** Resolved CSS font stacks and the stylesheet that loads them. */
export type FontStacks = { heading: string; body: string; url: string | null };

export type SectionStyle = {
    background?: 'surface' | 'subtle' | 'brand' | 'dark';
    align?: 'left' | 'center';
    spacing?: 'compact' | 'normal' | 'roomy';
};

/** A section exactly as stored (canonical page schema), with links and images resolved. */
export type Section<P = Record<string, unknown>> = {
    id: string;
    type: string;
    variant: string;
    props: P;
    style: SectionStyle;
    visibility: { mobile: boolean; desktop: boolean };
};

export type ProductCardData = {
    id: number;
    title: string;
    href: string;
    price: number; // paise
    compareAt: number | null;
    discount: number | null; // percent off, when on sale
    image: string | null;
    imageAlt: string;
    secondImage: string | null;
    inStock: boolean;
    badge: string | null;
    tag: string | null;
    /** A short plain-text summary of the description. */
    excerpt: string | null;
    /** Set when the product has a single variant and can be added to the cart from the card. */
    variantId: number | null;
    /** True for the store's best sellers (by recent sales, or tagged bestseller). */
    bestseller?: boolean;
    /** Veg, non-veg or egg, when the dish is tagged. */
    diet?: 'veg' | 'non_veg' | 'egg' | null;
};

/** Server-loaded data for one section, keyed by section id. */
export type SectionData = {
    products?: ProductCardData[];
    tabs?: { label: string; products: ProductCardData[] }[];
    menu?: { id: number | null; title: string; products: ProductCardData[] }[];
    /** Set by the restaurant app: the order types on offer and the one chosen. */
    mode?: {
        type: string;
        table: string | null;
        types: { key: string; label: string }[];
        eta: string;
    };
    /** Set by the restaurant app: the shopper's latest order while the kitchen is still on it. */
    active?: { number: number; label: string; href: string } | null;
    categories?: {
        id: number;
        title: string;
        href: string;
        image: string | null;
        count: number;
    }[];
};

export type CartLine = {
    variantId: number;
    title: string;
    variantTitle: string | null;
    image: string | null;
    href: string;
    qty: number;
    maxQty: number;
    unitPrice: number;
    total: number;
};

/** An offer an app makes on the cart page (reward coins, store credit). The button posts, or just goes, to href. */
export type CartPerk = {
    id: string;
    title: string;
    text: string;
    button?: string | null;
    href?: string | null;
    method?: 'post' | 'get';
};

export type CartData = {
    lines: CartLine[];
    /** Offers from apps, present on the cart page only. */
    perks?: CartPerk[];
    count: number;
    subtotal: number;
    discountCode: string | null;
    discountTotal: number;
    discountError: string | null;
    shippingOptions: { id: number; name: string; price: number }[];
    shippingId: number | null;
    shippingTotal: number;
    freeShipping: boolean;
    /** Order value above which shipping is free, when the store has such a rate. */
    freeShippingAt?: number | null;
    codFee: number;
    taxTotal: number;
    taxIncluded: boolean;
    total: number;
};

export type ProductContext = {
    id: number;
    title: string;
    description: string | null;
    vendor: string | null;
    options: { name: string; values: string[] }[];
    images: { url: string; alt: string }[];
    category: { title: string; href: string } | null;
    taxIncluded: boolean;
    /** Added by the reviews app when the product has approved reviews. */
    rating?: { avg: number; count: number };
    /** Free delivery above this order value (paise), when the store has such a rate. */
    freeShippingAt?: number | null;
    /** Added by the cash on delivery app when this product can be paid for on delivery. */
    cod?: boolean;
    /** Added by the returns app: how long shoppers have, and what they can ask for. */
    returns?: { days: number; kinds: string[] };
    /** Added by the rewards app: coins earned for every ₹100 spent. */
    rewards?: { per100: number };
    /** Added by the offers app: offers the merchant wants shown on this product. */
    offers?: {
        kind: string;
        label: string;
        title: string;
        text: string | null;
        terms: string | null;
        code: string | null;
    }[];
    variants: {
        id: number;
        title: string;
        options: (string | null)[];
        sku: string | null;
        price: number;
        compareAt: number | null;
        inStock: boolean;
        available: number | null;
    }[];
};

export type ListingContext = {
    title: string;
    description: string | null;
    image: string | null;
    products: ProductCardData[];
    total: number;
    page: number;
    lastPage: number;
    sort: string;
    /** Active filters: in-stock only and a price range in rupees. */
    filters?: { stock: 'in' | null; min: number | null; max: number | null };
    /** Pick-one filters: the discount filter, and any an app added (rating). */
    choices?: {
        key: string;
        label: string;
        value: string | null;
        options: { value: string; label: string }[];
    }[];
    q: string | null;
    path: string;
};

export type OrderContext = {
    number: number;
    placedAt: string | null;
    status: string;
    paymentStatus: string;
    fulfillmentStatus: string;
    paymentMethod: string;
    subtotal: number;
    discount: number;
    shipping: number;
    codFee: number;
    tax: number;
    taxIncluded: boolean;
    total: number;
    email: string | null;
    address: {
        name: string | null;
        lines: string[];
        phone: string | null;
    } | null;
    items: {
        title: string;
        variantTitle: string | null;
        image: string | null;
        quantity: number;
        total: number;
    }[];
    tracking: {
        company: string | null;
        number: string | null;
        url: string | null;
    }[];
    /** Links apps add for this order, such as returns. */
    links?: { label: string; href: string }[];
    /** What apps say about this order, by app id. The restaurant app adds the kitchen's progress. */
    apps?: { restaurant?: { tracker: OrderTracker } };
};

/** The kitchen's progress on a food order: delivery, takeaway or dine-in, with the steps and where it is now. */
export type OrderTracker = {
    type: string;
    table: string | null;
    stage: string;
    label: string;
    steps: { label: string; state: 'done' | 'current' | 'next' }[];
    finished: boolean;
};

export type SavedAddress = {
    id: number;
    name: string;
    phone: string | null;
    line1: string;
    line2: string | null;
    city: string;
    state: string;
    pincode: string;
    isDefault: boolean;
};

export type OrderSummary = {
    number: number;
    token: string;
    placedAt: string | null;
    status: string;
    paymentStatus: string;
    fulfillmentStatus: string;
    total: number;
    itemCount: number;
    images: (string | null)[];
    titles: string[];
};

export type AccountContext = {
    view: 'overview' | 'orders' | 'order' | 'profile' | 'addresses';
    customer: {
        name: string;
        firstName: string;
        lastName: string | null;
        email: string | null;
        phone: string | null;
        verified: boolean;
        acceptsMarketing: boolean;
    };
    hiddenOrders: number;
    /** Pages apps add to the account menu. */
    links?: { label: string; href: string }[];
    stats?: { orders: number; spent: number };
    orders?: OrderSummary[];
    pagination?: { page: number; lastPage: number; total: number };
    order?: OrderContext & { token: string };
    addresses?: SavedAddress[];
};

/** Data the server supplies to the commerce sections of a page. */
export type PageContext = {
    auth?: {
        mode: 'login' | 'register' | 'forgot' | 'reset';
        next: string | null;
        guestCheckout: boolean;
        fromCheckout: boolean;
        sent?: boolean;
        invalid?: boolean;
        resetAction?: string;
    };
    account?: AccountContext;
    checkout?: {
        accounts: 'optional' | 'required' | 'off';
        guestAllowed: boolean;
        /** Set by an app that changes checkout, such as takeaway or dine-in, where there is no address to give. */
        mode?: {
            type: string;
            label: string;
            address: boolean;
            help: string | null;
            table: string | null;
            incomplete: string | null;
        } | null;
        customer: {
            name: string;
            email: string | null;
            phone: string | null;
            addresses: SavedAddress[];
        } | null;
    };
    product?: ProductContext;
    listing?: ListingContext;
    cart?: CartData;
    paymentMethods?: {
        id: string;
        label: string;
        fee: number;
        note?: string | null;
    }[];
    /** Methods the store offers that this order cannot use, and why. */
    paymentUnavailable?: { id: string; label: string; reason: string }[];
    payment?: string;
    states?: string[];
    order?: OrderContext;
};

export type StorefrontPageProps = {
    store: {
        name: string;
        phone?: string | null;
        email?: string | null;
        city?: string | null;
    };
    fonts: FontStacks;
    /** The stylesheet of a theme written in HTML, and the class that fences it. */
    themeStyle?: { href: string; scope: string } | null;
    /** What analytics apps want reported for this page: provider, its id, and events with a shared id for de-duplication. */
    tracking?: {
        provider: string;
        id: string;
        events: { name: string; data?: Record<string, unknown>; id: string }[];
    }[];
    cart: { count: number; quote: CartData };
    customer?: {
        accounts: 'optional' | 'required' | 'off';
        name: string | null;
    };
    locale?: import('./locale').LocaleData;
    /** Small facts apps share with every page, by app id. */
    apps?: Record<string, unknown>;
    /** Floating pieces apps add to every page (a chat button). Only types the storefront ships are drawn. */
    widgets?: { type: string; props: Record<string, unknown> }[];
    context: PageContext;
    tokens: Tokens;
    regions: {
        announcement_bar?: Section | null;
        header: Section | null;
        footer: Section | null;
    };
    page: {
        title: string;
        seoTitle: string;
        seoDescription: string | null;
        type: string;
        sections: Section[];
    };
    data: Record<string, SectionData>;
    /** Definitions of the installed declarative blocks this page uses. */
    blocks?: Record<string, import('./custom/register').CustomBlockDefinition>;
};

/** What every layout variant component receives. */
export type BlockProps<P> = {
    id: string;
    props: P;
    style: SectionStyle;
    data?: SectionData;
};

// ---------------------------------------------------------------------------
// Field description. This is plain data the editor reads to build its side
// panel, so blocks never import Puck (or any editor). See editor/ in step 2.
// ---------------------------------------------------------------------------

export type Field =
    | { type: 'text'; label: string; placeholder?: string; max?: number }
    | { type: 'textarea'; label: string; max?: number }
    | { type: 'number'; label: string; min?: number; max?: number }
    | { type: 'toggle'; label: string }
    | {
          type: 'select';
          label: string;
          options: { value: string; label: string }[];
      }
    | { type: 'image'; label: string }
    | { type: 'link'; label: string }
    | { type: 'category'; label: string }
    | { type: 'products'; label: string }
    | {
          type: 'group';
          label: string;
          fields: Record<string, Field>;
          defaultValue: Record<string, unknown>;
      }
    | {
          type: 'list';
          label: string;
          itemLabel?: string;
          max?: number;
          fields: Record<string, Field>;
          defaultItem: Record<string, unknown>;
      };

export type BlockCategory = 'global' | 'hero' | 'products' | 'content' | 'trust' | 'social-proof' | 'support';

export type VariantDefinition<P> = {
    label: string;
    component: ComponentType<BlockProps<P>>;
    /** True when the variant draws its own edge-to-edge background (no section padding). */
    flush?: boolean;
};

export type BlockDefinition<P = Record<string, unknown>> = {
    type: string;
    label: string;
    description: string;
    category: BlockCategory;
    /** Which kinds of store this suits (empty = all). */
    verticals?: string[];
    /** header and footer are shared across pages instead of added to a page. */
    region?: 'announcement_bar' | 'header' | 'footer';
    /** Essential sections the merchant may restyle but never delete. */
    locked?: boolean;
    /** Store data a block from a package reads (products, categories); the editor loads it for the canvas. */
    feeds?: string[];
    /** System sections only belong on this page type (see BlockCatalog::SYSTEM in PHP). */
    pageType?: 'product' | 'category' | 'cart' | 'checkout' | 'order_status' | 'login' | 'account';
    /** Set when an app contributes the block. */
    appId?: string;
    fields: Record<string, Field>;
    defaultProps: P;
    variants: Record<string, VariantDefinition<P>>;
};
