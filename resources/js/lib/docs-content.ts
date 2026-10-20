/**
 * The help centre for shop owners. Plain data, so adding or fixing an article never touches the page's layout.
 * Write for someone who sells things, not someone who builds websites. Only describe what the product does today.
 */

export type DocBlock = { p: string } | { steps: string[] } | { list: string[] } | { note: string } | { table: { head: string[]; rows: string[][] } };

export type DocArticle = { id: string; title: string; blocks: DocBlock[] };

export type DocSection = {
    id: string;
    title: string;
    summary: string;
    articles: DocArticle[];
};

export const docSections: DocSection[] = [
    {
        id: 'start',
        title: 'Getting started',
        summary: 'From sign-up to your first order.',
        articles: [
            {
                id: 'create-store',
                title: 'Create your store',
                blocks: [
                    {
                        p: 'Sign up with your email, confirm it from the message we send, and answer the short setup questions: your store name and your business details. Your store is live straight away on its own address, for example yourname.storefolks.com.',
                    },
                    {
                        p: 'You get a 14-day free trial with everything switched on. No card is needed. You can use the trial to build the whole store before you pay anything.',
                    },
                    {
                        note: 'We never take a cut of your sales. Your plan is the only thing you pay us. Payment gateway fees, if any, go to the gateway you choose.',
                    },
                ],
            },
            {
                id: 'go-live',
                title: 'A checklist before you tell customers',
                blocks: [
                    {
                        steps: [
                            'Add your products (Products), with pictures, prices and stock.',
                            'Pick a design and make it yours (Design). Check it on your phone.',
                            'Turn on a way to pay: cash on delivery is on already; add Razorpay, Cashfree or StoreFolks Pay for UPI and cards (Store).',
                            'Set your shipping rates (Settings, Shipping), or connect Shiprocket or Delhivery.',
                            'Fill in your business details and GSTIN (Settings, Store details) so invoices are right.',
                            'Place a test order yourself, as a customer, and watch it arrive in Orders.',
                            'Connect your own domain if you have one (Settings, Domains).',
                        ],
                    },
                ],
            },
            {
                id: 'find-things',
                title: 'Finding your way around',
                blocks: [
                    {
                        table: {
                            head: ['In the menu', 'What you do there'],
                            rows: [
                                ['Overview', 'Today at a glance: sales, orders and what needs attention.'],
                                ['Orders, Customers, Discounts', 'Everything about selling: process orders, see who buys, make offers.'],
                                ['Products, Categories, Stock', 'Your catalogue and how much you have.'],
                                ['Design', 'How your store looks, and the page editor.'],
                                ['Apps', 'Switch on payments, couriers, reviews, returns, restaurant tools, ads tracking and more.'],
                                ['Installed (under Apps)', 'The apps you have switched on. Each opens to its own pages and settings, like folders.'],
                                ['Reports', 'Sales and order numbers over time.'],
                                ['Settings', 'Store details, payments, shipping, domains, plan and billing, import and export, your login.'],
                                ['Developers', 'Only if you build themes or blocks for other stores.'],
                            ],
                        },
                    },
                ],
            },
        ],
    },
    {
        id: 'products',
        title: 'Products and stock',
        summary: 'Add what you sell and keep the numbers right.',
        articles: [
            {
                id: 'add-product',
                title: 'Add a product',
                blocks: [
                    {
                        p: 'Go to Products and press Add product. Fill in what you know; you can come back and add the rest.',
                    },
                    {
                        table: {
                            head: ['Section', 'What it is for'],
                            rows: [
                                ['Title and Description', 'What shoppers read. A clear title helps Google find it too.'],
                                ['Media', 'Pictures. The first is the main one; mark another as featured to change it. Square or portrait pictures look best.'],
                                ['Pricing', 'Price is what the customer pays. Compare-at price is the old price, shown struck through. Cost per item is only for you.'],
                                ['Inventory', 'SKU, barcode and quantity. Stock goes down when an order is placed.'],
                                ['Shipping', 'Weight in grams. Couriers need it to quote a price.'],
                                ['Variants', 'Sizes, colours and the like. Name the option (Size), add its values (S, M, L) and each combination gets its own price and stock.'],
                                ['Search engine listing', 'The title and description Google shows. Leave them empty and we use the product title and text.'],
                                ['Status', 'Active shows it in your store. Draft hides it.'],
                                ['Organisation', 'Product type, vendor, tags and categories.'],
                                ['GST', 'The GST rate and HSN code for this product. New products start with the default rate from Settings, Store details.'],
                            ],
                        },
                    },
                    {
                        note: 'Prices are in rupees. Whether GST is included in your prices follows your tax settings.',
                    },
                ],
            },
            {
                id: 'categories',
                title: 'Categories',
                blocks: [
                    {
                        p: 'Categories group products so shoppers can browse them. Create them in Categories, then tick them on each product. A category gets its own page in your store, and you can show categories on your home page.',
                    },
                ],
            },
            {
                id: 'stock',
                title: 'Stock and low-stock warnings',
                blocks: [
                    {
                        p: 'The Stock page lists every product and variant with what you have: In stock, Running low or Out of stock. Change a number there and the change is recorded with the reason.',
                    },
                    {
                        p: 'Set the level that counts as "running low" in Settings, Store details, under Notifications and inventory.',
                    },
                    {
                        p: 'Products you do not track stock for are always available.',
                    },
                ],
            },
            {
                id: 'import-export',
                title: 'Import and export (CSV)',
                blocks: [
                    {
                        p: 'Settings, Import and export lets you download your products, customers and stock as a CSV file and upload one to add or update many at once. Every import shows what worked and which rows had a problem, with the reason. Recent imports are listed at the bottom.',
                    },
                    {
                        p: 'Pictures in an import are downloaded in the background, so they appear a little after the products do.',
                    },
                    {
                        p: 'Moving from Shopify? See "Import from Shopify" under Apps.',
                    },
                ],
            },
        ],
    },
    {
        id: 'orders',
        title: 'Orders and customers',
        summary: 'Take an order from "placed" to "delivered", and handle problems.',
        articles: [
            {
                id: 'order-flow',
                title: 'How an order moves',
                blocks: [
                    {
                        p: "A new order appears in Orders and you get an email (to the notification address in Settings, Store details). The customer gets a confirmation email in your store's name. An order has two separate statuses: payment (waiting, paid, refunded) and shipping (not shipped, partly shipped, shipped).",
                    },
                    {
                        steps: [
                            'Open the order. The timeline on the page records everything that happens, with times.',
                            'Online payments mark themselves paid. For cash on delivery, mark it paid when you have collected the money.',
                            'Press the shipping button. Either enter the courier, tracking number and tracking link, or use "Book with courier" if Shiprocket or Delhivery is switched on.',
                            'The customer is emailed that it has shipped, with the tracking details.',
                        ],
                    },
                    {
                        p: 'You can ship in parts: tick only the items you are sending now. The rest stays waiting.',
                    },
                ],
            },
            {
                id: 'create-order',
                title: 'Create an order yourself',
                blocks: [
                    {
                        p: 'For phone and chat orders, use Orders, Create order. Search products, set quantities, choose or create the customer, add the address, pick the payment method, add a discount code or a custom shipping amount, and add notes. Stock and customer totals update exactly as for an online order.',
                    },
                ],
            },
            {
                id: 'cancel-refund',
                title: 'Cancel and refund',
                blocks: [
                    {
                        p: 'Cancel an order from the More actions menu. You can give a reason and choose to put the items back in stock.',
                    },
                    {
                        p: 'Refund from the same menu. Choose the amount (up to what was paid), the items, a reason, whether to restock and whether to email the customer.',
                    },
                    {
                        list: [
                            'Orders paid online through an app (Razorpay, Cashfree, StoreFolks Pay): the money is sent back through the same payment. If the provider refuses, nothing is recorded and you see why.',
                            'Cash on delivery and orders marked paid by hand: we record the refund; you return the money yourself.',
                            'A refund needs a paid order. An unpaid order is cancelled, not refunded.',
                        ],
                    },
                ],
            },
            {
                id: 'invoices',
                title: 'GST invoices',
                blocks: [
                    {
                        p: 'Open an order and print the invoice. It shows CGST and SGST for orders within your state and IGST for other states, uses your legal name, GSTIN and address from Settings, Store details, and numbers invoices with your own prefix (Settings, Store details, Taxes and invoices).',
                    },
                ],
            },
            {
                id: 'customers',
                title: 'Customers and accounts',
                blocks: [
                    {
                        p: 'Everyone who orders appears in Customers with their orders, contact details, addresses and your private notes. You can also add customers yourself.',
                    },
                    {
                        p: 'Settings, Payments and accounts, Customer accounts controls how shoppers check out:',
                    },
                    {
                        list: [
                            'Guest checkout or account: shoppers can buy straight away or log in first. Best for most stores.',
                            'Account required: shoppers must log in or sign up before they can check out.',
                            'No accounts: everyone checks out as a guest, and login pages are hidden.',
                        ],
                    },
                    {
                        p: 'Shoppers with an account see their orders, saved addresses and profile on your store.',
                    },
                ],
            },
            {
                id: 'discounts',
                title: 'Discount codes',
                blocks: [
                    {
                        p: 'Discounts, Create discount. Give the code, say what it does (a percentage or a fixed amount), and set conditions: a minimum order value, a total number of uses, and start and end dates. Shoppers type the code in their cart. A code stops working by itself after its end date.',
                    },
                ],
            },
        ],
    },
    {
        id: 'design',
        title: 'Design your store',
        summary: 'Themes, the page editor and blocks.',
        articles: [
            {
                id: 'themes',
                title: 'Pick a theme',
                blocks: [
                    {
                        p: 'Design shows your current theme and the themes you can switch to. A theme sets colours, fonts, the shape of buttons and cards, the header and footer, and how the product, cart, checkout and account pages are laid out. Different themes are built for different kinds of store: fashion, beauty, electronics, food, home, jewellery.',
                    },
                    {
                        p: 'Changing theme changes the look. Your products, orders and customers are never touched.',
                    },
                ],
            },
            {
                id: 'editor',
                title: 'The page editor',
                blocks: [
                    {
                        p: 'Open Design, then edit a page: your home page, any page you added, or the product, category, cart, checkout and account pages. A page is a stack of blocks.',
                    },
                    {
                        list: [
                            'Add a block from the list, drag blocks to reorder them, remove the ones you do not want.',
                            'Each block has a form on the right: text, pictures, links, which products to show.',
                            'Most blocks have several looks (variants). Swap the look in one click and your words stay.',
                            'Each block has style choices: background, alignment, spacing, and whether it shows on mobile, desktop or both.',
                            'Changes are saved as a draft. Publish when you are happy. Earlier versions are kept so you can go back.',
                            'Header, footer and the announcement bar are shared by every page: edit them once.',
                        ],
                    },
                    {
                        note: 'Product, cart, checkout and account pages have essential blocks that you can restyle but not delete, so customers can always buy.',
                    },
                ],
            },
            {
                id: 'blocks-tab',
                title: 'The Blocks tab: blocks that came with your theme',
                blocks: [
                    {
                        p: 'Some themes bring blocks of their own, designed to go with the theme. When you apply such a theme its blocks are added to your editor, under the Blocks tab, next to the standard ones. They are part of your store while you use the theme, and you can place them on any page.',
                    },
                    {
                        p: 'Removing a block from the list asks you first, because pages that use it would lose that section.',
                    },
                ],
            },
            {
                id: 'navigation',
                title: 'Menus (navigation)',
                blocks: [
                    {
                        p: 'Design, Navigation edits the menus shoppers use. The header menu takes up to 8 items; give an item dropdown links and it opens a menu on hover (and in the side menu on phones). The footer takes up to 4 columns of links, such as Shop, Help and About.',
                    },
                    {
                        p: 'Press the link button on a menu item to choose where it goes. A panel opens with groups: Home page, Store pages (cart, search, log in, create an account, my account, my orders, and Wishlist, Reward coins and Store credit when those apps are on), Your pages, Categories, Products, and Web address. Open a group to see its links, or type in the search box to look through all of them at once. Products and categories load as you go, so it stays quick however many you have.',
                    },
                    {
                        p: 'Move items up and down, then Save menus: the change is live straight away. A link to a page that is later deleted or switched off (an app page, for example) simply disappears from the menu instead of leaving a dead link.',
                    },
                ],
            },
            {
                id: 'product-page-parts',
                title: 'Arrange the product page',
                blocks: [
                    {
                        p: 'Open the product page in the editor and select Product details. Under Parts you can drag the title, price, options, buy buttons, promises, description and details into any order, remove the ones you do not need, and add your own text, collapsible tabs (size guide, care, shipping) or dividers.',
                    },
                    {
                        note: 'The buy buttons are always kept, so a product can never be left without a way to buy it.',
                    },
                ],
            },
            {
                id: 'product-cards',
                title: 'Product cards',
                blocks: [
                    {
                        p: 'In the editor, Theme, Product cards sets how products look everywhere they are listed: the card style, photo shape, text alignment, whether to show the category label, Sale and New badges and the quick add button, and what happens on hover.',
                    },
                ],
            },
            {
                id: 'filters-badges',
                title: 'Category filters and badges',
                blocks: [
                    {
                        p: 'Category and search pages let shoppers narrow products by In stock, Price, Discount (10% or more up to 50% or more), Size and Colour (whenever your products have an option called Size, Colour or Color) and, when the Reviews app is on, Rating (3 or 4 stars and above). Choices stay in the address, so a shopper can share a filtered page, and paging keeps them.',
                    },
                    {
                        p: 'Product cards can show a Bestseller badge. It goes to your top sellers of the last 90 days (about one product in five, at most twelve, each with at least three units sold, cancelled orders never counted). You can also give any product the tag "bestseller" to show the badge by hand. Hide all card badges in the editor under Theme, Product cards.',
                    },
                ],
            },
            {
                id: 'demos',
                title: 'Try a template before you choose it',
                blocks: [
                    {
                        p: 'Every template has a live demo store with sample products, photos, reviews and offers, so you can click through the home page, a product, the cart and the language picker. Open Design, Change theme and press Live demo under a template, or use View live demo on our home page.',
                    },
                    {
                        note: 'Demo stores are read-only: you can fill a cart but not place an order, and nothing you do is saved. They are hidden from search engines.',
                    },
                ],
            },
            {
                id: 'language-currency',
                title: 'Language and currency',
                blocks: [
                    {
                        p: 'Settings, Language and currency lets shoppers read your store in their own language and see prices in their own currency. Tick the languages you want (Hindi, Bengali, Tamil, Telugu, Marathi, Gujarati, Kannada, Malayalam) and add currencies with what one unit is worth in rupees. A picker appears in your header.',
                    },
                    {
                        list: [
                            "Language changes the store's own wording: buttons, cart, checkout and account pages. What you wrote yourself (product names, descriptions, text in the editor) stays as you wrote it.",
                            'Orders are always charged in rupees. Other currencies only change how prices are shown, and the cart says plainly what will be charged.',
                            'You set the rates and they are not updated automatically. Change them whenever the exchange rate moves.',
                        ],
                    },
                    {
                        note: "Translations of the store wording are provided by us and may need a native speaker's review. Parts of the account area are still shown in English.",
                    },
                ],
            },
            {
                id: 'abandoned',
                title: 'Abandoned checkouts and subscribers',
                blocks: [
                    {
                        p: 'Sell, Abandoned checkouts lists carts that were left for over an hour without an order. If the shopper typed their email or phone at checkout, you can message them on WhatsApp or by email, or copy a link that puts their items straight back in their cart.',
                    },
                    {
                        p: 'Reports now show how many carts were started, reached checkout, became orders or were left behind, which products were added or left behind most, and how many orders were won back with a link.',
                    },
                    {
                        p: 'Sell, Subscribers lists everyone who signed up through the newsletter form on your store, with search, removal and an export to CSV.',
                    },
                ],
            },
            {
                id: 'pages',
                title: 'Add pages',
                blocks: [
                    {
                        p: 'Under Design, Store pages, add a page (About, Shipping policy, Contact) and choose what to start from. Pages are built in the same editor. Link to them from your menus and footer.',
                    },
                ],
            },
            {
                id: 'seo',
                title: 'Show up in Google',
                blocks: [
                    {
                        p: 'Settings, Store details, Search engines lets you set your home page title and description and paste a Google Search Console verification code. Each product also has a search listing you can edit. We generate a sitemap for your store automatically.',
                    },
                    {
                        p: 'If you use the Reviews app, star ratings can appear next to your products in Google results.',
                    },
                    {
                        p: 'What happens when you create your store: your home page starts with a search title (your store name and what you sell) and a short description, so it never appears in Google as a blank listing. Change both under Settings, Store details. Your sitemap and robots file work from the first minute, with nothing to set up.',
                    },
                    {
                        list: [
                            'Your sitemap is at your store address followed by /sitemap.xml. It lists your home page, your pages, your visible categories and every product that is on sale, with its pictures. Drafts, archived products and hidden categories are left out. It refreshes about once an hour.',
                            'Cart, checkout, account, order and search pages are marked so Google does not list them.',
                            'If you connect your own domain and make it primary, your free address redirects to it, so Google sees one store, not two.',
                            'Products carry price, stock and brand details Google understands, and star ratings only from real published reviews.',
                        ],
                    },
                    {
                        note: 'To appear in Google you still need to add your store in Google Search Console, paste its verification code here, and submit your sitemap address there once.',
                    },
                ],
            },
        ],
    },
    {
        id: 'payments',
        title: 'Payments',
        summary: 'Cash on delivery, your own gateway, or one of ours.',
        articles: [
            {
                id: 'payments-overview',
                title: 'How payments work here',
                blocks: [
                    {
                        p: "Customers pay on your store. With Razorpay, Cashfree or StoreFolks Pay the money goes straight from the customer to your payment account and the gateway pays you out. We never hold your money and never take a commission. The gateway's own fees, if any, are between you and the gateway.",
                    },
                    {
                        p: 'Every payment app has a Test mode. Use it to try a payment with fake money, then switch to Live once your gateway has approved your account.',
                    },
                    {
                        p: 'Turn payment apps on from the Apps page. Each one has a Settings button where you paste the keys.',
                    },
                ],
            },
            {
                id: 'cod',
                title: 'Cash on delivery',
                blocks: [
                    {
                        p: 'Cash on delivery is on for every store. Open it from Your apps. It has rules that protect you from orders that never arrive:',
                    },
                    {
                        list: [
                            'Name shown at checkout and a short note for the shopper.',
                            'A fee: none, a flat amount or a percentage; free above an order value.',
                            'Minimum and maximum order value.',
                            'Only some states, an allowed list of PIN codes, and a blocked list of PIN codes.',
                            'Blocked phone numbers and emails.',
                            'A limit on how many cash orders one phone number can have waiting at the same time.',
                            'Categories that cannot be paid in cash.',
                        ],
                    },
                    {
                        p: 'The page also shows how your cash orders did in the last 30 days: how many were placed, paid, still waiting and cancelled. When a shopper cannot use cash, checkout tells them why.',
                    },
                ],
            },
            {
                id: 'razorpay',
                title: 'Razorpay',
                blocks: [
                    {
                        steps: [
                            'In Razorpay, go to Account and Settings, API Keys and generate a key. Copy the Key ID (starts with rzp_test_ or rzp_live_) and the secret, which Razorpay shows only once.',
                            'On the Apps page, switch Razorpay on, open Settings and paste the Key ID and Key secret.',
                            'In Razorpay, add a webhook for the event payment_link.paid using the address shown in our Razorpay settings screen, and paste the webhook secret back.',
                            'Place a test order with your test key. When it works, put in your live key.',
                        ],
                    },
                    {
                        p: 'Keys are stored encrypted. Leave a secret field empty later to keep the saved one.',
                    },
                ],
            },
            {
                id: 'cashfree',
                title: 'Cashfree',
                blocks: [
                    {
                        steps: [
                            'In Cashfree, go to Developers, API Keys. Copy the App ID and the Secret key.',
                            'On the Apps page, switch Cashfree Payments on and open Settings. Choose Test or Live, then paste the App ID and Secret key.',
                            'Cashfree signs its payment notifications with your secret key, so there is no separate webhook secret to set up.',
                            'Test with Test mode, then switch to Live after Cashfree approves your account.',
                        ],
                    },
                ],
            },
            {
                id: 'storefolks-pay',
                title: 'StoreFolks Pay (no payment account yet)',
                blocks: [
                    {
                        p: "If you do not have a Razorpay or Cashfree account, open one with us in minutes. Your business gets its own Cashfree account, you complete Cashfree's verification (KYC), and Cashfree pays you directly. You take UPI, cards and netbanking. We take no commission.",
                    },
                    {
                        p: 'Switch StoreFolks Pay on from the Apps page and follow the steps. Your payment method appears at checkout once Cashfree has approved your account.',
                    },
                ],
            },
        ],
    },
    {
        id: 'shipping',
        title: 'Shipping',
        summary: 'What customers pay, and how parcels go out.',
        articles: [
            {
                id: 'rates',
                title: 'Shipping rates',
                blocks: [
                    {
                        p: 'Settings, Shipping. Add one or more rates. A rate has a name (Standard, Express), a price, and optionally an order value it starts from and an order value it goes up to. That is how you make "free shipping above Rs 999": a rate with price 0 from 999.',
                    },
                    {
                        p: 'Customers see the rates that fit their cart at checkout.',
                    },
                ],
            },
            {
                id: 'shiprocket',
                title: 'Shiprocket',
                blocks: [
                    {
                        steps: [
                            "In Shiprocket, go to Settings, API and add a new API user. Use that user's email and password, not your normal login.",
                            'On the Apps page, switch Shiprocket on, open Settings and enter the email, the password and your pickup location name exactly as it is in Shiprocket (Settings, Pickup Addresses).',
                            'Set the weight to use when a product has none, and a default parcel size.',
                            'Courier id is optional. Leave it empty and Shiprocket picks a courier by your account rules.',
                        ],
                    },
                    {
                        p: 'Then on any order press Book with courier. The shipment is created, the label is made, pickup is requested, and the tracking number lands on the order. The customer is emailed. Tracking is checked every two hours until the parcel is delivered, and the order shows its status.',
                    },
                ],
            },
            {
                id: 'delhivery',
                title: 'Delhivery',
                blocks: [
                    {
                        steps: [
                            'In Delhivery One, go to Settings, API Setup and copy your API token. Test and Live have different tokens.',
                            'On the Apps page, switch Delhivery on, open Settings, choose Test or Live and paste the token.',
                            'Enter your pickup location name exactly as it is registered with Delhivery, and your default weight and parcel size.',
                        ],
                    },
                    {
                        p: 'On an order press Book with courier. You get the waybill and a packing slip, the tracking number is added to the order, and tracking updates itself every two hours.',
                    },
                ],
            },
            {
                id: 'manual-shipping',
                title: 'Ship with any courier by hand',
                blocks: [
                    {
                        p: 'You are not limited to the connected couriers. On an order press the shipping button, type the courier name, the tracking number and (if you have one) the tracking link. The customer gets them in the shipped email.',
                    },
                ],
            },
        ],
    },
    {
        id: 'apps',
        title: 'Apps',
        summary: 'Switch on only what you need. Every app is included in your plan.',
        articles: [
            {
                id: 'apps-how',
                title: 'How apps work',
                blocks: [
                    {
                        p: 'Open Apps. Each app is a card with a switch. Before you turn one on you can read exactly what it is allowed to do. Many apps have a Settings button. Apps you switch on appear under Apps in the menu. An app with several pages opens like a folder, with each page and its settings under it.',
                    },
                    {
                        p: 'Turning an app off hides it from your store and your dashboard. Your data stays, and comes back if you turn it on again. Essential apps, like order emails, cannot be turned off.',
                    },
                ],
            },
            {
                id: 'reviews',
                title: 'Product reviews',
                blocks: [
                    {
                        p: 'Customers can rate and review products, with photos. Reviews from real buyers are marked Verified buyer. Star ratings show on product pages and can appear in Google results.',
                    },
                    {
                        list: [
                            'When a review comes in: hold every review until you approve it (the default), publish 4 and 5 star reviews from real buyers and hold the rest, or publish everything.',
                            'After an order ships, an email invites the customer to review what they bought. Choose how many days to wait, or turn it off.',
                            "Reply to a review publicly in your store's name. Hide or mark spam any review.",
                            'Import reviews from a CSV (Judge.me exports work as they are) and export yours.',
                            'Customers can mark reviews helpful and filter by stars, photos and verified buyers.',
                        ],
                    },
                ],
            },
            {
                id: 'returns',
                title: 'Returns and replacements',
                blocks: [
                    {
                        p: 'Once an order has shipped, its page (and the shopper\'s account page) shows "Return or replace items". The shopper picks the items, asks for a refund or a replacement, gives a reason and sends it. They need no account: the link in their order email is enough.',
                    },
                    {
                        steps: [
                            'The request appears in Returns, and the customer is emailed that you got it.',
                            'Approve it (add a note, such as where to send the parcel) or decline it with a reason. The customer is emailed either way.',
                            'When the parcel arrives, press Items received.',
                            "Finish: for a refund, confirm the amount (it starts as the items' value) and whether to put the items back in stock; the money goes back through the original payment. For a replacement, note how it is going out.",
                        ],
                    },
                    {
                        p: 'In Settings for the app you choose how many days after delivery a customer can ask (0 turns returns off) and whether refunds and replacements are each allowed. Only one request can be open per order, and the shopper can withdraw a request while it is waiting.',
                    },
                    {
                        note: 'Refunds on cash-on-delivery orders that are not marked paid cannot be sent from here; refund those by hand and record it on the order.',
                    },
                ],
            },
            {
                id: 'rewards',
                title: 'Reward coins',
                blocks: [
                    {
                        p: 'Shoppers with an account earn coins on every paid order and a bonus when they sign up, and spend them as money off. Switch the app on under Apps; it is off until you do.',
                    },
                    {
                        list: [
                            'In Settings for the app, set the coins earned for every ₹100, the welcome bonus, how many coins equal ₹1 off, and the fewest coins that can be spent at once.',
                            'Coins are added when an order is paid (for cash on delivery, when you mark it paid). A cancelled order takes its coins back, and a part refund takes back a share.',
                            'At the cart, a shopper with enough coins taps Use coins. That turns them into a single-use discount code for that order; if the order is cancelled or the code runs out unused, the coins come back.',
                            'The product page shows how many coins a purchase earns, and a Rewards button (and a Rewards page) explains the programme.',
                        ],
                    },
                    {
                        p: 'Open Reward coins in the sidebar to see who holds what and to add or remove coins by hand, with a note the shopper sees.',
                    },
                    {
                        note: 'Coins and a discount code cannot be used on the same order, and only shoppers with an account earn coins.',
                    },
                ],
            },
            {
                id: 'store-credit',
                title: 'Store credit',
                blocks: [
                    {
                        p: 'Give a customer credit to spend in your store: a gift, a goodwill refund, or a return you settle as credit. They see it under Store credit in their account and spend it from the cart.',
                    },
                    {
                        steps: [
                            'Switch on Store credit under Apps, then open it from the sidebar.',
                            "Enter the customer's email, the amount and an optional note, and press Save. Use Remove to take credit back.",
                            'At the cart the customer taps Use credit. It becomes a single-use code for that order; if the order is cancelled, or the code runs out unused, the credit goes back.',
                        ],
                    },
                    {
                        note: 'Credit and a discount code cannot be used on the same order.',
                    },
                ],
            },
            {
                id: 'whatsapp',
                title: 'WhatsApp chat button',
                blocks: [
                    {
                        p: 'A green WhatsApp button floats on every page of your store. A shopper taps it and starts a chat with you from their own phone, with the product they were looking at already in the message. Nothing passes through us.',
                    },
                    {
                        p: 'Switch on WhatsApp chat under Apps, then in its Settings enter your number (10 digits, or with the country code), the first message, and whether the button sits bottom right or bottom left. The button stays hidden until you add a number.',
                    },
                ],
            },
            {
                id: 'wishlist',
                title: 'Wishlist',
                blocks: [
                    {
                        p: 'A heart on every product card and product page lets shoppers save things for later. Guests can save too, and their list follows them when they log in. A heart with a count also appears in your header (you can turn that off in the app settings).',
                    },
                    {
                        p: 'Open Wishlist under Apps to see which products are saved most and by how many shoppers. Products people save but do not buy are good candidates for a discount or a restock email.',
                    },
                    {
                        note: 'A shopper can save up to 200 products. Only products that are on sale (active) can be saved.',
                    },
                ],
            },
            {
                id: 'product-qa',
                title: 'Product questions',
                blocks: [
                    {
                        p: 'A Questions and answers section appears on every product page, with a form to ask a question. Nothing shows until you answer it: unanswered and hidden questions never appear on your store.',
                    },
                    {
                        steps: [
                            'Switch on Product questions under Apps and open Questions from the sidebar.',
                            'Type your answer under a question and press Publish answer. It shows on that product straight away.',
                            "If the shopper left an email, they are emailed your answer, in your store's name. You are also emailed whenever a new question comes in. Both can be turned off in the app settings.",
                        ],
                    },
                    {
                        p: 'Hide a question to remove it from the page without deleting it, or delete it for good. In the editor you can move the section or pick its layout (list, cards or rows that open).',
                    },
                ],
            },
            {
                id: 'offers',
                title: 'Offers box',
                blocks: [
                    {
                        p: 'Show bank offers, UPI cashback, no-cost EMI and coupon codes in a Best offers box on every product page, like big marketplaces do. Switch on Offers under Apps and add offers from the sidebar.',
                    },
                    {
                        list: [
                            'Each offer has a kind, a headline, optional details and terms, an optional code that shoppers can copy, and an optional "only for products from" amount.',
                            'The box shows three offers and a "View more" link for the rest, up to eight per product.',
                            'In the editor, the Best offers part of the product details can be moved like any other part.',
                        ],
                    },
                    {
                        note: 'Offers only inform. They never change a price or a total. If an offer needs a real discount (a code), also create it under Discounts so the shopper can use it at the cart.',
                    },
                ],
            },
            {
                id: 'meta',
                title: 'Meta Pixel and Conversions API',
                blocks: [
                    {
                        p: 'Tells Facebook and Instagram what shoppers do on your store, so your ads find buyers: page views, product views, add to cart, checkout started and purchases. Purchases are also sent from our server, so ad blockers cannot hide your sales.',
                    },
                    {
                        steps: [
                            "In Meta Events Manager, open your pixel's Settings and copy the Pixel ID (15 to 16 digits).",
                            'Under Conversions API in the same place, generate an access token. Without it only the browser reports.',
                            'Switch the app on, open Settings and paste both. Choose which events to report.',
                            'To check it, paste a Test event code from Events Manager (Test events), place a test order, and look for the events. Clear the code afterwards.',
                        ],
                    },
                ],
            },
            {
                id: 'shopify',
                title: 'Import from Shopify',
                blocks: [
                    {
                        p: 'Moves your Shopify store here: products with variants, pictures and collections, customers, and past orders. Run it again any time; it only adds what is missing.',
                    },
                    {
                        p: "Switch the app on and enter your Shopify store address (like yourstore.myshopify.com) and an Admin API access token from a custom app in your Shopify admin (Settings, Apps and sales channels, Develop apps). If you made your app in Shopify's Dev Dashboard, use its client ID and secret instead. A simpler one-click connection is planned.",
                    },
                ],
            },
            {
                id: 'restaurant',
                title: 'Restaurant: online ordering, dine-in and a counter POS',
                blocks: [
                    {
                        p: 'For restaurants and cafes. Switch it on, open Launch online, enter your name and phone, upload a logo and pick a colour, and your ordering store is live on the menu-first Tablefresh template: no banner, just your menu with a bar of sections, search, a veg-only switch and your order beside it.',
                    },
                    {
                        list: [
                            'Order types: guests choose Delivery, Takeaway or Dine-in on the menu. Takeaway and dine-in skip the address and any shipping charge. Turn any type off in the app settings, and set a usual wait such as 30 to 40 min.',
                            'Dine-in tables: open Table QR codes, choose how many tables you have, and print the sheet. A guest who scans a code lands on your menu with their table already chosen. No app to install.',
                            'Kitchen board: every order, from the store or the counter, appears here as a card (what to cook, which table, how long it has waited). Move it on with one tap: start cooking, then out for delivery, ready to collect or sent to the table, then delivered, collected or served. The page refreshes by itself and can beep when a new order arrives.',
                            'Order updates for customers: the order page shows a progress bar worded for their order (for example Order received, Being prepared, On its way to your table, Served) and refreshes by itself. The menu shows a "Your order" bar with a Track order link until the order is finished. Finishing a ticket completes the order in Orders.',
                            'Sold out today: under the kitchen board, tap a dish to take it off the menu when it runs out, and tap it again to bring it back. Dishes you hid yourself are never touched.',
                            'Veg and non-veg: tag a dish with veg, non-veg or egg (Products, Tags) and it gets the green, red or amber mark.',
                            'Orders show in Orders as usual, with Delivery, Takeaway or Dine-in and the table in the order notes.',
                            'Counter (POS): tap dishes, choose how it is served and how it is paid (cash, UPI, card, or Pay later), and the order goes to the kitchen. Pay later keeps an open tab for tables that eat first: collect it from Open tabs with cash, UPI or card when they are done. Print an 80 mm receipt.',
                        ],
                    },
                    {
                        note: 'Dishes with sizes (Half, Full) open the dish page to choose. Not part of this app yet: kitchen printers (KOT), food-delivery marketplace orders, per-dish prep times and split bills. Customers see every stage on their order page, and delivery and takeaway customers also get one email when the order is out for delivery or ready to collect (switch it off in the app settings).',
                    },
                ],
            },
            {
                id: 'emails',
                title: 'Order emails',
                blocks: [
                    {
                        p: "Always on. Customers get an email when their order is confirmed, shipped, cancelled or refunded, and you are told when a new order arrives. Emails go out in your store's name, with your logo and colour, and replies come to you.",
                    },
                    {
                        p: 'Cart reminder (off until you switch it on in the app settings): a shopper who gave their email at checkout and then left gets one email about two hours later, with their items and a button that restores their cart. They never get a second one, and nothing is sent to carts without an email, carts older than three days, or shoppers who already ordered.',
                    },
                ],
            },
        ],
    },
    {
        id: 'domains',
        title: 'Your address and domains',
        summary: 'Use your own www.yourshop.com.',
        articles: [
            {
                id: 'store-address',
                title: 'Your store address',
                blocks: [
                    {
                        p: 'Every store has a free address on our domain. It always works, even after you connect your own domain.',
                    },
                ],
            },
            {
                id: 'custom-domain',
                title: 'Connect your own domain',
                blocks: [
                    {
                        steps: [
                            'Buy a domain from any registrar (GoDaddy, Namecheap, BigRock and so on).',
                            'In Settings, Domains, enter it, for example www.yourshop.com.',
                            'We show the exact DNS record to add. Add it where you bought the domain, then press Check.',
                            'When the record is found, HTTPS is set up for you automatically. DNS changes can take a while to spread.',
                            'Make one domain the primary one: other addresses will point to it.',
                        ],
                    },
                    {
                        p: 'The number of custom domains depends on your plan. Removing a domain stops your store loading on that address.',
                    },
                ],
            },
        ],
    },
    {
        id: 'plans',
        title: 'Plans and billing',
        summary: 'What you pay and what is included.',
        articles: [
            {
                id: 'plans-how',
                title: 'Trial, plans and limits',
                blocks: [
                    {
                        p: "Your first 14 days are free with the Growth plan's limits and no card. After that choose a plan. Settings, Billing shows your plan, when it renews and how much of each limit you have used.",
                    },
                    {
                        table: {
                            head: ['Limit', 'What it counts'],
                            rows: [
                                ['Products', 'Products in your catalogue.'],
                                ['Orders a month', 'Orders placed in the calendar month. We never stop a customer buying because of this; we only ask you to move to a bigger plan.'],
                                ['Storage', 'Pictures and files you uploaded.'],
                                ['Custom domains', 'Domains you connected.'],
                            ],
                        },
                    },
                    {
                        p: 'Paying yearly costs ten months instead of twelve. GST (18%) is added when you pay. Payment is by Razorpay subscription. You can cancel from the same page and the plan stays active until the end of the period you paid for. To switch plan, cancel and choose the new one. Current prices and limits are on the pricing section of our home page.',
                    },
                    {
                        note: 'Whatever the plan, we never charge a percentage of your sales.',
                    },
                ],
            },
        ],
    },
    {
        id: 'settings',
        title: 'Settings',
        summary: 'Details that appear on invoices, emails and search results.',
        articles: [
            {
                id: 'store-settings',
                title: 'Store settings',
                blocks: [
                    {
                        table: {
                            head: ['Section', 'What you set'],
                            rows: [
                                ['Store details', 'Name, address and mobile number.'],
                                ['Business and GST', 'Legal business name, GSTIN, address, city, PIN code and state. These go on invoices; your state decides CGST and SGST or IGST.'],
                                ['Taxes and invoices', 'The default GST rate for new products and your invoice number prefix.'],
                                ['Notifications and inventory', 'The email that gets new-order alerts, and the level that counts as low stock.'],
                                ['Search engines', 'Home page title and description, and a Google Search Console verification code.'],
                            ],
                        },
                    },
                ],
            },
            {
                id: 'login',
                title: 'Your login and security',
                blocks: [
                    {
                        p: 'Settings, Profile for your name and email, and Settings, Security to change your password and manage passkeys (sign in with your fingerprint or phone unlock). Appearance switches the dashboard between light and dark.',
                    },
                ],
            },
        ],
    },
    {
        id: 'help',
        title: 'When something is wrong',
        summary: 'The common questions.',
        articles: [
            {
                id: 'faq',
                title: 'Quick answers',
                blocks: [
                    {
                        table: {
                            head: ['If', 'Try this'],
                            rows: [
                                ['Customers cannot pay online', 'Open the payment app. Check you are in the right mode (Test or Live), the keys are the ones for that mode, and your gateway has approved your account.'],
                                ['An order says waiting for payment', 'Online orders that are not paid after a short while are cancelled for you and the stock goes back. Cash on delivery orders wait until you mark them paid.'],
                                ['Tracking is not updating', "It updates every two hours after you book with Shiprocket or Delhivery. Check the app's settings are complete. Orders you shipped by hand do not update by themselves."],
                                ['A review is not showing', 'By default every review waits for your approval. Open Reviews and press Approve.'],
                                ['My domain does not load', 'Check that the DNS record is exactly the one shown in Settings, Domains and press Check again. Allow time for DNS to spread.'],
                                ['A customer says they got no email', "Ask them to check spam. Emails come in your store's name; replies come to you. Make sure the email on the order is right."],
                                ['I added a product but cannot see it', 'Its status must be Active, and it needs a price. Check it is on the page you expect, or in a category.'],
                                ['I want to move from Shopify', 'Use the Import from Shopify app, or import a products CSV.'],
                            ],
                        },
                    },
                ],
            },
            {
                id: 'developers',
                title: 'Do you make themes or blocks?',
                blocks: [
                    {
                        p: 'Designers and developers can build themes from plain HTML and CSS, and blocks from a short description file, and offer them to every store. Ask to become a developer on the Developers page. The full guide, with sample files you can download, is on the developer documentation page.',
                    },
                ],
            },
        ],
    },
    {
        id: 'build',
        title: 'Build apps and templates',
        summary: 'How apps and themes work underneath, where their data lives, and what they can and cannot do.',
        articles: [
            {
                id: 'how-apps-work',
                title: 'How apps work and where their data lives',
                blocks: [
                    {
                        p: 'An app adds a feature to a store: reviews, returns, reward coins, a wishlist, a payment method. Apps are written and checked by the StoreFolks team. A store owner switches one on or off under Apps, and an app that is off is completely invisible on that store: no pages, no buttons, nothing runs.',
                    },
                    {
                        table: {
                            head: ['Where', 'What is kept'],
                            rows: [
                                ["The app's files", 'Its description (app.json) and its code. This is the app itself.'],
                                ['The package list', 'One entry per app and one per released version. A released version never changes; a change is a new version number.'],
                                ["The store's record of the app", "Only once the owner changes something: on or off, and the app's settings. Secret settings (API keys) are stored encrypted and never shown again."],
                                ["The app's own tables", "The app's data (saved products, reward entries, questions). Every row belongs to one store and one store can never read another's."],
                            ],
                        },
                    },
                    {
                        p: "A store that has never touched an app gets the app's default: apps marked on work from the first visit, apps marked off wait to be switched on. Essential apps cannot be switched off.",
                    },
                    {
                        p: 'Balances such as reward coins and store credit are never stored as one number. Each change is an entry with a reason and a note, and the balance is the sum, so any balance can be explained line by line.',
                    },
                ],
            },
            {
                id: 'app-parts',
                title: 'App pages, routes and menu links',
                blocks: [
                    {
                        p: "An app has two kinds of pages. Dashboard pages are for the store owner and live on the dashboard address. Store pages are for shoppers and live on the store's own address, in the store's theme with its header and footer.",
                    },
                    {
                        list: [
                            'Menu links: the app declares them in its description. They appear under Apps in the sidebar: one link is a plain item, several become a folder, and a Settings link is added when the app has settings.',
                            'Every page, in both kinds, returns "not found" while the app is off for that store.',
                            'Anything shoppers can submit is rate-limited, and a page that belongs to one customer is protected by a long random link, never by a guessable number.',
                            "An app can add a block to the editor (with at least three layouts), data for that block, a section placed on product pages by itself, a small floating button, a filter on category pages, an offer on the cart, a link in the shopper's account, timed jobs and emails sent in the store's name.",
                        ],
                    },
                ],
            },
            {
                id: 'app-limits',
                title: 'What an app can and cannot do',
                blocks: [
                    {
                        table: {
                            head: ['An app can', 'An app cannot'],
                            rows: [
                                ['React to orders, payments, refunds and new accounts', "Run its own scripts in a shopper's browser"],
                                ['Add pages, blocks, buttons, filters and offers that the storefront already knows how to draw', 'Change core code or special-case one store'],
                                ['Give money off by creating a single-use discount code', 'Change a price or an order total directly'],
                                ['Keep its own data, separated per store', "Read another store's data"],
                                ["Send email in the store's name", 'Show our name on a store or in its emails'],
                                ['Store settings, with secrets encrypted', 'Keep a secret in plain text'],
                            ],
                        },
                    },
                    {
                        note: 'Apps from outside developers are planned for a later phase. Today, outside developers build themes and blocks.',
                    },
                ],
            },
            {
                id: 'how-themes-work',
                title: 'How templates (themes) work',
                blocks: [
                    {
                        p: 'A template, also called a theme, decides how a store looks: colours, fonts, the top and bottom of every page, and the layout of the product, category, cart, checkout, login and account pages. It never changes your products, your words or your pictures.',
                    },
                    {
                        list: [
                            "What is stored per store: the theme's name, its design settings (colours, fonts, corners, buttons, product cards), the header and footer, and every page with its full history. A page's earlier versions are kept so you can restore them.",
                            'Applying a theme to an existing store makes a draft that you review and publish in the editor. A brand new store gets its first theme live straight away.',
                            'Applying a theme restyles the commerce pages at once. A page you edited by hand keeps what you wrote.',
                            'A template has no pictures of its own: its home page uses stand-in pictures for your kind of store until you upload your own, and they switch with the template.',
                        ],
                    },
                    {
                        p: 'Developers can build templates in plain HTML and CSS. A template can set every design option, choose layouts, define a starting home page and bring its own blocks. It cannot run scripts, use forms or iframes, load files from other sites, cover the page with fixed elements, or add behaviour. Behaviour comes from apps.',
                    },
                ],
            },
        ],
    },
];
