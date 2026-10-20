import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            store: {
                id: number;
                name: string;
                slug: string;
                domain: string;
                currency: string;
            } | null;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
