import { Search } from 'lucide-react';
import type { ReactNode } from 'react';
import { createContext, useContext } from 'react';

/** Lets the "Add section" list be searched. The list belongs to Puck, so the query reaches its overrides through context. */
export const BlockSearchContext = createContext<{ query: string; setQuery: (q: string) => void; labels: Record<string, string> }>({ query: '', setQuery: () => {}, labels: {} });

function SearchBox({ children }: { children: ReactNode }) {
    const { query, setQuery } = useContext(BlockSearchContext);

    return (
        <div>
            <div className="sticky top-0 z-10 bg-white px-1 pb-2">
                <label className="relative block">
                    <span className="sr-only">Search sections</span>
                    <Search className="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-ed-muted" aria-hidden="true" />
                    <input
                        type="search"
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        placeholder="Search sections"
                        className="h-8 w-full rounded-md border border-ed-line bg-white pr-2 pl-8 text-[13px] outline-none focus-visible:border-ed-ring"
                    />
                </label>
            </div>
            {children}
        </div>
    );
}

function Item({ name, children }: { name: string; children: ReactNode }) {
    const { query, labels } = useContext(BlockSearchContext);
    const q = query.trim().toLowerCase();

    return !q || (labels[name] ?? name).toLowerCase().includes(q) ? (
        <>
            <span data-sf-shown-item />
            {children}
        </>
    ) : (
        <span data-sf-hidden-item />
    );
}

// Defined once, so Puck never remounts the search box while someone types.
export const blockSearchOverrides = {
    drawer: ({ children }: { children: ReactNode }) => <SearchBox>{children}</SearchBox>,
    drawerItem: ({ name, children }: { name: string; children: ReactNode }) => <Item name={name}>{children}</Item>,
};
