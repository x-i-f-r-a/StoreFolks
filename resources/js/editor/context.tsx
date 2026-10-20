import { createContext, useContext } from 'react';

import type { Tokens } from '../storefront/types';
import type { EditorPageProps } from './types';

export type EditorContextValue = {
    options: EditorPageProps['options'];
    samples: EditorPageProps['samples'];
    tokens: Tokens;
    themeStyle: { href: string; scope: string } | null;
};

const EditorContext = createContext<EditorContextValue | null>(null);

export const EditorProvider = EditorContext.Provider;

export function useEditorContext(): EditorContextValue {
    const value = useContext(EditorContext);

    if (!value) {
        throw new Error('useEditorContext must be used inside <EditorProvider>.');
    }

    return value;
}
