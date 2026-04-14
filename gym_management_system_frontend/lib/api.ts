type JsonRecord = Record<string, unknown>;

export class ApiError extends Error {
	status: number;
	payload: unknown;

	constructor(message: string, status: number, payload: unknown) {
		super(message);
		this.name = "ApiError";
		this.status = status;
		this.payload = payload;
	}
}

function isRecord(value: unknown): value is JsonRecord {
	return typeof value === "object" && value !== null && !Array.isArray(value);
}

function parseValidationErrors(errors: unknown): string | null {
	if (!isRecord(errors)) {
		return null;
	}

	for (const value of Object.values(errors)) {
		if (Array.isArray(value) && value.length > 0 && typeof value[0] === "string") {
			return value[0];
		}
	}

	return null;
}

function errorMessageFromPayload(payload: unknown, fallback: string): string {
	if (typeof payload === "string" && payload.trim()) {
		return payload;
	}

	if (!isRecord(payload)) {
		return fallback;
	}

	const message = payload.message;
	if (typeof message === "string" && message.trim()) {
		return message;
	}

	const error = payload.error;
	if (typeof error === "string" && error.trim()) {
		return error;
	}

	const validation = parseValidationErrors(payload.errors);
	if (validation) {
		return validation;
	}

	return fallback;
}

async function parseResponsePayload(response: Response): Promise<unknown> {
	const text = await response.text();

	if (!text) {
		return null;
	}

	try {
		return JSON.parse(text) as unknown;
	} catch {
		return text;
	}
}

function normalizePath(path: string): string {
	if (!path) {
		return "";
	}

	return path.startsWith("/") ? path : `/${path}`;
}

export function getApiBaseUrl(): string {
	return process.env.NEXT_PUBLIC_API_BASE_URL ?? "http://gym_management_system.test/api";
}

export function buildApiUrl(path: string): string {
	const base = getApiBaseUrl().replace(/\/$/, "");
	return `${base}${normalizePath(path)}`;
}

type JsonRequestOptions = {
	method?: "GET" | "POST" | "PUT" | "PATCH" | "DELETE";
	body?: unknown;
	token?: string;
	headers?: HeadersInit;
	next?: RequestInit["next"];
	cache?: RequestCache;
};

export async function apiRequest<T>(path: string, options: JsonRequestOptions = {}): Promise<T> {
	const headers = new Headers(options.headers);
	const hasJsonBody = options.body !== undefined && !(options.body instanceof FormData);

	if (hasJsonBody && !headers.has("Content-Type")) {
		headers.set("Content-Type", "application/json");
	}

	if (options.token) {
		headers.set("Authorization", `Bearer ${options.token}`);
	}

	const response = await fetch(buildApiUrl(path), {
		method: options.method ?? "GET",
		headers,
		body: options.body === undefined
			? undefined
			: hasJsonBody
				? JSON.stringify(options.body)
				: (options.body as BodyInit),
		cache: options.cache ?? "no-store",
		next: options.next,
	});

	const payload = await parseResponsePayload(response);

	if (!response.ok) {
		const fallback = `Request failed (${response.status})`;
		throw new ApiError(errorMessageFromPayload(payload, fallback), response.status, payload);
	}

	return payload as T;
}

export async function apiRequestSafe<T>(
	path: string,
	fallback: T,
	options: JsonRequestOptions = {},
): Promise<T> {
	try {
		return await apiRequest<T>(path, options);
	} catch {
		return fallback;
	}
}

export function unwrapData<T>(payload: unknown, fallback: T): T {
	if (isRecord(payload) && "data" in payload) {
		return (payload.data as T) ?? fallback;
	}

	if (payload === null || payload === undefined) {
		return fallback;
	}

	return payload as T;
}

export function isJsonRecord(value: unknown): value is JsonRecord {
	return isRecord(value);
}

export function toArray<T>(value: unknown): T[] {
	return Array.isArray(value) ? (value as T[]) : [];
}
