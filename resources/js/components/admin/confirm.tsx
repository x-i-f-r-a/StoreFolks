import { TriangleAlert } from 'lucide-react';
import {
    createContext,
    useCallback,
    useContext,
    useRef,
    useState,
} from 'react';
import type { ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { Modal } from '@/components/admin/modal';

export type ConfirmOptions = {
    title: string;
    description?: ReactNode;
    /** Label of the confirming button. */
    confirm?: string;
    cancel?: string;
    /** Red button for things that cannot be undone. */
    destructive?: boolean;
};

type Ask = (options: ConfirmOptions) => Promise<boolean>;

const ConfirmContext = createContext<Ask | null>(null);

/** Set by the provider, so event handlers outside React components can ask too. */
let globalAsk: Ask | null = null;

/** Same dialog as useConfirm, for plain functions. Falls back to the browser prompt if no provider is mounted. */
export const confirmDialog: Ask = (options) => (globalAsk ? globalAsk(options) : Promise.resolve(window.confirm(options.title)));

/**
 * Asks "are you sure?" in our own dialog instead of the browser's, so it looks
 * like the product, can explain what happens, and is keyboard and screen-reader friendly.
 *
 *   const confirm = useConfirm();
 *   if (await confirm({ title: 'Delete product?', destructive: true })) ...
 */
export function ConfirmProvider({ children }: { children: ReactNode }) {
    const [options, setOptions] = useState<ConfirmOptions | null>(null);
    const resolver = useRef<((value: boolean) => void) | null>(null);

    const ask = useCallback<Ask>(
        (next) =>
            new Promise<boolean>((resolve) => {
                resolver.current?.(false);
                resolver.current = resolve;
                setOptions(next);
            }),
        [],
    );

    globalAsk = ask;

    const close = (answer: boolean) => {
        resolver.current?.(answer);
        resolver.current = null;
        setOptions(null);
    };

    return (
        <ConfirmContext.Provider value={ask}>
            {children}
            <Modal
                open={options !== null}
                onOpenChange={(open) => !open && close(false)}
                size="md"
                kind={options?.destructive ? 'danger' : 'info'}
                title={options?.title ?? ''}
                description={options?.description}
                footer={
                    <>
                        <Button variant="outline" onClick={() => close(false)}>
                            {options?.cancel ?? 'Cancel'}
                        </Button>
                        <Button variant={options?.destructive ? 'destructive' : 'default'} onClick={() => close(true)} autoFocus>
                            {options?.confirm ?? (options?.destructive ? 'Delete' : 'Confirm')}
                        </Button>
                    </>
                }
            >
                {null}
            </Modal>
        </ConfirmContext.Provider>
    );
}

export function useConfirm(): Ask {
    const ask = useContext(ConfirmContext);

    // Outside the provider (an auth page, say) fall back to the browser so nothing silently deletes.
    return (
        ask ??
        ((options) => Promise.resolve(window.confirm(options.title)))
    );
}
