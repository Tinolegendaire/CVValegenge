export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number,
    public readonly code: string = 'API_ERROR',
    public readonly violations: Array<{ field: string; message: string }> = []
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

const API_BASE = (import.meta.env.VITE_API_BASE_URL as string | undefined) ?? '/api/v1';

type TokenAccessor = () => string | null;
type RefreshHandler = () => Promise<string | null>;

let getAccessToken: TokenAccessor = () => null;
let refreshAccessToken: RefreshHandler = async () => null;
let pendingRefresh: Promise<string | null> | null = null;

export function configureApiAuthHandlers(
  tokenGetter: TokenAccessor,
  refreshHandler: RefreshHandler
): void {
  getAccessToken = tokenGetter;
  refreshAccessToken = refreshHandler;
}

async function performFetch(path: string, init: RequestInit = {}, retryOn401 = true): Promise<Response> {
  const headers = new Headers(init.headers);
  const token = getAccessToken();

  if (token) {
    headers.set('Authorization', `Bearer ${token}`);
  }

  if (!(init.body instanceof FormData) && !headers.has('Content-Type') && init.body !== undefined) {
    headers.set('Content-Type', 'application/json');
  }

  headers.set('Accept', 'application/json');

  const response = await fetch(`${API_BASE}${path}`, {
    ...init,
    headers,
    credentials: 'include',
  });

  if (response.status === 401 && retryOn401 && !path.startsWith('/auth/login') && !path.startsWith('/auth/refresh')) {
    if (!pendingRefresh) {
      pendingRefresh = refreshAccessToken().finally(() => {
        pendingRefresh = null;
      });
    }
    const newToken = await pendingRefresh;
    if (newToken) {
      return performFetch(path, init, false);
    }
  }

  return response;
}

async function parseError(response: Response): Promise<never> {
  let detail = `Erreur HTTP ${response.status}`;
  let code = 'HTTP_ERROR';
  let violations: Array<{ field: string; message: string }> = [];

  try {
    const body = (await response.json()) as {
      detail?: string;
      title?: string;
      violations?: Array<{ field: string; message: string }>;
    };
    if (typeof body.detail === 'string' && body.detail !== '') {
      detail = body.detail;
    }
    if (typeof body.title === 'string') {
      code = body.title;
    }
    if (Array.isArray(body.violations)) {
      violations = body.violations;
    }
  } catch {
    // Non-JSON error response
  }

  throw new ApiError(detail, response.status, code, violations);
}

export const apiClient = {
  async get<T>(path: string): Promise<T> {
    const res = await performFetch(path, { method: 'GET' });
    if (!res.ok) {
      await parseError(res);
    }
    return (await res.json()) as T;
  },

  async post<T>(path: string, body?: unknown, extraHeaders?: Record<string, string>): Promise<T> {
    const res = await performFetch(path, {
      method: 'POST',
      headers: extraHeaders,
      body: body instanceof FormData ? body : body !== undefined ? JSON.stringify(body) : undefined,
    });
    if (!res.ok) {
      await parseError(res);
    }
    return (await res.json()) as T;
  },

  async put<T>(path: string, body: unknown): Promise<T> {
    const res = await performFetch(path, {
      method: 'PUT',
      body: JSON.stringify(body),
    });
    if (!res.ok) {
      await parseError(res);
    }
    return (await res.json()) as T;
  },

  async patch<T>(path: string, body: unknown): Promise<T> {
    const res = await performFetch(path, {
      method: 'PATCH',
      body: JSON.stringify(body),
    });
    if (!res.ok) {
      await parseError(res);
    }
    return (await res.json()) as T;
  },

  async delete<T>(path: string): Promise<T> {
    const res = await performFetch(path, { method: 'DELETE' });
    if (!res.ok) {
      await parseError(res);
    }
    return (await res.json()) as T;
  },

  async downloadBlob(path: string, body?: unknown): Promise<{ blob: Blob; filename: string }> {
    const res = await performFetch(path, {
      method: body !== undefined ? 'POST' : 'GET',
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
    if (!res.ok) {
      await parseError(res);
    }
    const disposition = res.headers.get('Content-Disposition') ?? '';
    const match = /filename="([^"]+)"/.exec(disposition);
    const filename = match?.[1] ?? 'document-ats';

    return {
      blob: await res.blob(),
      filename,
    };
  },
};
