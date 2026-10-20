<?php

namespace App\Storefront;

use App\Models\Store;
use App\Packages\ThemeManifest;

/**
 * The free themes: 2 per category, each a complete design. A theme is
 * data only (design tokens, which announcement/header/footer layouts it uses,
 * the blocks on its home page, and its wording) so adding or tuning one never touches code elsewhere.
 *
 * Switching theme changes look, never the merchant's content.
 */
class ThemeCatalog
{
    /** @var array<string, string> category key => label */
    public const CATEGORIES = [
        'fashion' => 'Fashion and apparel',
        'beauty' => 'Beauty and personal care',
        'electronics' => 'Electronics and accessories',
        'food' => 'Food and beverages',
        'restaurant' => 'Restaurants and cafes',
        'home' => 'Home and living',
        'jewellery' => 'Jewellery and accessories',
        'general' => 'Any kind of store',
    ];

    /** Onboarding "what will you sell" answers mapped to a theme category. */
    private const ONBOARDING_MAP = [
        'fashion' => 'fashion', 'beauty' => 'beauty', 'health' => 'beauty', 'electronics' => 'electronics', 'auto' => 'electronics',
        'food' => 'food', 'restaurant' => 'restaurant', 'home' => 'home', 'jewellery' => 'jewellery', 'kids' => 'general', 'other' => 'general',
    ];

    /** Neutral wording per category. Nothing here makes a promise about the merchant's business. */
    private const COPY = [
        'fashion' => ['eyebrow' => 'New season', 'sub' => 'Fresh styles, made to be worn.', 'products' => 'Just in', 'story' => 'Made with care', 'body' => 'Easy, wearable pieces in fabrics that feel good, chosen for the days you live in them and the occasions in between.', 'storyHeading' => 'Designed for everyday'],
        'beauty' => ['eyebrow' => 'Self care', 'sub' => 'Gentle, thoughtful products for every day.', 'products' => 'Shop our favourites', 'story' => 'What we believe', 'body' => 'Simple routines and gentle formulas, chosen to make looking after yourself a small pleasure every day.', 'storyHeading' => 'Care that feels good'],
        'electronics' => ['eyebrow' => 'New in', 'sub' => 'Gear that keeps up with you.', 'products' => 'Latest products', 'story' => 'Built to last', 'body' => 'Gear picked for how well it works and how long it keeps working, with help close at hand when you need it.', 'storyHeading' => 'Built to last'],
        'food' => ['eyebrow' => 'From our kitchen', 'sub' => 'Flavours worth coming back for.', 'products' => 'Our products', 'story' => 'Our story', 'body' => 'Small batches and honest ingredients, packed fresh and sent out with care, so every order tastes like it should.', 'storyHeading' => 'Made the way it should be'],
        'restaurant' => ['eyebrow' => 'Order online', 'sub' => 'Hot, fresh and on its way to you.', 'products' => 'Our menu', 'story' => 'Our kitchen', 'body' => 'A kitchen that cooks when you order, with recipes our regulars keep coming back for.', 'storyHeading' => 'Cooked fresh, every order'],
        'home' => ['eyebrow' => 'For your space', 'sub' => 'Pieces that make a house feel like home.', 'products' => 'New arrivals', 'story' => 'Crafted for living', 'body' => 'Pieces chosen to be used and loved every day, in materials that get better with time.', 'storyHeading' => 'Made for living'],
        'jewellery' => ['eyebrow' => 'Everyday pieces', 'sub' => 'Jewellery made to be loved.', 'products' => 'The collection', 'story' => 'Our craft', 'body' => 'Pieces made to be worn every day and kept for years, finished with care down to the clasp.', 'storyHeading' => 'Crafted to be cherished'],
        'general' => ['eyebrow' => 'Welcome', 'sub' => 'Discover what we have made for you.', 'products' => 'New arrivals', 'story' => 'Our story', 'body' => 'A small team that cares about what we sell and how it reaches you. Thank you for shopping with us.', 'storyHeading' => 'Who we are'],
    ];

    /**
     * The layout each theme gives the commerce pages, so a theme is a whole store and not just a home page.
     * Order: product gallery, category list, cart, checkout, order confirmation, login, account.
     *
     * @var array<string, array<string, string>>
     */
    private const PAGE_LAYOUTS = [
        'aurora' => ['product_main' => 'gallery_stack', 'product_listing' => 'grid', 'cart_view' => 'page', 'checkout_form' => 'split', 'order_status' => 'receipt', 'customer_auth' => 'split', 'account_area' => 'tabs'],
        'streetline' => ['product_main' => 'gallery_stack', 'product_listing' => 'compact', 'cart_view' => 'compact', 'checkout_form' => 'single', 'order_status' => 'simple', 'customer_auth' => 'centered', 'account_area' => 'cards'],
        'bloom' => ['product_main' => 'gallery_below', 'product_listing' => 'grid', 'cart_view' => 'page', 'checkout_form' => 'steps', 'order_status' => 'friendly', 'customer_auth' => 'split', 'account_area' => 'sidebar'],
        'glamour' => ['product_main' => 'gallery_left', 'product_listing' => 'grid', 'cart_view' => 'minimal', 'checkout_form' => 'steps', 'order_status' => 'receipt', 'customer_auth' => 'minimal', 'account_area' => 'tabs'],
        'voltage' => ['product_main' => 'gallery_left', 'product_listing' => 'compact', 'cart_view' => 'page', 'checkout_form' => 'split', 'order_status' => 'receipt', 'customer_auth' => 'centered', 'account_area' => 'sidebar'],
        'nightshift' => ['product_main' => 'gallery_below', 'product_listing' => 'grid', 'cart_view' => 'compact', 'checkout_form' => 'single', 'order_status' => 'simple', 'customer_auth' => 'centered', 'account_area' => 'cards'],
        'homestead' => ['product_main' => 'gallery_left', 'product_listing' => 'grid', 'cart_view' => 'page', 'checkout_form' => 'steps', 'order_status' => 'friendly', 'customer_auth' => 'split', 'account_area' => 'sidebar'],
        'tablefresh' => ['product_main' => 'gallery_left', 'product_listing' => 'list', 'cart_view' => 'compact', 'checkout_form' => 'single', 'order_status' => 'friendly', 'customer_auth' => 'centered', 'account_area' => 'cards'],
        'bistro' => ['product_main' => 'gallery_below', 'product_listing' => 'list', 'cart_view' => 'minimal', 'checkout_form' => 'single', 'order_status' => 'receipt', 'customer_auth' => 'minimal', 'account_area' => 'tabs'],
        'greenmarket' => ['product_main' => 'gallery_below', 'product_listing' => 'compact', 'cart_view' => 'page', 'checkout_form' => 'single', 'order_status' => 'friendly', 'customer_auth' => 'centered', 'account_area' => 'tabs'],
        'haven' => ['product_main' => 'gallery_stack', 'product_listing' => 'grid', 'cart_view' => 'minimal', 'checkout_form' => 'steps', 'order_status' => 'receipt', 'customer_auth' => 'split', 'account_area' => 'sidebar'],
        'craftroom' => ['product_main' => 'gallery_below', 'product_listing' => 'compact', 'cart_view' => 'compact', 'checkout_form' => 'split', 'order_status' => 'friendly', 'customer_auth' => 'centered', 'account_area' => 'cards'],
        'heirloom' => ['product_main' => 'gallery_left', 'product_listing' => 'grid', 'cart_view' => 'minimal', 'checkout_form' => 'steps', 'order_status' => 'receipt', 'customer_auth' => 'minimal', 'account_area' => 'tabs'],
        'solstice' => ['product_main' => 'gallery_stack', 'product_listing' => 'compact', 'cart_view' => 'page', 'checkout_form' => 'single', 'order_status' => 'simple', 'customer_auth' => 'minimal', 'account_area' => 'sidebar'],
        'simple' => ['product_main' => 'gallery_left', 'product_listing' => 'grid', 'cart_view' => 'page', 'checkout_form' => 'split', 'order_status' => 'simple', 'customer_auth' => 'split', 'account_area' => 'sidebar'],
        'showcase' => ['product_main' => 'gallery_left', 'product_listing' => 'grid', 'cart_view' => 'page', 'checkout_form' => 'split', 'order_status' => 'friendly', 'customer_auth' => 'split', 'account_area' => 'cards'],
    ];

    /** Plain names for the layouts, shown in the "what will change" screen when applying a theme. */
    private const VARIANT_LABELS = [
        'announcement_bar' => ['static' => 'Single message', 'rotating' => 'Rotating messages', 'marquee' => 'Scrolling banner'],
        'header' => ['classic' => 'Logo, search and menu', 'centered' => 'Centred logo', 'mega' => 'Mega menu', 'minimal' => 'Minimal with drawer menu', 'bold' => 'Search with dark menu bar'],
        'footer' => ['simple' => 'Simple line', 'columns' => 'Link columns', 'newsletter' => 'Newsletter and links', 'social' => 'Centred with social links'],
        'product_main' => ['gallery_left' => 'Thumbnails on the side', 'gallery_stack' => 'Large stacked photos', 'gallery_below' => 'Thumbnails below'],
        'product_listing' => ['grid' => 'Large grid', 'compact' => 'Compact grid', 'list' => 'List'],
        'cart_view' => ['page' => 'Items and summary', 'compact' => 'Compact', 'minimal' => 'Minimal'],
        'checkout_form' => ['single' => 'One column', 'split' => 'Form with summary beside it', 'steps' => 'Step by step'],
        'order_status' => ['simple' => 'Simple', 'receipt' => 'Receipt', 'friendly' => 'Friendly thank you'],
        'customer_auth' => ['split' => 'Picture and form', 'centered' => 'Centred card', 'minimal' => 'Plain form'],
        'account_area' => ['sidebar' => 'Menu on the side', 'tabs' => 'Tabs across the top', 'cards' => 'Big menu cards'],
    ];

    private const PAGE_TITLES = [
        'product_main' => 'Product page', 'product_listing' => 'Category and search page', 'cart_view' => 'Cart', 'checkout_form' => 'Checkout',
        'order_status' => 'Order confirmation', 'customer_auth' => 'Customer login', 'account_area' => 'Customer account',
    ];

    private const SECTION_LABELS = [
        'slideshow' => 'Slideshow', 'hero' => 'Hero banner', 'collection_list' => 'Category tiles', 'product_grid' => 'Products', 'promo_banners' => 'Promo banners',
        'deal_countdown' => 'Deal with countdown', 'image_text' => 'Image with text', 'feature_columns' => 'Feature columns', 'trust_badges' => 'Trust badges',
        'marquee_text' => 'Scrolling text', 'image_gallery' => 'Image gallery', 'newsletter' => 'Newsletter signup', 'brand_logos' => 'Logos',
        'menu_list' => 'Menu', 'contact_info' => 'Contact details', 'product_spotlight' => 'Featured product', 'collage' => 'Picture collage', 'faq' => 'Questions and answers', 'video' => 'Video',
    ];

    /**
     * What applying a theme will change, in plain words, for the confirmation screen.
     *
     * @param  array<string, mixed>  $theme
     * @return array<string, mixed>
     */
    public static function plan(Store $store, array $theme): array
    {
        $t = $theme['tokens'];
        $label = fn (string $block, string $variant) => self::VARIANT_LABELS[$block][$variant] ?? $variant;
        $sections = array_map(fn ($s) => $s['type'], self::home($store, $theme)['sections']);

        return [
            'look' => [
                ['label' => 'Heading font', 'value' => FontCatalog::FONTS[$t['headingFont']]['label'] ?? $t['headingFont']],
                ['label' => 'Body font', 'value' => FontCatalog::FONTS[$t['bodyFont']]['label'] ?? $t['bodyFont']],
                ['label' => 'Product cards', 'value' => ['plain' => 'Plain', 'bordered' => 'Outlined', 'elevated' => 'Raised', 'overlay' => 'Text over picture'][$t['card']] ?? $t['card']],
                ['label' => 'Buttons', 'value' => ['solid' => 'Solid', 'outline' => 'Outlined', 'pill' => 'Rounded pills', 'underline' => 'Underlined'][$t['button']] ?? $t['button']],
            ],
            'regions' => [
                ['label' => 'Announcement bar', 'value' => $label('announcement_bar', $theme['layout']['announcement'])],
                ['label' => 'Header', 'value' => $label('header', $theme['layout']['header'])],
                ['label' => 'Footer', 'value' => $label('footer', $theme['layout']['footer'])],
            ],
            'home' => array_map(fn ($type) => self::SECTION_LABELS[$type] ?? $type, array_values(array_unique($sections))),
            'pages' => array_values(array_map(
                fn ($block, $variant) => ['label' => self::PAGE_TITLES[$block] ?? $block, 'value' => $label($block, $variant)],
                array_keys($theme['page_layouts'] ?? self::pageLayouts($theme['slug'])),
                $theme['page_layouts'] ?? self::pageLayouts($theme['slug']),
            )),
        ];
    }

    /**
     * Layout of the commerce pages for a theme: system block type => variant.
     *
     * @return array<string, string>
     */
    public static function pageLayouts(string $slug): array
    {
        return self::PAGE_LAYOUTS[$slug] ?? self::PAGE_LAYOUTS['simple'];
    }

    /**
     * @return array<string, array<string, mixed>> Themes keyed by slug.
     */
    public static function all(): array
    {
        // layout: announcement bar, header and footer variants, plus the bar's colour.
        $theme = fn (string $slug, string $name, string $category, string $description, array $tokens, array $layout) => [
            'slug' => $slug, 'name' => $name, 'category' => $category, 'description' => $description,
            'tokens' => ThemeTokens::resolve($tokens), 'layout' => $layout,
        ];

        $themes = [
            $theme('aurora', 'Aurora', 'fashion', 'Editorial and airy. Large type, tall photos and a full-width slideshow.',
                ['brand' => '#111111', 'brandContrast' => '#ffffff', 'subtle' => '#f5f1ea', 'ink' => '#161616', 'muted' => '#6a6a6a', 'dark' => '#161616', 'darkInk' => '#f5f1ea', 'radius' => 'none', 'button' => 'underline', 'headingFont' => 'playfair-display', 'bodyFont' => 'inter', 'card' => 'plain', 'ratio' => 'tall', 'density' => 'roomy', 'container' => 'wide', 'headingWeight' => 'medium'],
                ['announcement' => 'static', 'announcementBg' => 'dark', 'header' => 'centered', 'footer' => 'newsletter']),
            $theme('streetline', 'Streetline', 'fashion', 'Loud and fast. Uppercase type, scrolling words and full-bleed photo cards.',
                ['brand' => '#d02a1c', 'brandContrast' => '#ffffff', 'subtle' => '#f2f2f2', 'ink' => '#0d0d0d', 'muted' => '#5c5c5c', 'dark' => '#0d0d0d', 'darkInk' => '#ffffff', 'radius' => 'none', 'headingFont' => 'oswald', 'bodyFont' => 'inter', 'card' => 'overlay', 'ratio' => 'portrait', 'container' => 'full', 'headingCase' => 'uppercase', 'headingWeight' => 'black'],
                ['announcement' => 'marquee', 'announcementBg' => 'brand', 'header' => 'minimal', 'footer' => 'social']),
            $theme('bloom', 'Bloom', 'beauty', 'Soft and rounded, with round category pictures and gentle shadows.',
                ['brand' => '#b0416a', 'brandContrast' => '#ffffff', 'surface' => '#fffdfc', 'subtle' => '#fbeef1', 'ink' => '#2d1f26', 'muted' => '#7a6670', 'dark' => '#3a2430', 'darkInk' => '#fbeef1', 'radius' => 'lg', 'button' => 'pill', 'headingFont' => 'dm-serif-display', 'bodyFont' => 'dm-sans', 'card' => 'elevated', 'ratio' => 'square', 'headingWeight' => 'medium'],
                ['announcement' => 'rotating', 'announcementBg' => 'subtle', 'header' => 'classic', 'footer' => 'columns']),
            $theme('glamour', 'Glamour', 'beauty', 'Luxe and refined. Fine serif capitals, gold outlines and a split slideshow.',
                ['brand' => '#b8893a', 'brandContrast' => '#1a1320', 'surface' => '#faf7f2', 'subtle' => '#efe8dc', 'ink' => '#1a1320', 'muted' => '#6b6170', 'dark' => '#1a1320', 'darkInk' => '#f3e9d6', 'radius' => 'none', 'button' => 'outline', 'headingFont' => 'cormorant-garamond', 'bodyFont' => 'jost', 'card' => 'bordered', 'ratio' => 'portrait', 'headingCase' => 'uppercase', 'headingWeight' => 'medium', 'cardAlign' => 'center', 'cardLabel' => 'hide', 'density' => 'roomy'],
                ['announcement' => 'static', 'announcementBg' => 'dark', 'header' => 'centered', 'footer' => 'simple']),
            $theme('voltage', 'Voltage', 'electronics', 'Technical and dense. Mega menu, deal countdown and tabbed product rows.',
                ['brand' => '#1f6feb', 'brandContrast' => '#ffffff', 'subtle' => '#f1f5fb', 'ink' => '#0f172a', 'muted' => '#5b6678', 'dark' => '#0f172a', 'darkInk' => '#e6edf7', 'radius' => 'md', 'headingFont' => 'space-grotesk', 'bodyFont' => 'inter', 'card' => 'bordered', 'ratio' => 'square', 'density' => 'compact', 'container' => 'wide'],
                ['announcement' => 'rotating', 'announcementBg' => 'brand', 'header' => 'bold', 'footer' => 'columns']),
            $theme('nightshift', 'Nightshift', 'electronics', 'A dark storefront with a bright accent and glowing cards.',
                ['brand' => '#22d3ee', 'brandContrast' => '#06141a', 'surface' => '#0b1220', 'subtle' => '#111a2b', 'ink' => '#e6edf7', 'muted' => '#8b98ad', 'dark' => '#050a14', 'darkInk' => '#e6edf7', 'radius' => 'lg', 'button' => 'pill', 'headingFont' => 'space-grotesk', 'bodyFont' => 'inter', 'card' => 'elevated', 'ratio' => 'square'],
                ['announcement' => 'marquee', 'announcementBg' => 'dark', 'header' => 'minimal', 'footer' => 'simple']),
            $theme('homestead', 'Homestead', 'food', 'Warm and homely. Round category pictures, a story and a newsletter card.',
                ['brand' => '#b4492b', 'brandContrast' => '#ffffff', 'surface' => '#fffaf3', 'subtle' => '#f6ead8', 'ink' => '#2b1d14', 'muted' => '#6f5f51', 'dark' => '#3a2415', 'darkInk' => '#f6ead8', 'headingFont' => 'fraunces', 'bodyFont' => 'dm-sans', 'card' => 'bordered', 'ratio' => 'square', 'button' => 'solid'],
                ['announcement' => 'static', 'announcementBg' => 'dark', 'header' => 'classic', 'footer' => 'newsletter']),
            $theme('greenmarket', 'Greenmarket', 'food', 'Fresh and friendly. Rounded cards, quick add and clear offers.',
                ['brand' => '#237a3b', 'brandContrast' => '#ffffff', 'subtle' => '#eef7ef', 'ink' => '#14281b', 'muted' => '#5f7566', 'dark' => '#14281b', 'darkInk' => '#eef7ef', 'radius' => 'lg', 'button' => 'pill', 'headingFont' => 'poppins', 'bodyFont' => 'poppins', 'card' => 'elevated', 'ratio' => 'square', 'density' => 'compact'],
                ['announcement' => 'rotating', 'announcementBg' => 'brand', 'header' => 'bold', 'footer' => 'columns']),
            $theme('tablefresh', 'Tablefresh', 'restaurant', 'Menu first, no banner. A sticky menu bar, dish rows with a quick add button and your address below.',
                ['brand' => '#c2410c', 'brandContrast' => '#ffffff', 'surface' => '#fffaf5', 'subtle' => '#f7ece0', 'ink' => '#2b1d14', 'muted' => '#6f5f51', 'dark' => '#2b1d14', 'darkInk' => '#f7ece0', 'radius' => 'md', 'button' => 'solid', 'headingFont' => 'fraunces', 'bodyFont' => 'dm-sans', 'card' => 'bordered', 'ratio' => 'square', 'density' => 'compact', 'headingWeight' => 'semibold'],
                ['announcement' => 'static', 'announcementBg' => 'brand', 'header' => 'minimal', 'footer' => 'simple']),
            $theme('bistro', 'Bistro', 'restaurant', 'A dark, elegant printed-menu look with dotted price lines. For cafes and fine dining.',
                ['brand' => '#d4a24c', 'brandContrast' => '#1a1209', 'surface' => '#14110f', 'subtle' => '#1d1916', 'ink' => '#f3ebe0', 'muted' => '#a89d8f', 'dark' => '#0c0a09', 'darkInk' => '#f3ebe0', 'radius' => 'none', 'button' => 'outline', 'headingFont' => 'cormorant-garamond', 'bodyFont' => 'jost', 'card' => 'plain', 'ratio' => 'square', 'density' => 'roomy', 'headingCase' => 'uppercase', 'headingWeight' => 'medium'],
                ['announcement' => 'static', 'announcementBg' => 'dark', 'header' => 'minimal', 'footer' => 'simple']),
            $theme('haven', 'Haven', 'home', 'Calm and spacious. Wide landscape photos, masonry gallery and soft serif type.',
                ['brand' => '#527859', 'brandContrast' => '#ffffff', 'surface' => '#fbfaf6', 'subtle' => '#eef0e6', 'ink' => '#2a3128', 'muted' => '#666e61', 'dark' => '#2a3128', 'darkInk' => '#eef0e6', 'headingFont' => 'lora', 'bodyFont' => 'inter', 'card' => 'plain', 'ratio' => 'landscape', 'density' => 'roomy', 'container' => 'wide', 'headingWeight' => 'medium'],
                ['announcement' => 'static', 'announcementBg' => 'subtle', 'header' => 'centered', 'footer' => 'columns']),
            $theme('craftroom', 'Craftroom', 'home', 'Playful and handmade. Mosaic banners, bold colour and chunky cards.',
                ['brand' => '#e0a100', 'brandContrast' => '#1f1a00', 'subtle' => '#fff6dc', 'ink' => '#1f2a2e', 'muted' => '#5d6b70', 'dark' => '#0f4c5c', 'darkInk' => '#fff6dc', 'radius' => 'lg', 'button' => 'pill', 'headingFont' => 'outfit', 'bodyFont' => 'outfit', 'card' => 'bordered', 'ratio' => 'square', 'headingWeight' => 'black'],
                ['announcement' => 'marquee', 'announcementBg' => 'dark', 'header' => 'classic', 'footer' => 'social']),
            $theme('heirloom', 'Heirloom', 'jewellery', 'Antique and elegant. Square photos, fine capitals and generous space.',
                ['brand' => '#946414', 'brandContrast' => '#ffffff', 'surface' => '#fffdf8', 'subtle' => '#f7efe0', 'ink' => '#241a0e', 'muted' => '#7a6a52', 'dark' => '#241a0e', 'darkInk' => '#f7efe0', 'radius' => 'none', 'button' => 'outline', 'headingFont' => 'cormorant-garamond', 'bodyFont' => 'jost', 'card' => 'plain', 'ratio' => 'square', 'density' => 'roomy', 'headingCase' => 'uppercase', 'headingWeight' => 'medium', 'cardAlign' => 'center', 'cardLabel' => 'hide'],
                ['announcement' => 'static', 'announcementBg' => 'dark', 'header' => 'centered', 'footer' => 'simple']),
            $theme('solstice', 'Solstice', 'jewellery', 'Modern and minimal. Monochrome, thin borders and a clean grid.',
                ['brand' => '#2b2b2b', 'brandContrast' => '#ffffff', 'subtle' => '#f3f3f3', 'ink' => '#1a1a1a', 'muted' => '#6e6e6e', 'dark' => '#1a1a1a', 'darkInk' => '#f3f3f3', 'radius' => 'sm', 'headingFont' => 'manrope', 'bodyFont' => 'manrope', 'card' => 'bordered', 'ratio' => 'square', 'container' => 'wide', 'headingWeight' => 'semibold'],
                ['announcement' => 'static', 'announcementBg' => 'subtle', 'header' => 'minimal', 'footer' => 'columns']),
            $theme('simple', 'Simple', 'general', 'Neutral and uncluttered. A safe start for any kind of store.',
                [],
                ['announcement' => 'static', 'announcementBg' => 'dark', 'header' => 'classic', 'footer' => 'simple']),
            $theme('showcase', 'Showcase', 'general', 'Confident and complete. Mega menu, big slideshow and deal banners.',
                ['brand' => '#d12f5c', 'brandContrast' => '#ffffff', 'subtle' => '#fff1f4', 'ink' => '#11213a', 'muted' => '#5c6b82', 'dark' => '#11213a', 'darkInk' => '#fff1f4', 'radius' => 'lg', 'headingFont' => 'plus-jakarta-sans', 'bodyFont' => 'plus-jakarta-sans', 'card' => 'elevated', 'ratio' => 'portrait', 'container' => 'wide'],
                ['announcement' => 'rotating', 'announcementBg' => 'brand', 'header' => 'mega', 'footer' => 'newsletter']),
        ];

        return collect($themes)->keyBy('slug')->all();
    }

    /** @return array<string, mixed>|null */
    public static function find(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }

    /** The theme category for an onboarding answer. */
    public static function categoryFor(?string $onboardingCategory): string
    {
        return self::ONBOARDING_MAP[$onboardingCategory ?? 'other'] ?? 'general';
    }

    /**
     * The two free themes for a category, best match first.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forCategory(string $category): array
    {
        return array_values(array_filter(self::all(), fn ($t) => $t['category'] === $category));
    }

    /**
     * Announcement bar, header and footer layouts for a theme, keeping the
     * merchant's existing content (messages, menu, links, text).
     */
    public static function regions(Store $store, array $theme, ?array $existing = null): array
    {
        $regions = $existing ?? StarterContent::regions($store);
        $regions += ['announcement_bar' => StarterContent::regions($store)['announcement_bar']];

        $regions['announcement_bar']['variant'] = $theme['layout']['announcement'];
        $regions['announcement_bar']['style'] = ['background' => $theme['layout']['announcementBg']];
        $regions['header']['variant'] = $theme['layout']['header'];
        $regions['footer']['variant'] = $theme['layout']['footer'];
        $regions['footer']['style'] = ['background' => in_array($theme['layout']['footer'], ['simple', 'columns'], true) ? 'subtle' : 'dark'];

        return $regions;
    }

    /**
     * A home page composed the way the theme is designed. Every theme uses a
     * different set and order of blocks, so each reads as its own storefront.
     * Only used for new stores or when the merchant asks to reset the home page.
     *
     * @return array{schemaVersion: int, sections: array<int, array<string, mixed>>}
     */
    public static function home(Store $store, array $theme): array
    {
        // A theme that comes from a package carries its home page as data.
        if (isset($theme['home_template'])) {
            return ThemeManifest::fill($theme['home_template'], $store->name);
        }

        $copy = self::COPY[$theme['category']] ?? self::COPY['general'];
        $n = 0;

        $s = function (string $type, string $variant, array $props = [], array $style = []) use (&$n) {
            $n++;

            return [
                'id' => $type.$n, 'type' => $type, 'variant' => $variant, 'props' => $props, 'style' => $style,
                'visibility' => ['mobile' => true, 'desktop' => true],
            ];
        };

        $slides = fn (string $variant = 'full') => $s('slideshow', $variant, ['autoplay' => true, 'seconds' => 6, 'slides' => [
            ['image' => ['placeholder' => 'hero'], 'eyebrow' => $copy['eyebrow'], 'heading' => $store->name, 'text' => $copy['sub'], 'cta' => ['label' => 'Shop now', 'link' => ['kind' => 'home']]],
            ['image' => ['placeholder' => 'story'], 'eyebrow' => $copy['story'], 'heading' => $copy['storyHeading'], 'text' => $copy['products'].', picked for you.', 'cta' => ['label' => 'Explore', 'link' => ['kind' => 'home']]],
        ]]);
        $hero = fn (string $variant, array $style = []) => $s('hero', $variant, [
            'eyebrow' => $copy['eyebrow'], 'heading' => $store->name, 'subheading' => $copy['sub'],
            'image' => ['placeholder' => 'hero'], 'cta' => ['label' => 'Shop now', 'link' => ['kind' => 'home']],
        ], $style);
        $collections = fn (string $variant, string $heading = 'Shop by category', array $style = []) => $s('collection_list', $variant, ['heading' => $heading, 'source' => 'all', 'limit' => 6, 'items' => []], $style);
        $products = fn (string $variant, ?string $heading = null, array $style = [], array $extra = []) => $s('product_grid', $variant, $extra + ['heading' => $heading ?? $copy['products'], 'subheading' => '', 'source' => 'newest', 'limit' => 8, 'tabs' => []], $style);
        $trust = fn (string $variant, array $style = []) => $s('trust_badges', $variant, ['items' => [
            ['icon' => 'truck', 'title' => 'Delivered to your door', 'text' => 'Shipping across India'],
            ['icon' => 'shield', 'title' => 'Secure checkout', 'text' => 'Your details stay private'],
            ['icon' => 'support', 'title' => 'We are here to help', 'text' => 'Reach us any time'],
        ]], $style);
        $story = fn (string $variant, array $style = []) => $s('image_text', $variant, [
            'eyebrow' => $copy['story'], 'heading' => $copy['storyHeading'], 'body' => $copy['body'], 'image' => ['placeholder' => 'story'],
        ], $style);
        $promos = fn (string $variant, int $count = 2) => $s('promo_banners', $variant, ['items' => array_slice([
            ['image' => ['placeholder' => 'hero'], 'eyebrow' => 'Featured', 'heading' => 'The new collection', 'label' => 'Shop now', 'link' => ['kind' => 'home']],
            ['image' => ['placeholder' => 'story'], 'eyebrow' => 'Popular', 'heading' => 'Customer favourites', 'label' => 'Shop now', 'link' => ['kind' => 'home']],
            ['image' => ['placeholder' => 'hero'], 'eyebrow' => 'Gifting', 'heading' => 'Ideas for every budget', 'label' => 'Shop now', 'link' => ['kind' => 'home']],
        ], 0, $count)]);
        $features = fn (string $variant, array $style = []) => $s('feature_columns', $variant, [
            'heading' => 'Why you will love it',
            'items' => [
                ['icon' => 'star', 'title' => 'Chosen with care', 'text' => 'Every piece is checked before it is packed.'],
                ['icon' => 'shield', 'title' => 'Safe, simple checkout', 'text' => 'UPI, cards or cash on delivery, with updates at every step.'],
                ['icon' => 'gift', 'title' => 'Ready to gift', 'text' => 'Wrapped with care, so it arrives looking its best.'],
            ],
        ], $style);
        $deal = fn (string $variant, array $style = []) => $s('deal_countdown', $variant, [
            'eyebrow' => 'Limited time', 'heading' => 'Favourites, on offer', 'text' => 'Selected pieces at special prices, for a short time only.', 'cta' => ['label' => 'Shop the offer', 'link' => ['kind' => 'home']], 'source' => 'newest', 'image' => ['placeholder' => 'story'],
        ], $style);
        $marquee = fn (string $variant, array $style = []) => $s('marquee_text', $variant, ['items' => [['text' => $copy['eyebrow']], ['text' => $store->name], ['text' => $copy['products']]]], $style);
        $gallery = fn (string $variant) => $s('image_gallery', $variant, ['heading' => 'Follow our story', 'images' => array_map(fn ($key) => ['image' => ['placeholder' => $key]], ['story', 'extra1', 'product5', 'extra2', 'hero', 'extra3'])]);
        $spotlight = fn (string $variant, array $style = []) => $s('product_spotlight', $variant, ['eyebrow' => 'Featured', 'buttonText' => 'Add to cart', 'product_ids' => []], $style);
        $collage = fn (string $variant) => $s('collage', $variant, [
            'eyebrow' => $copy['story'], 'heading' => 'Made to be part of your day', 'text' => $copy['body'],
            'cta' => ['label' => 'Shop now', 'link' => ['kind' => 'home']], 'images' => [['image' => ['placeholder' => 'story']], ['image' => ['placeholder' => 'extra4']], ['image' => ['placeholder' => 'hero']]],
        ]);
        // A restaurant home page is the menu. No banner: someone hungry wants dishes and a way to order, not a slideshow.
        $menu = fn (string $variant) => $s('menu_list', $variant, ['heading' => 'Our menu', 'subheading' => 'Order for delivery or pick-up.', 'limit' => 40]);
        $find = fn (string $variant, array $style = []) => $s('contact_info', $variant, [
            'heading' => 'Find us', 'text' => 'Order online, or drop by.', 'address' => trim(implode(', ', array_filter([$store->address_line, $store->city]))), 'phone' => (string) $store->phone, 'hours' => '',
        ], $style);
        $news = fn (string $variant, array $style = []) => $s('newsletter', $variant, ['heading' => 'Join our list', 'text' => 'Be the first to hear about new arrivals and offers.', 'placeholder' => 'Your email address', 'button' => 'Subscribe', 'image' => ['placeholder' => 'story']], $style);

        $sections = match ($theme['slug']) {
            'aurora' => [$slides(), $collections('showcase', 'Shop by category'), $products('bento', 'New in'), $promos('wide', 2), $marquee('outline'), $story('overlap'), $news('card')],
            'streetline' => [$hero('overlay'), $marquee('bold', ['background' => 'dark']), $collections('tiles', 'Pick a drop'), $products('grid', 'Latest drops'), $promos('mosaic', 3), $deal('hero'), $news('floating')],
            'bloom' => [$hero('floating'), $collections('circles', 'Shop by concern'), $spotlight('card'), $products('featured', 'Bestsellers'), $trust('pills'), $features('tiles', ['background' => 'subtle']), $news('split')],
            'glamour' => [$slides('centered'), $collections('showcase', 'Our collections'), $spotlight('minimal'), $products('carousel', 'Signature pieces'), $collage('offset'), $trust('strip', ['background' => 'dark', 'spacing' => 'compact']), $news('slim')],
            'voltage' => [$slides(), $trust('bar'), $collections('cards', 'Shop by category'), $products('tabs', 'Trending now'), $deal('split', ['background' => 'subtle']), $promos('cards', 3), $features('timeline')],
            'nightshift' => [$hero('statement'), $marquee('strip'), $spotlight('split'), $products('bento', 'Latest gear'), $features('tiles', ['background' => 'subtle']), $deal('minimal'), $news('floating')],
            'homestead' => [$hero('split_reverse', ['background' => 'subtle']), $collections('circles', 'What are you craving?'), $products('grid', 'Our best sellers'), $story('boxed'), $features('split'), $news('split')],
            'tablefresh' => [$menu('ordering'), $find('simple', ['background' => 'subtle'])],
            'bistro' => [$menu('elegant'), $find('split', ['background' => 'subtle'])],
            'greenmarket' => [$slides(), $trust('icons'), $collections('tiles', 'Shop by category'), $products('carousel', 'Fresh picks'), $deal('banner'), $promos('cards'), $news('inline', ['background' => 'subtle'])],
            'haven' => [$hero('panel'), $collections('showcase', 'Shop by room'), $products('showcase', $copy['products']), $collage('trio'), $story('stacked'), $gallery('strip'), $news('slim')],
            'craftroom' => [$hero('floating'), $marquee('outline'), $collections('cards', 'Browse the shop'), $products('bento', 'New from the workshop'), $promos('mosaic', 3), $story('right', ['background' => 'subtle']), $features('numbered')],
            'heirloom' => [$slides('centered'), $collections('circles', 'The collections'), $products('carousel', 'The collection'), $collage('words'), $story('boxed'), $trust('pills'), $news('card')],
            'solstice' => [$hero('statement'), $products('grid', 'Shop all'), $promos('wide'), $gallery('bento'), $features('split', ['background' => 'subtle'])],
            'showcase' => [$slides('thumbs'), $trust('bar'), $collections('tiles', 'Shop by category'), $products('grid', 'Just landed'), $deal('hero'), $promos('three_up', 3), $features('cards'), $news('floating')],
            default => [$hero('split', ['background' => 'subtle']), $trust('row'), $products('grid', $copy['products']), $story('left', ['background' => 'subtle'])],
        };

        return ['schemaVersion' => PageSchema::VERSION, 'sections' => $sections];
    }
}
