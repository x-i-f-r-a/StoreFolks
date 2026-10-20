<?php

namespace App\Storefront\Demo;

/**
 * Example products for each theme category, so a new merchant sees roughly how
 * a theme looks with real content. Everything here is obviously generic:
 * no brand names, no claims, prices in rupees (converted to paise on install).
 */
class DemoCatalog
{
    /**
     * Per category: palette (light bg, deep bg), product colours,
     * GST rate and sub-categories of [title, blurb, products]. A product is
     * [title, price, compare-at or null, shape, option name => values or null].
     *
     * @return array<string, mixed>
     */
    public static function for(string $category): array
    {
        return self::all()[$category] ?? self::all()['general'];
    }

    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        $sizes = ['Size' => ['S', 'M', 'L', 'XL']];
        $ml = fn (string ...$v) => ['Size' => $v];

        return [
            'fashion' => [
                'palette' => ['#f4ece4', '#e3d3c4'], 'colors' => ['#2f3e5c', '#b5543a', '#4d6b57', '#1f1f1f', '#c9a36a', '#7a4a6b'], 'gst' => 12,
                'categories' => [
                    ['Women', 'Easy, everyday pieces in soft fabrics.', [
                        ['Linen Wrap Dress', 2499, 3299, 'dress', $sizes], ['Everyday Cotton Tee', 799, null, 'tee', $sizes],
                        ['Relaxed Fit Top', 1199, 1499, 'tee', $sizes], ['Summer Midi Dress', 2899, null, 'dress', $sizes],
                    ]],
                    ['Men', 'Clean cuts that go with everything.', [
                        ['Classic Crew Tee', 699, null, 'tee', $sizes], ['Oversized Graphic Tee', 999, 1299, 'tee', $sizes],
                        ['Heavy Cotton Tee', 899, null, 'tee', $sizes], ['Pocket Tee', 749, 899, 'tee', $sizes],
                    ]],
                    ['Bags', 'Carry-all bags built for daily use.', [
                        ['Canvas Tote Bag', 1299, null, 'bag', null], ['Weekender Bag', 3499, 4499, 'bag', null],
                        ['Mini Shoulder Bag', 1899, null, 'bag', null], ['Everyday Backpack', 2599, 2999, 'bag', null],
                    ]],
                ],
            ],
            'beauty' => [
                'palette' => ['#fbeef1', '#f0cdd6'], 'colors' => ['#b0416a', '#d98fa6', '#8d6e63', '#6a8f7d', '#c79a5c', '#7b5ea7'], 'gst' => 18,
                'categories' => [
                    ['Skincare', 'Gentle daily care for every skin type.', [
                        ['Hydrating Face Serum', 899, 1199, 'bottle', $ml('30 ml', '50 ml')], ['Daily Moisturiser', 699, null, 'jar', $ml('50 g', '100 g')],
                        ['Gentle Face Wash', 449, null, 'tube', null], ['Sunscreen SPF 50', 599, 749, 'tube', null],
                    ]],
                    ['Hair', 'Nourishing care for strong, shiny hair.', [
                        ['Nourishing Hair Oil', 499, null, 'bottle', $ml('100 ml', '200 ml')], ['Smoothing Shampoo', 549, 649, 'bottle', $ml('200 ml', '400 ml')],
                        ['Repair Hair Mask', 699, null, 'jar', null], ['Leave-in Conditioner', 599, null, 'bottle', null],
                    ]],
                    ['Body', 'Soft, scented care from head to toe.', [
                        ['Body Butter', 649, 799, 'jar', null], ['Shower Gel', 349, null, 'bottle', null],
                        ['Hand Cream', 299, null, 'tube', null], ['Lip Balm Set', 399, 499, 'tube', null],
                    ]],
                ],
            ],
            'electronics' => [
                'palette' => ['#e9f0fb', '#cfdcf0'], 'colors' => ['#1f6feb', '#1b1f2a', '#6b7280', '#0ea5a4', '#e5484d', '#f59e0b'], 'gst' => 18,
                'categories' => [
                    ['Audio', 'Clear sound for music, calls and gaming.', [
                        ['Wireless Headphones', 3999, 5499, 'headphones', ['Colour' => ['Black', 'Blue', 'White']]], ['Studio Over-Ear Headphones', 6499, null, 'headphones', null],
                        ['Sport Earbuds', 1999, 2499, 'headphones', null], ['Kids Safe Headphones', 1499, null, 'headphones', null],
                    ]],
                    ['Wearables', 'Smart, light and comfortable all day.', [
                        ['Smart Watch', 4999, 6999, 'watch', ['Colour' => ['Black', 'Silver']]], ['Fitness Band', 1799, null, 'watch', null],
                        ['Classic Digital Watch', 2499, 2999, 'watch', null], ['Kids Watch', 1299, null, 'watch', null],
                    ]],
                    ['Phones and accessories', 'Everything to power and protect your phone.', [
                        ['Smartphone 128 GB', 14999, 17999, 'phone', ['Storage' => ['128 GB', '256 GB']]], ['Fast Charging Phone', 11999, null, 'phone', null],
                        ['Budget Smartphone', 8999, 9999, 'phone', null], ['Rugged Phone', 12999, null, 'phone', null],
                    ]],
                ],
            ],
            'food' => [
                'palette' => ['#fbf0e1', '#efd7b6'], 'colors' => ['#b4492b', '#7a9a3a', '#c9892b', '#5a3e2b', '#d4a24c', '#8c3b3b'], 'gst' => 5,
                'categories' => [
                    ['Snacks', 'Small batches, big flavour.', [
                        ['Masala Peanuts', 199, null, 'packet', $ml('200 g', '500 g')], ['Banana Chips', 179, 220, 'packet', $ml('200 g', '500 g')],
                        ['Roasted Makhana', 249, null, 'packet', null], ['Millet Cookies', 229, 279, 'packet', null],
                    ]],
                    ['Pantry', 'Staples for every kitchen.', [
                        ['Cold Pressed Oil', 499, 599, 'bottle', $ml('500 ml', '1 L')], ['Wild Honey', 399, null, 'jar', $ml('250 g', '500 g')],
                        ['Mango Pickle', 249, null, 'jar', null], ['Stone Ground Flour', 329, 389, 'packet', null],
                    ]],
                    ['Tea and coffee', 'Brews worth slowing down for.', [
                        ['Masala Chai Blend', 349, null, 'packet', $ml('100 g', '250 g')], ['Filter Coffee', 449, 549, 'packet', $ml('250 g', '500 g')],
                        ['Green Tea', 299, null, 'packet', null], ['Herbal Tea Sampler', 399, null, 'packet', null],
                    ]],
                ],
            ],
            'restaurant' => [
                'palette' => ['#fbefe0', '#efd2ad'], 'colors' => ['#c2410c', '#7a9a3a', '#b45309', '#5a3e2b', '#d4a24c', '#8c3b3b'], 'gst' => 5,
                'categories' => [
                    ['Starters', 'Something small to begin with.', [
                        ['Hara Bhara Kebab', 249, null, 'bowl', $ml('Half', 'Full')], ['Samosa', 79, null, 'bowl', null],
                        ['Onion Pakoda', 149, 179, 'bowl', null], ['Tomato Soup', 129, null, 'bowl', null],
                    ]],
                    ['Mains', 'Hearty plates, made to order.', [
                        ['Butter Chicken', 349, null, 'bowl', $ml('Half', 'Full')], ['Dal Makhani', 249, null, 'bowl', $ml('Half', 'Full')],
                        ['Veg Biryani', 279, 329, 'bowl', null], ['Garlic Naan', 59, null, 'packet', null],
                    ]],
                    ['Desserts and drinks', 'To finish, or to sip.', [
                        ['Rasmalai', 129, null, 'bowl', null], ['Chocolate Brownie', 149, null, 'bowl', null],
                        ['Masala Chai', 49, null, 'bottle', null], ['Fresh Lime Soda', 79, null, 'bottle', null],
                    ]],
                ],
            ],
            'home' => [
                'palette' => ['#f1f1e8', '#dcdfcd'], 'colors' => ['#527859', '#c97b4a', '#6b7a8f', '#a3856b', '#d4a24c', '#8a6f9e'], 'gst' => 12,
                'categories' => [
                    ['Decor', 'Pieces that finish a room.', [
                        ['Ceramic Vase', 1299, 1699, 'vase', null], ['Handmade Planter', 899, null, 'vase', null],
                        ['Clay Vase Trio', 1499, 1899, 'vase', null], ['Woven Basket', 999, null, 'bag', null],
                    ]],
                    ['Lighting', 'Warm light for every corner.', [
                        ['Table Lamp', 2499, 2999, 'lamp', null], ['Bedside Lamp', 1799, null, 'lamp', null],
                        ['Scented Candle', 599, 799, 'candle', ['Scent' => ['Sandalwood', 'Jasmine', 'Rose']]], ['Candle Gift Set', 1499, null, 'candle', null],
                    ]],
                    ['Kitchen and dining', 'Made for sharing meals.', [
                        ['Stoneware Bowl Set', 1599, 1999, 'bowl', null], ['Serving Bowl', 899, null, 'bowl', null],
                        ['Ceramic Mug Set', 1199, null, 'bowl', null], ['Water Carafe', 799, 999, 'bottle', null],
                    ]],
                ],
            ],
            'jewellery' => [
                'palette' => ['#f8f0e0', '#ecdcb8'], 'colors' => ['#c9a24a', '#b8b8c0', '#c97b6a', '#8e7cc3', '#5c8f7e', '#a8723a'], 'gst' => 5,
                'categories' => [
                    ['Rings', 'Simple bands and statement stones.', [
                        ['Solitaire Ring', 3499, 4299, 'ring', ['Size' => ['6', '7', '8', '9']]], ['Stackable Band', 1499, null, 'ring', ['Size' => ['6', '7', '8', '9']]],
                        ['Cocktail Ring', 2299, 2799, 'ring', null], ['Twist Ring', 1799, null, 'ring', null],
                    ]],
                    ['Necklaces', 'Delicate chains and pendants.', [
                        ['Pendant Necklace', 2499, 2999, 'necklace', null], ['Layered Chain', 1899, null, 'necklace', null],
                        ['Choker', 1599, 1999, 'necklace', null], ['Initial Pendant', 1299, null, 'necklace', null],
                    ]],
                    ['Earrings', 'From studs to statement drops.', [
                        ['Drop Earrings', 1299, 1599, 'earrings', null], ['Hoop Earrings', 999, null, 'earrings', null],
                        ['Stud Set', 799, 999, 'earrings', null], ['Jhumka Earrings', 1499, null, 'earrings', null],
                    ]],
                ],
            ],
            'general' => [
                'palette' => ['#f3f0ea', '#e1dbcf'], 'colors' => ['#c9421d', '#2f3e5c', '#4d6b57', '#7a4a6b', '#c9a36a', '#1f1f1f'], 'gst' => 18,
                'categories' => [
                    ['Bestsellers', 'The things our customers keep coming back for.', [
                        ['Everyday Tote', 1299, 1599, 'bag', null], ['Insulated Bottle', 899, null, 'bottle', null],
                        ['Cotton Tee', 699, null, 'tee', ['Size' => ['S', 'M', 'L']]], ['Scented Candle', 599, 749, 'candle', null],
                    ]],
                    ['Gifts', 'Easy ideas for every budget.', [
                        ['Gift Hamper', 1999, 2499, 'bag', null], ['Ceramic Mug', 499, null, 'bowl', null],
                        ['Desk Lamp', 1799, null, 'lamp', null], ['Mini Planter', 599, 699, 'vase', null],
                    ]],
                    ['New in', 'Fresh arrivals this week.', [
                        ['Travel Pouch', 799, null, 'packet', null], ['Glass Carafe', 749, 899, 'bottle', null],
                        ['Wireless Earbuds', 1999, 2499, 'headphones', null], ['Smart Watch', 3999, null, 'watch', null],
                    ]],
                ],
            ],
        ];
    }
}
