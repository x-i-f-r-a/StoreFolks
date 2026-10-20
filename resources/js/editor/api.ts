/** Small fetch wrapper for the editor's JSON endpoints (Laravel CSRF via the XSRF cookie). */

export class ApiError extends Error {
    constructor(
        public status: number,
        message: string,
    ) {
        super(message);
    }
}

const xsrf = () => {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
};

async function request<T>(url: string, method: string, body?: BodyInit | null, json = true): Promise<T> {
    const res = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrf(),
            ...(json && body ? { 'Content-Type': 'application/json' } : {}),
        },
        body: body ?? undefined,
    });

    if (!res.ok) {
        const data = await res.json().catch(() => null);
        const first = data?.errors ? (Object.values(data.errors)[0] as string[])?.[0] : null;

        throw new ApiError(res.status, first ?? data?.message ?? `Request failed (${res.status})`);
    }

    return res.json() as Promise<T>;
}

export const api = {
    get: <T>(url: string) => request<T>(url, 'GET'),
    put: <T>(url: string, body: unknown) => request<T>(url, 'PUT', JSON.stringify(body)),
    post: <T>(url: string, body: unknown = {}) => request<T>(url, 'POST', JSON.stringify(body)),
    upload: <T>(url: string, file: File) => {
        const form = new FormData();
        form.append('file', file);

        return request<T>(url, 'POST', form, false);
    },
};
