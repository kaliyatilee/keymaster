/**
 * Small JSON client for the few non-Inertia endpoints (typing sessions and
 * attempts). Sends Laravel's XSRF token from its cookie.
 */
export type JsonResponse<T> = { ok: boolean; status: number; data: T };

function xsrfToken(): string | null {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : null;
}

export async function postJson<T>(
    url: string,
    body: unknown,
): Promise<JsonResponse<T>> {
    const token = xsrfToken();
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(token ? { 'X-XSRF-TOKEN': token } : {}),
        },
        body: JSON.stringify(body),
    });

    let data: unknown = null;

    try {
        data = await response.json();
    } catch {
        data = null;
    }

    return { ok: response.ok, status: response.status, data: data as T };
}
