import { Input } from '@/components/ui/input';

/**
 * Rupee input. Value is a rupee string ("120.50"); convert with toPaise()
 * on submit.
 */
export function MoneyInput({
    value,
    onChange,
    id,
    placeholder = '0.00',
    invalid,
    disabled,
    'aria-label': ariaLabel,
}: {
    value: string;
    onChange: (value: string) => void;
    id?: string;
    placeholder?: string;
    invalid?: boolean;
    disabled?: boolean;
    /** Needed when there is no visible label, such as inside a table cell. */
    'aria-label'?: string;
}) {
    return (
        <div className="relative">
            <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted-foreground">
                ₹
            </span>
            <Input
                id={id}
                aria-label={ariaLabel}
                inputMode="decimal"
                className="pl-7"
                placeholder={placeholder}
                aria-invalid={invalid}
                disabled={disabled}
                value={value}
                onChange={(e) => {
                    const v = e.target.value.replace(/[^0-9.]/g, '');
                    const parts = v.split('.');
                    onChange(
                        parts.length > 2
                            ? `${parts[0]}.${parts.slice(1).join('')}`
                            : parts.length === 2
                              ? `${parts[0]}.${parts[1].slice(0, 2)}`
                              : v,
                    );
                }}
            />
        </div>
    );
}
