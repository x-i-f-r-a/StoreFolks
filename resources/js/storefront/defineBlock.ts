import type { BlockDefinition, Field } from './types';

/** Declare a block. The registry collects every block folder automatically. */
export function defineBlock<P>(definition: BlockDefinition<P>): BlockDefinition<P> {
    if (Object.keys(definition.variants).length < 3) {
        throw new Error(`Block "${definition.type}" needs at least 3 layout variants.`);
    }

    return definition;
}

/** Short constructors for the field description. */
export const f = {
    text: (label: string, opts: { placeholder?: string; max?: number } = {}): Field => ({ type: 'text', label, ...opts }),
    textarea: (label: string, opts: { max?: number } = {}): Field => ({ type: 'textarea', label, ...opts }),
    number: (label: string, opts: { min?: number; max?: number } = {}): Field => ({ type: 'number', label, ...opts }),
    toggle: (label: string): Field => ({ type: 'toggle', label }),
    select: (label: string, options: { value: string; label: string }[]): Field => ({ type: 'select', label, options }),
    image: (label: string): Field => ({ type: 'image', label }),
    link: (label: string): Field => ({ type: 'link', label }),
    category: (label: string): Field => ({ type: 'category', label }),
    products: (label: string): Field => ({ type: 'products', label }),
    group: (label: string, fields: Record<string, Field>, defaultValue: Record<string, unknown>): Field => ({ type: 'group', label, fields, defaultValue }),
    list: (
        label: string,
        fields: Record<string, Field>,
        defaultItem: Record<string, unknown>,
        opts: { itemLabel?: string; max?: number } = {},
    ): Field => ({ type: 'list', label, fields, defaultItem, ...opts }),
};
