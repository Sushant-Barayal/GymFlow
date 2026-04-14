import { apiRequest, isJsonRecord } from "@/lib/api";

const TOKEN_STORAGE_KEY = "gymflow.auth.token";
const USER_STORAGE_KEY = "gymflow.auth.user";

type JsonRecord = Record<string, unknown>;

export type AuthUser = {
	id?: string;
	name: string;
	email?: string;
	role?: string;
};

function isBrowser(): boolean {
	return typeof window !== "undefined";
}

function pickString(obj: JsonRecord, keys: string[], fallback = ""): string {
	for (const key of keys) {
		const value = obj[key];
		if (typeof value === "string" && value.trim()) {
			return value;
		}
		if (typeof value === "number") {
			return String(value);
		}
	}

	return fallback;
}

function normalizeToken(value: string): string {
	const trimmed = value.trim();
	if (!trimmed) {
		return "";
	}

	if (trimmed.toLowerCase().startsWith("bearer ")) {
		return trimmed.slice(7).trim();
	}

	return trimmed;
}

function tokenFromRecord(obj: JsonRecord): string {
	const direct = pickString(obj, [
		"token",
		"access_token",
		"accessToken",
		"plainTextToken",
		"plain_text_token",
		"bearer_token",
		"api_token",
		"jwt",
	]);
	if (direct) {
		return normalizeToken(direct);
	}

	const candidateContainers = [
		obj.data,
		obj.meta,
		obj.result,
		obj.authorization,
		obj.auth,
		obj.tokens,
		obj.token,
	];

	for (const container of candidateContainers) {
		if (!isJsonRecord(container)) {
			continue;
		}

		const nested = tokenFromRecord(container);
		if (nested) {
			return nested;
		}
	}

	return "";
}

function toUser(raw: unknown): AuthUser {
	if (!isJsonRecord(raw)) {
		return { name: "Member" };
	}

	return {
		id: pickString(raw, ["id", "uuid"]),
		name: pickString(raw, ["name", "full_name", "username"], "Member"),
		email: pickString(raw, ["email"]),
		role: pickString(raw, ["role", "user_type"]),
	};
}

function extractAuthPayload(payload: unknown): { token: string; user: AuthUser } {
	if (!isJsonRecord(payload)) {
		return { token: "", user: { name: "Member" } };
	}

	const nested = isJsonRecord(payload.data) ? payload.data : payload;
	const token = tokenFromRecord(payload) || tokenFromRecord(nested);

	let userRaw: unknown = nested.user;
	if (!userRaw && isJsonRecord(payload.user)) {
		userRaw = payload.user;
	}
	if (!userRaw) {
		userRaw = nested;
	}

	return { token, user: toUser(userRaw) };
}

export function getAuthToken(): string {
	if (!isBrowser()) {
		return "";
	}

	return localStorage.getItem(TOKEN_STORAGE_KEY) ?? "";
}

export function setAuthToken(token: string): void {
	if (!isBrowser()) {
		return;
	}

	localStorage.setItem(TOKEN_STORAGE_KEY, token);
}

export function clearAuthToken(): void {
	if (!isBrowser()) {
		return;
	}

	localStorage.removeItem(TOKEN_STORAGE_KEY);
	localStorage.removeItem(USER_STORAGE_KEY);
}

export function getStoredUser(): AuthUser | null {
	if (!isBrowser()) {
		return null;
	}

	const raw = localStorage.getItem(USER_STORAGE_KEY);
	if (!raw) {
		return null;
	}

	try {
		return toUser(JSON.parse(raw) as unknown);
	} catch {
		return null;
	}
}

export function setStoredUser(user: AuthUser): void {
	if (!isBrowser()) {
		return;
	}

	localStorage.setItem(USER_STORAGE_KEY, JSON.stringify(user));
}

export async function loginMember(payload: { email: string; password: string }): Promise<AuthUser> {
	const response = await apiRequest<unknown>("/auth/login", {
		method: "POST",
		body: payload,
	});

	const auth = extractAuthPayload(response);

	if (!auth.token) {
		throw new Error("Login succeeded but no token was returned.");
	}

	setAuthToken(auth.token);
	setStoredUser(auth.user);

	return auth.user;
}

export async function registerMember(payload: {
	name: string;
	email: string;
	password: string;
	phone?: string;
	rfid_tag?: string;
}): Promise<void> {
	await apiRequest("/auth/register", {
		method: "POST",
		body: {
			...payload,
			password_confirmation: payload.password,
		},
	});
}

export async function fetchCurrentUser(token: string): Promise<AuthUser> {
	const response = await apiRequest<unknown>("/auth/me", {
		method: "GET",
		token,
	});

	const auth = extractAuthPayload(response);
	const user = auth.user;
	setStoredUser(user);

	return user;
}

export async function logoutMember(token: string): Promise<void> {
	try {
		await apiRequest("/auth/logout", {
			method: "POST",
			token,
		});
	} finally {
		clearAuthToken();
	}
}
