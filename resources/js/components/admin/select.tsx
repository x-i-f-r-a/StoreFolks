import { Check, ChevronDown, X } from 'lucide-react';
import ReactSelect, { components } from 'react-select';
import type { ClassNamesConfig, ClearIndicatorProps, DropdownIndicatorProps, GroupBase, MultiValue, OptionProps, SingleValue } from 'react-select';

import { cn } from '@/lib/utils';

export type SelectOption<V extends string | number = string | number> = { value: V; label: string; description?: string; disabled?: boolean };

/**
 * One searchable select for the whole dashboard, built on react-select.
 * It looks like our inputs, searches as you type, supports multiple choices,
 * and keeps its menu inside dialogs. Use it instead of a native <select> when
 * the list is long or a choice benefits from search.
 */

const classNames: ClassNamesConfig<SelectOption, boolean, GroupBase<SelectOption>> = {
    control: ({ isFocused, isDisabled }) =>
        cn(
            'min-h-9 w-full cursor-pointer rounded-md border bg-background px-1 text-sm shadow-xs transition-[box-shadow,border-color] duration-150',
            isFocused ? 'border-ring ring-[3px] ring-ring/40' : 'border-input hover:border-foreground/30',
            isDisabled && 'pointer-events-none opacity-50',
        ),
    valueContainer: () => 'gap-1 px-2 py-0.5',
    placeholder: () => 'text-muted-foreground',
    singleValue: () => 'text-foreground',
    input: () => 'text-foreground [&_input]:!shadow-none',
    indicatorsContainer: () => 'gap-0.5 pr-1',
    indicatorSeparator: () => 'hidden',
    clearIndicator: () => 'rounded p-1 text-muted-foreground hover:text-foreground',
    dropdownIndicator: ({ selectProps }) => cn('rounded p-1 text-muted-foreground transition-transform', selectProps.menuIsOpen && 'rotate-180'),
    menu: () => 'mt-1 overflow-hidden rounded-lg border bg-popover text-popover-foreground shadow-pop',
    menuList: () => 'scroll-light max-h-64 p-1',
    option: ({ isFocused, isSelected, isDisabled }) =>
        cn(
            'flex cursor-pointer items-center gap-2 rounded-md px-2.5 py-1.5 text-sm',
            isFocused && 'bg-accent',
            isSelected && 'font-semibold',
            isDisabled && 'cursor-not-allowed opacity-50',
        ),
    noOptionsMessage: () => 'px-3 py-4 text-center text-sm text-muted-foreground',
    multiValue: () => 'rounded-md bg-brand-soft text-brand',
    multiValueLabel: () => 'py-0.5 pr-0.5 pl-2 text-xs font-medium',
    multiValueRemove: () => 'rounded-r-md px-1 hover:bg-brand/15',
    group: () => 'py-1',
    groupHeading: () => 'px-2.5 py-1 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase',
};

/** The editor has its own neutral palette (it loads no dashboard tokens), so it gets its own skin. */
const editorClassNames: ClassNamesConfig<SelectOption, boolean, GroupBase<SelectOption>> = {
    ...classNames,
    control: ({ isFocused, isDisabled }) =>
        cn(
            'min-h-9 w-full cursor-pointer rounded-md border bg-ed-card px-1 text-sm transition-[box-shadow,border-color] duration-150',
            isFocused ? 'border-ed-brand ring-2 ring-ed-brand/25' : 'border-ed-line hover:border-ed-line-strong',
            isDisabled && 'pointer-events-none opacity-50',
        ),
    placeholder: () => 'text-ed-muted',
    singleValue: () => 'text-ed-ink',
    input: () => 'text-ed-ink [&_input]:!shadow-none',
    clearIndicator: () => 'rounded p-1 text-ed-muted hover:text-ed-ink',
    dropdownIndicator: ({ selectProps }) => cn('rounded p-1 text-ed-muted transition-transform', selectProps.menuIsOpen && 'rotate-180'),
    menu: () => 'mt-1 overflow-hidden rounded-lg border border-ed-line bg-ed-card text-ed-ink shadow-xl',
    option: ({ isFocused, isSelected, isDisabled }) =>
        cn('flex cursor-pointer items-center gap-2 rounded-md px-2.5 py-1.5 text-sm', isFocused && 'bg-ed-subtle', isSelected && 'font-semibold', isDisabled && 'cursor-not-allowed opacity-50'),
    noOptionsMessage: () => 'px-3 py-4 text-center text-sm text-ed-muted',
    multiValue: () => 'rounded-md bg-ed-brand-soft text-ed-brand-hover',
};

function Option(props: OptionProps<SelectOption, boolean, GroupBase<SelectOption>>) {
    const { data, isSelected } = props;

    return (
        <components.Option {...props}>
            <span className="min-w-0 flex-1">
                <span className="block truncate">{data.label}</span>
                {data.description && <span className="block truncate text-xs font-normal text-muted-foreground">{data.description}</span>}
            </span>
            {isSelected && <Check className="size-4 shrink-0 text-brand" aria-hidden="true" />}
        </components.Option>
    );
}

function Chevron(props: DropdownIndicatorProps<SelectOption, boolean, GroupBase<SelectOption>>) {
    return (
        <components.DropdownIndicator {...props}>
            <ChevronDown className="size-4" aria-hidden="true" />
        </components.DropdownIndicator>
    );
}

function Clear(props: ClearIndicatorProps<SelectOption, boolean, GroupBase<SelectOption>>) {
    return (
        <components.ClearIndicator {...props}>
            <X className="size-3.5" aria-hidden="true" />
        </components.ClearIndicator>
    );
}

type Common = {
    options: SelectOption[];
    id?: string;
    placeholder?: string;
    'aria-label'?: string;
    disabled?: boolean;
    /** Show the clear (x) button. */
    clearable?: boolean;
    /** Defaults to searchable when there are more than 7 choices. */
    searchable?: boolean;
    /** Turn off inside dialogs, where a menu rendered on the page body cannot be clicked. */
    portal?: boolean;
    invalid?: boolean;
    /** 'editor' skins it for the page editor, which does not load the dashboard theme. */
    tone?: 'dashboard' | 'editor';
    noOptionsText?: string;
    className?: string;
};

const shared = ({ options, searchable, portal = true, noOptionsText, invalid, tone = 'dashboard', ...rest }: Common) => ({
    options,
    isSearchable: searchable ?? options.length > 7,
    isOptionDisabled: (o: SelectOption) => !!o.disabled,
    unstyled: true,
    classNames: tone === 'editor' ? editorClassNames : classNames,
    components: { Option, DropdownIndicator: Chevron, ClearIndicator: Clear },
    noOptionsMessage: () => noOptionsText ?? 'Nothing matches',
    menuPortalTarget: portal && typeof document !== 'undefined' ? document.body : undefined,
    menuPosition: (portal ? 'fixed' : 'absolute') as 'fixed' | 'absolute',
    styles: { menuPortal: (base: object) => ({ ...base, zIndex: 100 }) },
    'aria-invalid': invalid || undefined,
    inputId: rest.id,
    'aria-label': rest['aria-label'],
    placeholder: rest.placeholder ?? 'Select...',
    isDisabled: rest.disabled,
    isClearable: rest.clearable,
});

/** Pick one. The value is the option's value, or null when nothing is chosen. */
export function Select<V extends string | number>({ value, onChange, ...common }: Common & { value: V | null | undefined; onChange: (value: V | null) => void }) {
    const selected = common.options.find((o) => o.value === value) ?? null;

    return (
        <div className={common.className}>
            <ReactSelect<SelectOption, false>
                {...(shared(common) as unknown as object)}
                value={selected}
                onChange={(o: SingleValue<SelectOption>) => onChange(o ? (o.value as V) : null)}
            />
        </div>
    );
}

/** Pick several. Returns the chosen values in the order they were picked. */
export function MultiSelect<V extends string | number>({ value, onChange, ...common }: Common & { value: V[]; onChange: (value: V[]) => void }) {
    const selected = value.map((v) => common.options.find((o) => o.value === v)).filter(Boolean) as SelectOption[];

    return (
        <div className={common.className}>
            <ReactSelect<SelectOption, true>
                {...(shared(common) as unknown as object)}
                isMulti
                closeMenuOnSelect={false}
                value={selected}
                onChange={(o: MultiValue<SelectOption>) => onChange(o.map((x) => x.value as V))}
            />
        </div>
    );
}
