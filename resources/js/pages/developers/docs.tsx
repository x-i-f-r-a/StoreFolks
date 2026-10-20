import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { ReactNode } from 'react';

import { PageContainer, PageHeader, Section } from '@/components/admin/page-header';

type Props = {
    pieces: { name: string; container: boolean; options: { name: string; values: string }[] }[];
    fieldTypes: string[];
    blockCategories: string[];
    icons: string[];
    tokens: { name: string; default: string; values: string }[];
    fonts: string[];
    themeCategories: Record<string, string>;
    layouts: { announcement: string[]; header: string[]; footer: string[]; background: string[]; pages: Record<string, string[]> };
    limits: { themeKb: number; blockKb: number; nodes: number; depth: number };
    html: { tags: string[]; feeds: Record<string, string[]>; cssKb: number; nodes: number; depth: number; assetTypes: string[]; assetMb: number; totalMb: number; zipFiles: number; example: Record<string, string> };
    examples: { block: unknown; theme: unknown };
};

const Code = ({ children }: { children: ReactNode }) => <code className="rounded bg-muted px-1.5 py-0.5 font-mono text-xs">{children}</code>;
const FileBlock = ({ name, children }: { name: string; children: string }) => (
    <figure className="mb-3">
        <figcaption className="mb-1 font-mono text-xs font-medium">{name}</figcaption>
        <pre className="scroll-light max-h-80 overflow-auto rounded-xl bg-ink p-4 font-mono text-xs leading-relaxed text-ink-foreground">{children}</pre>
    </figure>
);
const Json = ({ value }: { value: unknown }) => <pre className="scroll-light max-h-96 overflow-auto rounded-xl bg-ink p-4 font-mono text-xs leading-relaxed text-ink-foreground">{JSON.stringify(value, null, 2)}</pre>;

export default function Docs(p: Props) {
    return (
        <>
            <Head title="Developer documentation" />
            <PageContainer narrow>
                <PageHeader
                    title="Developer documentation"
                    description="Everything you can put in a theme or a block. This page is generated from the same lists the checker uses, so it is always current."
                    backHref="/developers"
                    backLabel="Developers"
                />

                <Section title="How it works">
                    <ol className="list-decimal space-y-2 pl-5 text-sm">
                        <li>Ask to become a developer on the Developers page. We approve requests by hand.</li>
                        <li>Build a theme as a zip of HTML and CSS (see the next section), or write a manifest: one JSON file describing a theme or block. Both are data and styles only, with no code.</li>
                        <li>Upload it. The checker lists every problem at once. Fix and send again.</li>
                        <li>The StoreFolks team reviews it. When approved it appears in the Store for every merchant, free to add.</li>
                        <li>To change it later, send a new version number. A live version never changes, so merchants are never surprised.</li>
                    </ol>
                    <p className="mt-3 text-sm text-muted-foreground">
                        Apps (which run code) are built by the StoreFolks team. Themes are limited to {p.limits.themeKb} KB and blocks to {p.limits.blockKb} KB. Web addresses and scripts are never allowed; images and links always come from the
                        merchant's own fields.
                    </p>
                </Section>

                <Section title="Samples to start from">
                    <p className="mb-3 text-sm">Each one was checked with the same checker your upload goes through. Download, unzip, change, zip, upload.</p>
                    <ul className="space-y-2 text-sm">
                        {[
                            ['sample-theme.zip', 'A theme from HTML and CSS: a hero, a list of promises and a live product grid.'],
                            ['sample-block.zip', 'One block as a JSON file, with two looks, a list and a link.'],
                            ['sample-app.zip', 'The smallest app (for the StoreFolks team): an event listener, a dashboard page and a setting.'],
                        ].map(([file, what]) => (
                            <li key={file}>
                                <a href={`/developer-samples/${file}`} download className="font-mono font-medium underline underline-offset-4">
                                    {file}
                                </a>
                                <span className="text-muted-foreground"> {what}</span>
                            </li>
                        ))}
                    </ul>
                    <p className="mt-3 text-sm text-muted-foreground">The full written guide, with every hook an app can use and everything needed to run the platform, is the Developer Guide document in the project folder.</p>
                </Section>

                <Section title="Themes made of HTML and CSS (zip)">
                    <p className="mb-3 text-sm">
                        The easiest way to build a full theme: write ordinary HTML and CSS, zip the folder, upload it on the Developers page. Each block you write becomes a block merchants can drag, edit and rearrange in the page editor, and the
                        theme's stylesheet restyles the whole store. No JavaScript runs, so there is nothing to install or break.
                    </p>

                    <h3 className="mt-4 mb-2 font-semibold">1. The folder</h3>
                    <pre className="scroll-light overflow-auto rounded-xl bg-ink p-4 font-mono text-xs leading-relaxed text-ink-foreground">{`your-theme/
  theme.json            name, colours, fonts, which blocks are on the home page
  blocks/
    hero/
      block.json        the form: what the merchant can edit
      block.html        the markup
      block.css         the styles for this block
    products/ ...       one folder per block, up to 16
  assets/
    css/theme.css       optional extra stylesheets, listed in theme.json "css"
    img/ ...            pictures
    fonts/ ...          web fonts`}</pre>
                    <p className="mt-2 text-sm text-muted-foreground">
                        Zip the folder (the zip may hold <Code>theme.json</Code> at the top or inside one folder). Up to {p.html.zipFiles} files. Pictures and fonts: {p.html.assetTypes.join(', ')}; {p.html.assetMb} MB each, {p.html.totalMb} MB in
                        total, and the upload must fit what this server accepts (shown on the upload form). Scripts, HTML pages and links inside a zip are ignored or refused.
                    </p>

                    <h3 className="mt-5 mb-2 font-semibold">2. theme.json</h3>
                    <p className="mb-2 text-sm">
                        Same as a normal theme (<Code>id</Code> like <Code>you/your-theme</Code>, <Code>name</Code>, <Code>version</Code>, <Code>category</Code>, <Code>tokens</Code>, <Code>layout</Code>, <Code>page_layouts</Code>), with two
                        differences. <Code>home</Code> lists your blocks in order instead of a full <Code>home_template</Code>, and <Code>css</Code> lists the stylesheet files, in order, relative to the zip. The header, footer, cart and checkout use
                        the built-in layouts you pick in <Code>layout</Code> and <Code>page_layouts</Code>; your CSS can restyle them too.
                    </p>
                    <FileBlock name="theme.json">{p.html.example['theme.json']}</FileBlock>

                    <h3 className="mt-5 mb-2 font-semibold">3. A block: block.json, block.html, block.css</h3>
                    <p className="mb-2 text-sm">
                        <Code>block.json</Code> holds <Code>name</Code>, <Code>description</Code>, <Code>category</Code>, <Code>fields</Code> (the form, same types as in Blocks below), <Code>defaults</Code>, and optionally <Code>"flush": true</Code>{' '}
                        (full width, no page margins; default) and <Code>"data": ["products"]</Code>. The HTML draws it:
                    </p>
                    <FileBlock name="blocks/products/block.json">{p.html.example['blocks/products/block.json']}</FileBlock>
                    <FileBlock name="blocks/products/block.html">{p.html.example['blocks/products/block.html']}</FileBlock>
                    <FileBlock name="blocks/products/block.css">{p.html.example['blocks/products/block.css']}</FileBlock>

                    <h3 className="mt-5 mb-2 font-semibold">4. Connecting the HTML to the form and the store</h3>
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full min-w-[32rem] text-sm">
                            <caption className="sr-only">Attributes that connect HTML to the form and the store</caption>
                            <thead className="bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th scope="col" className="p-2.5">
                                        Write
                                    </th>
                                    <th scope="col" className="p-2.5">
                                        What it does
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {[
                                    ['{{heading}}', "Puts the merchant's text in (also works in title, alt and aria-label). Inside a repeated element use {{item.title}}."],
                                    ['data-sf-src="image"', 'On an <img>: the picture comes from the image field named image. The src you write is shown until the merchant picks one.'],
                                    [
                                        'data-sf-href="link"',
                                        'On an <a>: the address comes from the link field named link (a page, product, category or address the merchant chooses). A link you type yourself is only kept if it is # or tel: / mailto:.',
                                    ],
                                    ['data-sf-if="field"', 'Shows the element only when that field has something in it.'],
                                    ['data-sf-each="points"', 'Repeats the element for every item of a list field. Use {{item.field}} inside it.'],
                                    [
                                        'data-sf-each="products"',
                                        'Repeats for the store\'s live products (set "data": ["products"] in block.json). Each has ' +
                                            (p.html.feeds.products ?? []).join(', ') +
                                            '. The merchant chooses which products with a category, products and source field, like the example.',
                                    ],
                                    ['data-sf-each="categories"', 'Repeats for the store\'s categories ("data": ["categories"]). Each has ' + (p.html.feeds.categories ?? []).join(', ') + '.'],
                                    ['style="..."', "Inline styles are moved into your block's stylesheet automatically."],
                                ].map(([a, b]) => (
                                    <tr key={a} className="border-t">
                                        <th scope="row" className="p-2.5 text-left align-top font-mono text-xs font-medium whitespace-nowrap">
                                            {a}
                                        </th>
                                        <td className="p-2.5 text-muted-foreground">{b}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <h3 className="mt-5 mb-2 font-semibold">5. What is allowed</h3>
                    <ul className="list-disc space-y-1.5 pl-5 text-sm">
                        <li>
                            Tags: <span className="text-muted-foreground">{p.html.tags.join(', ')}</span>. Anything else is replaced by what is inside it. Scripts, forms, inputs, iframes, video and embeds are removed.
                        </li>
                        <li>Attributes: class, id, role, aria-*, title, alt, width, height, loading and a few more. Event handlers (onclick and the like) and style are never kept.</li>
                        <li>
                            Pictures: only files from your assets folder (write them as <Code>assets/img/a.jpg</Code>) or from a merchant's image field. Pictures hosted elsewhere are removed.
                        </li>
                        <li>
                            CSS: up to {p.html.cssKb} KB per block. Every rule is automatically fenced to your block or theme, so it cannot style the editor, the checkout or anything else. <Code>html</Code>, <Code>body</Code> and <Code>:root</Code>{' '}
                            rules apply to your theme's own area. Not allowed and dropped: <Code>@import</Code>, addresses on other sites, <Code>position: fixed</Code>, <Code>image-set</Code>. <Code>z-index</Code> is capped at 100. Media queries,
                            keyframes, custom properties and web fonts all work.
                        </li>
                        <li>
                            Colours and fonts: use the store's own with <Code>var(--sf-brand)</Code>, <Code>var(--sf-surface)</Code>, <Code>var(--sf-subtle)</Code>, <Code>var(--sf-ink)</Code>, <Code>var(--sf-muted)</Code>, <Code>var(--sf-dark)</Code>
                            , <Code>var(--sf-font-heading)</Code>, <Code>var(--sf-font-body)</Code>, so one block looks right in every merchant's colours.
                        </li>
                        <li>
                            At most {p.html.nodes} elements and {p.html.depth} levels deep in one layout. Interactive things (sliders, tabs, menus that open) cannot ship scripts: use plain CSS (:hover, :focus-within, details/summary) or the built-in
                            blocks.
                        </li>
                    </ul>

                    <h3 className="mt-5 mb-2 font-semibold">6. Test, send, change, delete</h3>
                    <ol className="list-decimal space-y-1.5 pl-5 text-sm">
                        <li>
                            Check a folder on your own machine without uploading: <Code>php artisan themes:build-html path/to/your-theme</Code>. It lists everything that would be left out.
                        </li>
                        <li>
                            On the Developers page, choose your zip and press Check and send for review. You see the upload, the unpacking and a report of what was built and what was left out. Problems are listed so you can fix them and send again.
                        </li>
                        <li>The StoreFolks team reviews it. When approved it appears in the Store, and a merchant who applies it gets your blocks in their editor.</li>
                        <li>
                            To change it, raise <Code>version</Code> in <Code>theme.json</Code> and send it again. A published version never changes, so live stores are never surprised. A version still waiting for review can be replaced by sending
                            the same version again.
                        </li>
                        <li>Withdraw a version to stop new stores adding it (stores that use it keep it). Delete a package to remove all of its versions, its blocks and its files; this is only allowed while no store uses it.</li>
                    </ol>
                </Section>

                <Section title="Blocks">
                    <p className="mb-3 text-sm">
                        A block is a form the merchant fills in plus one or more layouts. Required: <Code>id</Code> (publisher/name), <Code>kind</Code> "block", <Code>name</Code>, <Code>version</Code> (like 1.0.0), <Code>category</Code> (
                        {p.blockCategories.join(', ')}), <Code>fields</Code>, <Code>defaults</Code> and <Code>variants</Code>.
                    </p>
                    <h3 className="mt-4 mb-2 font-semibold">Form fields</h3>
                    <p className="mb-2 text-sm">
                        Types: {p.fieldTypes.map((t) => <Code key={t}>{t}</Code>).reduce<ReactNode[]>((acc, el, i) => (i ? [...acc, ' ', el] : [el]), [])}. A <Code>list</Code> holds repeated items, each with its own fields. A <Code>select</Code>{' '}
                        needs <Code>options</Code>. Images and links have no default.
                    </p>
                    <h3 className="mt-4 mb-2 font-semibold">Layout pieces</h3>
                    <p className="mb-3 text-sm">
                        A layout is a tree of pieces: <Code>{`{ "t": "stack", "children": [ ... ] }`}</Code>. Text can use <Code>{'{{field}}'}</Code>, and <Code>{'{{item.field}}'}</Code> inside a <Code>repeat</Code>. Add <Code>"show": "field"</Code>{' '}
                        to a piece to show it only when that field has something in it. At most {p.limits.nodes} pieces, {p.limits.depth} levels deep.
                    </p>
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full min-w-[32rem] text-sm">
                            <caption className="sr-only">Layout pieces and their options</caption>
                            <thead className="bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th scope="col" className="p-2.5">
                                        Piece
                                    </th>
                                    <th scope="col" className="p-2.5">
                                        Options
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {p.pieces.map((piece) => (
                                    <tr key={piece.name} className="border-t align-top">
                                        <th scope="row" className="p-2.5 text-left font-mono font-medium">
                                            {piece.name}
                                            {piece.container && <span className="block text-xs font-normal text-muted-foreground">holds children</span>}
                                        </th>
                                        <td className="p-2.5">
                                            {piece.options.length === 0 ? (
                                                <span className="text-muted-foreground">none</span>
                                            ) : (
                                                <ul className="space-y-1">
                                                    {piece.options.map((o) => (
                                                        <li key={o.name}>
                                                            <Code>{o.name}</Code> <span className="text-muted-foreground">{o.values}</span>
                                                        </li>
                                                    ))}
                                                </ul>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <p className="mt-3 text-sm">Icons: {p.icons.map((i) => <Code key={i}>{i}</Code>).reduce<ReactNode[]>((acc, el, i) => (i ? [...acc, ' ', el] : [el]), [])}.</p>
                    <h3 className="mt-4 mb-2 font-semibold">Example</h3>
                    <Json value={p.examples.block} />
                </Section>

                <Section title="Themes">
                    <p className="mb-3 text-sm">
                        A theme sets the look of the whole store. Required: <Code>id</Code>, <Code>kind</Code> "theme", <Code>name</Code>, <Code>version</Code>, <Code>category</Code> ({Object.keys(p.themeCategories).join(', ')}), <Code>tokens</Code>,{' '}
                        <Code>layout</Code>, <Code>page_layouts</Code> and <Code>home_template</Code>. Use <Code>{'{{store.name}}'}</Code> where the store's name goes; it is the only placeholder.
                    </p>
                    <h3 className="mt-4 mb-2 font-semibold">A theme with its own blocks</h3>
                    <p className="text-sm">
                        A theme can bring blocks of its own: add a <Code>blocks</Code> list (up to 8 block manifests, same publisher) and use them in <Code>home_template</Code> by their id, like <Code>"type": "you/lookbook"</Code>. They are reviewed
                        and published together with the theme, and added to a store's editor when the theme is applied. A theme can also depend on blocks that are already published, from anyone, with <Code>requires</Code>:{' '}
                        <Code>["storefolks/feature-banner"]</Code>.
                    </p>
                    <h3 className="mt-4 mb-2 font-semibold">Tokens</h3>
                    <div className="overflow-x-auto rounded-xl border">
                        <table className="w-full min-w-[32rem] text-sm">
                            <caption className="sr-only">Design tokens</caption>
                            <thead className="bg-muted/50 text-left text-xs tracking-wide text-muted-foreground uppercase">
                                <tr>
                                    <th scope="col" className="p-2.5">
                                        Token
                                    </th>
                                    <th scope="col" className="p-2.5">
                                        Allowed
                                    </th>
                                    <th scope="col" className="p-2.5">
                                        Default
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {p.tokens.map((t) => (
                                    <tr key={t.name} className="border-t">
                                        <th scope="row" className="p-2.5 text-left font-mono font-medium">
                                            {t.name}
                                        </th>
                                        <td className="p-2.5 text-muted-foreground">{t.values}</td>
                                        <td className="p-2.5 font-mono text-xs">{t.default}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <p className="mt-3 text-sm">
                        Fonts: <span className="text-muted-foreground">{p.fonts.join(', ')}</span>.
                    </p>
                    <h3 className="mt-4 mb-2 font-semibold">Layouts</h3>
                    <ul className="space-y-1 text-sm">
                        <li>
                            <Code>layout.announcement</Code>: {p.layouts.announcement.join(', ')}
                        </li>
                        <li>
                            <Code>layout.announcementBg</Code>: {p.layouts.background.join(', ')}
                        </li>
                        <li>
                            <Code>layout.header</Code>: {p.layouts.header.join(', ')}
                        </li>
                        <li>
                            <Code>layout.footer</Code>: {p.layouts.footer.join(', ')}
                        </li>
                        {Object.entries(p.layouts.pages).map(([block, variants]) => (
                            <li key={block}>
                                <Code>page_layouts.{block}</Code>: {variants.join(', ')}
                            </li>
                        ))}
                    </ul>
                    <h3 className="mt-4 mb-2 font-semibold">Example</h3>
                    <Json value={p.examples.theme} />
                </Section>

                <p className="text-sm">
                    <Link href="/developers" className="inline-flex items-center gap-1 font-medium underline underline-offset-4">
                        <ArrowLeft className="size-4" aria-hidden="true" /> Back to Developers
                    </Link>
                </p>
            </PageContainer>
        </>
    );
}

Docs.layout = {
    breadcrumbs: [
        { title: 'Developers', href: '/developers' },
        { title: 'Documentation', href: '/developers/docs' },
    ],
};
