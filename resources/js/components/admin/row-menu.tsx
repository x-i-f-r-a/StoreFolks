import { Link } from '@inertiajs/react';
import { MoreHorizontal } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

import { Hint } from '@/components/admin/hint';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

export type RowAction =
    | { label: string; icon?: LucideIcon; href: string; onSelect?: never; destructive?: boolean }
    | { label: string; icon?: LucideIcon; onSelect: () => void; href?: never; destructive?: boolean }
    | 'separator';

/** The "..." menu at the end of a table row. Destructive actions go last, after a separator. */
export function RowMenu({ label, actions }: { label: string; actions: RowAction[] }) {
    return (
        <DropdownMenu>
            <Hint label="More actions">
                <DropdownMenuTrigger asChild>
                    <Button variant="ghost" size="icon-sm" aria-label={`${label}: more actions`}>
                        <MoreHorizontal />
                    </Button>
                </DropdownMenuTrigger>
            </Hint>
            <DropdownMenuContent align="end" className="min-w-44">
                {actions.map((a, i) =>
                    a === 'separator' ? (
                        <DropdownMenuSeparator key={i} />
                    ) : a.href ? (
                        <DropdownMenuItem key={a.label} asChild>
                            <Link href={a.href}>
                                {a.icon && <a.icon />} {a.label}
                            </Link>
                        </DropdownMenuItem>
                    ) : (
                        <DropdownMenuItem
                            key={a.label}
                            variant={a.destructive ? 'destructive' : undefined}
                            onSelect={a.onSelect}
                        >
                            {a.icon && <a.icon />} {a.label}
                        </DropdownMenuItem>
                    ),
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
