import { X } from 'lucide-react';
import { useState } from 'react';

import { Input } from '@/components/ui/input';

export function TagInput({
    value,
    onChange,
    placeholder = 'Add a tag and press Enter',
    id,
}: {
    value: string[];
    onChange: (tags: string[]) => void;
    placeholder?: string;
    id?: string;
}) {
    const [draft, setDraft] = useState('');

    const add = () => {
        const tag = draft.trim().replace(/,$/, '');

        if (tag && !value.includes(tag)) {
            onChange([...value, tag]);
        }

        setDraft('');
    };

    return (
        <div>
            <Input
                id={id}
                value={draft}
                placeholder={placeholder}
                onChange={(e) => setDraft(e.target.value)}
                onKeyDown={(e) => {
                    if (e.key === 'Enter' || e.key === ',') {
                        e.preventDefault();
                        add();
                    }
                }}
                onBlur={add}
            />
            {value.length > 0 && (
                <div className="mt-2 flex flex-wrap gap-1.5">
                    {value.map((t) => (
                        <span
                            key={t}
                            className="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-1 text-xs font-medium"
                        >
                            {t}
                            <button
                                type="button"
                                aria-label={`Remove ${t}`}
                                onClick={() =>
                                    onChange(value.filter((x) => x !== t))
                                }
                            >
                                <X className="size-3" />
                            </button>
                        </span>
                    ))}
                </div>
            )}
        </div>
    );
}
