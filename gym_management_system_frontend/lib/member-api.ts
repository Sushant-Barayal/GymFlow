import { apiRequest, getApiBaseUrl, isJsonRecord, toArray, unwrapData } from "@/lib/api";
import type { AuthUser } from "@/lib/auth";

type JsonRecord = Record<string, unknown>;

export type MembershipInfo = {
	plan: string;
	status: string;
	expiry: string;
	daysLeft: number;
};

export type DashboardBooking = {
	id: string;
	name: string;
	trainer: string;
	time: string;
	day: string;
	duration: string;
};

export type PaymentItem = {
	id: string;
	description: string;
	amount: string;
	date: string;
	paid: boolean;
};

export type DashboardData = {
	user: AuthUser;
	membership: MembershipInfo;
	bookings: DashboardBooking[];
	payments: PaymentItem[];
	nextPaymentAmount: string;
	nextPaymentDate: string;
};

export type ClassSession = {
	id: string;
	name: string;
	trainer: string;
	time: string;
	day: string;
	duration: string;
	slots: number;
	total: number;
	bookingId?: string;
};

export type MemberProgram = {
	id: string;
	name: string;
	slug: string;
	description: string;
	trainer: string;
	schedule: string;
	duration: string;
	capacity: number;
	isActive: boolean;
};

export type MemberProgramsData = {
	programs: MemberProgram[];
	membershipPlan: string;
};

export type MemberPayment = {
	id: string;
	provider: string;
	reference: string;
	amount: string;
	currency: string;
	status: string;
	gatewayStatus: string;
	description: string;
	dueDate: string;
	paidAt: string;
	createdAt: string;
	metadata: JsonRecord;
};

export type PaymentProvider = "esewa" | "khalti";

export type PaymentCheckoutPayload = {
	provider: PaymentProvider;
	amount: number;
	description: string;
	due_date?: string;
	currency?: string;
};

export type PaymentCheckoutResult = {
	provider: PaymentProvider;
	status: string;
	message: string;
	reference: string;
	paymentId: string;
	paymentUrl: string;
	gateway: JsonRecord;
	esewa: EsewaCheckoutForm | null;
	raw: unknown;
};

export type EsewaCheckoutForm = {
	actionUrl: string;
	fields: Record<string, string>;
	transactionUuid: string;
	paymentId: string;
	raw: unknown;
};

export type EsewaVerifyResult = {
	provider: PaymentProvider;
	status: string;
	message: string;
	reference: string;
	gatewayStatus: string;
	payment: MemberPayment | null;
	raw: unknown;
};

export type MemberProfile = {
	id: string;
	name: string;
	email: string;
	phone: string;
	rfidTag: string;
	avatarUrl: string;
	settings: JsonRecord;
};

export type HelpTopic = {
	id: string;
	title: string;
	description: string;
	isActive: boolean;
};

export type HelpTicket = {
	id: string;
	subject: string;
	message: string;
	status: string;
	createdAt: string;
	topic: string;
};

const fallbackMembership: MembershipInfo = {
	plan: "Membership",
	status: "Active",
	expiry: "-",
	daysLeft: 0,
};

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

function pickNumber(obj: JsonRecord, keys: string[], fallback = 0): number {
	for (const key of keys) {
		const value = obj[key];
		if (typeof value === "number" && Number.isFinite(value)) {
			return value;
		}
		if (typeof value === "string" && value.trim()) {
			const parsed = Number(value);
			if (Number.isFinite(parsed)) {
				return parsed;
			}
		}
	}

	return fallback;
}

function pickBoolean(obj: JsonRecord, keys: string[], fallback = false): boolean {
	for (const key of keys) {
		const value = obj[key];
		if (typeof value === "boolean") {
			return value;
		}

		if (typeof value === "number") {
			return value === 1;
		}

		if (typeof value === "string") {
			const normalized = value.toLowerCase();
			if (normalized === "true" || normalized === "1") {
				return true;
			}
			if (normalized === "false" || normalized === "0") {
				return false;
			}
		}
	}

	return fallback;
}

function toDisplayDate(value: string): string {
	if (!value) {
		return "-";
	}

	const date = new Date(value);
	if (Number.isNaN(date.getTime())) {
		return value;
	}

	return new Intl.DateTimeFormat("en-US", {
		month: "short",
		day: "numeric",
		year: "numeric",
	}).format(date);
}

function toDisplayTime(value: string): string {
	if (!value) {
		return "-";
	}

	const parsed = new Date(value);
	if (Number.isNaN(parsed.getTime())) {
		const timeOnly = new Date(`1970-01-01T${value}`);
		if (Number.isNaN(timeOnly.getTime())) {
			return value;
		}

		return new Intl.DateTimeFormat("en-US", {
			hour: "numeric",
			minute: "2-digit",
			hour12: true,
		}).format(timeOnly);
	}

	return new Intl.DateTimeFormat("en-US", {
		hour: "numeric",
		minute: "2-digit",
		hour12: true,
	}).format(parsed);
}

function calcDaysLeft(expiry: string): number {
	if (!expiry) {
		return 0;
	}

	const expiryDate = new Date(expiry);
	if (Number.isNaN(expiryDate.getTime())) {
		return 0;
	}

	const today = new Date();
	const msPerDay = 1000 * 60 * 60 * 24;
	return Math.max(0, Math.ceil((expiryDate.getTime() - today.getTime()) / msPerDay));
}

function normalizeUser(raw: unknown): AuthUser {
	if (!isJsonRecord(raw)) {
		return { name: "Member" };
	}

	return {
		id: pickString(raw, ["id", "uuid"]),
		name: pickString(raw, ["name", "full_name"], "Member"),
		email: pickString(raw, ["email"]),
		role: pickString(raw, ["role", "user_type"]),
	};
}

function normalizeMembership(raw: unknown): MembershipInfo {
	const data = unwrapData(raw, {});
	if (!isJsonRecord(data)) {
		return fallbackMembership;
	}

	const expiryRaw = pickString(data, ["expiry", "expires_at", "end_date"]);
	const daysLeft = pickNumber(data, ["days_left"], calcDaysLeft(expiryRaw));

	return {
		plan: pickString(data, ["plan", "plan_name", "membership_plan"], "Membership"),
		status: pickString(data, ["status"], "Active"),
		expiry: expiryRaw ? toDisplayDate(expiryRaw) : "-",
		daysLeft,
	};
}

function extractSessionInfo(raw: unknown): JsonRecord {
	if (!isJsonRecord(raw)) {
		return {};
	}

	if (isJsonRecord(raw.class_session)) {
		return raw.class_session;
	}

	if (isJsonRecord(raw.session)) {
		return raw.session;
	}

	return raw;
}

function normalizeBooking(raw: unknown): DashboardBooking | null {
	if (!isJsonRecord(raw)) {
		return null;
	}

	const session = extractSessionInfo(raw);
	const dateRaw = pickString(session, ["date", "session_date", "start_date", "starts_at"]);

	return {
		id: pickString(raw, ["id", "uuid"], pickString(session, ["id", "uuid"])),
		name: pickString(session, ["name", "title", "program_name"], "Class Session"),
		trainer: pickString(session, ["trainer", "trainer_name", "coach"], "GymFlow Coach"),
		time: toDisplayTime(pickString(session, ["time", "start_time", "starts_at"], "")),
		day: dateRaw ? toDisplayDate(dateRaw) : "Upcoming",
		duration: pickString(session, ["duration", "duration_text"], "-"),
	};
}

function normalizePayment(raw: unknown): PaymentItem | null {
	if (!isJsonRecord(raw)) {
		return null;
	}

	const amount = pickString(raw, ["amount", "total", "price"], "0");
	const currency = pickString(raw, ["currency"], "Rs");

	return {
		id: pickString(raw, ["id", "uuid"]),
		description: pickString(raw, ["description", "title", "reference"], "Membership Payment"),
		amount: `${currency} ${amount}`,
		date: toDisplayDate(pickString(raw, ["date", "paid_at", "created_at"], "")),
		paid: pickString(raw, ["status"], "paid").toLowerCase() !== "pending",
	};
}

function normalizeSession(raw: unknown): ClassSession | null {
	if (!isJsonRecord(raw)) {
		return null;
	}

	const available = pickNumber(raw, ["available_slots", "slots", "remaining_slots"], 0);
	const booked = pickNumber(raw, ["booked_slots"], 0);
	const total = pickNumber(raw, ["total_slots", "capacity"], booked + available);
	const dateRaw = pickString(raw, ["date", "session_date", "start_date", "starts_at"]);

	return {
		id: pickString(raw, ["id", "uuid"]),
		name: pickString(raw, ["name", "title", "program_name"], "Class Session"),
		trainer: pickString(raw, ["trainer", "trainer_name", "coach"], "GymFlow Coach"),
		time: toDisplayTime(pickString(raw, ["time", "start_time", "starts_at"], "")),
		day: dateRaw ? toDisplayDate(dateRaw) : "-",
		duration: pickString(raw, ["duration", "duration_text"], "-"),
		slots: available,
		total: total || available,
	};
}

function normalizeProgram(raw: unknown): MemberProgram | null {
	if (!isJsonRecord(raw)) {
		return null;
	}

	return {
		id: pickString(raw, ["id", "uuid"]),
		name: pickString(raw, ["name", "title"], "Program"),
		slug: pickString(raw, ["slug"]),
		description: pickString(raw, ["description"], ""),
		trainer: pickString(raw, ["trainer"], "GymFlow Team"),
		schedule: pickString(raw, ["schedule"], "Flexible"),
		duration: pickString(raw, ["duration"], "Varies"),
		capacity: pickNumber(raw, ["capacity"], 0),
		isActive: pickBoolean(raw, ["is_active"], true),
	};
}

function normalizeMemberPayment(raw: unknown): MemberPayment | null {
	if (!isJsonRecord(raw)) {
		return null;
	}

	const nestedGateway = isJsonRecord(raw.gateway) ? raw.gateway : {};
	const metadata = isJsonRecord(raw.metadata)
		? raw.metadata
		: isJsonRecord(raw.meta)
			? raw.meta
			: isJsonRecord(raw.gateway_data)
				? raw.gateway_data
				: isJsonRecord(raw.gateway_response)
					? raw.gateway_response
					: nestedGateway;

	const amount = pickString(raw, ["amount", "total", "price"], "0");
	const currency = pickString(raw, ["currency"], "USD");
	const provider = pickString(
		raw,
		["provider", "payment_provider", "gateway_provider", "gateway", "method"],
		pickString(nestedGateway, ["provider", "name", "gateway", "method"], "esewa"),
	);

	return {
		id: pickString(raw, ["id", "uuid"]),
		provider,
		reference: pickString(raw, ["reference"], "-") || "-",
		amount,
		currency,
		status: pickString(raw, ["status"], "pending"),
		gatewayStatus: pickString(raw, ["gateway_status", "provider_status", "transaction_status"]),
		description: pickString(raw, ["description", "title"], "Membership Payment"),
		dueDate: toDisplayDate(pickString(raw, ["due_date", "due_at"], "")),
		paidAt: toDisplayDate(pickString(raw, ["paid_at", "payment_date", "completed_at"], "")),
		createdAt: toDisplayDate(pickString(raw, ["created_at"], "")),
		metadata,
	};
}

function normalizeProvider(value: string): PaymentProvider {
	const normalized = value.trim().toLowerCase();
	if (normalized.includes("khalti")) {
		return "khalti";
	}

	return "esewa";
}

function mergeJsonRecordSources(...sources: unknown[]): JsonRecord {
	return sources.reduce<JsonRecord>((acc, source) => {
		if (!isJsonRecord(source)) {
			return acc;
		}

		for (const [key, value] of Object.entries(source)) {
			acc[key] = value;
		}

		return acc;
	}, {});
}

function toStringRecord(raw: unknown): Record<string, string> {
	if (!isJsonRecord(raw)) {
		return {};
	}

	const record: Record<string, string> = {};
	for (const [key, value] of Object.entries(raw)) {
		if (typeof value === "string") {
			if (value.trim()) {
				record[key] = value;
			}
			continue;
		}

		if (typeof value === "number" || typeof value === "boolean") {
			record[key] = String(value);
		}
	}

	return record;
}

function mergeFormFieldSources(...sources: unknown[]): Record<string, string> {
	return sources.reduce<Record<string, string>>((acc, source) => {
		const record = toStringRecord(source);
		for (const [key, value] of Object.entries(record)) {
			if (!(key in acc)) {
				acc[key] = value;
			}
		}
		return acc;
	}, {});
}

function normalizeEsewaCheckout(raw: unknown): EsewaCheckoutForm | null {
	const payload = unwrapData(raw, raw);
	if (!isJsonRecord(payload)) {
		return null;
	}

	const nested = isJsonRecord(payload.esewa)
		? payload.esewa
		: isJsonRecord(payload.gateway)
			? payload.gateway
			: payload;

	const actionUrl =
		pickString(payload, ["form_action", "action", "form_url", "url", "esewa_form_url"]) ||
		pickString(nested, ["form_action", "action", "form_url", "url", "esewa_form_url"]);

	const fields = mergeFormFieldSources(
		payload.form_data,
		payload.form_payload,
		payload.payload,
		payload.fields,
		payload.request,
		nested.form_data,
		nested.form_payload,
		nested.payload,
		nested.fields,
		nested.request,
	);

	const topLevelFieldNames = [
		"amount",
		"tax_amount",
		"total_amount",
		"transaction_uuid",
		"product_code",
		"product_service_charge",
		"product_delivery_charge",
		"success_url",
		"failure_url",
		"signature",
		"signed_field_names",
		"signedFieldNames",
	];

	for (const field of topLevelFieldNames) {
		const value = pickString(payload, [field]) || pickString(nested, [field]);
		if (value && !(field in fields)) {
			fields[field] = value;
		}
	}

	if (!actionUrl || Object.keys(fields).length === 0) {
		return null;
	}

	return {
		actionUrl,
		fields,
		transactionUuid: fields.transaction_uuid || pickString(payload, ["transaction_uuid"]),
		paymentId: pickString(payload, ["payment_id", "id", "paymentId"]),
		raw: payload,
	};
}

function normalizeEsewaVerify(raw: unknown): EsewaVerifyResult {
	const fallback = normalizePaymentVerify(raw, "esewa");
	const payload = unwrapData(raw, raw);
	if (!isJsonRecord(payload)) {
		return fallback;
	}

	const nested = isJsonRecord(payload.payment)
		? payload.payment
		: isJsonRecord(payload.data)
			? payload.data
			: payload;

	const payment = normalizeMemberPayment(nested) || normalizeMemberPayment(payload);

	return {
		provider: "esewa",
		status: pickString(payload, ["status", "payment_status", "transaction_status", "result"], "unknown"),
		message: pickString(payload, ["message", "detail", "description"]),
		reference: pickString(payload, ["reference", "transaction_uuid"], payment?.reference ?? ""),
		gatewayStatus: pickString(payload, ["gateway_status", "transaction_status", "provider_status"]),
		payment,
		raw: payload,
	};
}

function normalizePaymentCheckout(raw: unknown, providerHint?: PaymentProvider): PaymentCheckoutResult | null {
	const payload = unwrapData(raw, raw);
	if (!isJsonRecord(payload)) {
		return null;
	}

	const nestedGateway = isJsonRecord(payload.gateway) ? payload.gateway : {};
	const providerRaw = pickString(
		payload,
		["provider", "payment_provider", "gateway_provider", "gateway", "method"],
		pickString(nestedGateway, ["provider", "name", "gateway", "method"], ""),
	);

	const provider = providerHint ?? normalizeProvider(providerRaw);
	const paymentUrl =
		pickString(payload, ["payment_url", "redirect_url", "checkout_url", "url"]) ||
		pickString(nestedGateway, ["payment_url", "redirect_url", "checkout_url", "url"]);

	const paymentId =
		pickString(payload, ["payment_id", "paymentId", "id"]) ||
		pickString(nestedGateway, ["payment_id", "paymentId", "id"]);

	const reference =
		pickString(payload, ["reference", "transaction_uuid", "pidx"]) ||
		pickString(nestedGateway, ["reference", "transaction_uuid", "pidx"]);

	const gateway = mergeJsonRecordSources(
		payload.gateway,
		payload.gateway_data,
		payload.gateway_response,
		nestedGateway,
	);

	return {
		provider,
		status: pickString(payload, ["status", "payment_status", "checkout_status"], "pending"),
		message: pickString(payload, ["message", "detail", "description"]),
		reference,
		paymentId,
		paymentUrl,
		gateway,
		esewa: provider === "esewa" ? normalizeEsewaCheckout(payload) : null,
		raw: payload,
	};
}

function normalizePaymentVerify(raw: unknown, providerHint: PaymentProvider): EsewaVerifyResult {
	const payload = unwrapData(raw, raw);
	if (!isJsonRecord(payload)) {
		return {
			provider: providerHint,
			status: "unknown",
			message: "",
			reference: "",
			gatewayStatus: "",
			payment: null,
			raw: payload,
		};
	}

	const nested = isJsonRecord(payload.payment)
		? payload.payment
		: isJsonRecord(payload.data)
			? payload.data
			: payload;

	const payment = normalizeMemberPayment(nested) || normalizeMemberPayment(payload);
	const provider = normalizeProvider(
		pickString(payload, ["provider", "payment_provider"], payment?.provider ?? providerHint),
	);

	return {
		provider,
		status: pickString(payload, ["status", "payment_status", "result"], payment?.status ?? "unknown"),
		message: pickString(payload, ["message", "detail", "description"]),
		reference: pickString(
			payload,
			["reference", "transaction_uuid", "pidx"],
			payment?.reference === "-" ? "" : (payment?.reference ?? ""),
		),
		gatewayStatus: pickString(
			payload,
			["gateway_status", "transaction_status", "provider_status"],
			payment?.gatewayStatus ?? "",
		),
		payment,
		raw: payload,
	};
}

function buildPaymentVerifyAttempts(payload: {
	paymentId?: string;
	transactionUuid?: string;
	reference?: string;
}): Array<Record<string, string>> {
	const attempts: Array<Record<string, string>> = [];

	if (payload.paymentId || payload.transactionUuid || payload.reference) {
		attempts.push({
			...(payload.paymentId ? { payment_id: payload.paymentId } : {}),
			...(payload.transactionUuid ? { transaction_uuid: payload.transactionUuid } : {}),
			...(payload.reference ? { reference: payload.reference } : {}),
			...(payload.reference ? { pidx: payload.reference } : {}),
		});

		attempts.push({
			...(payload.paymentId ? { paymentId: payload.paymentId } : {}),
			...(payload.transactionUuid ? { transactionUuid: payload.transactionUuid } : {}),
			...(payload.reference ? { reference: payload.reference } : {}),
			...(payload.reference ? { pidx: payload.reference } : {}),
		});

		if (payload.reference && !payload.transactionUuid) {
			attempts.push({ transaction_uuid: payload.reference });
		}

		if (payload.reference) {
			attempts.push({ payment_reference: payload.reference });
		}
	}

	if (attempts.length === 0) {
		attempts.push({});
	}

	return attempts;
}

async function verifyPaymentWithEndpoint(
	token: string,
	endpoint: string,
	payload: { paymentId?: string; transactionUuid?: string; reference?: string },
	provider: PaymentProvider,
): Promise<EsewaVerifyResult> {
	const attempts = buildPaymentVerifyAttempts(payload);

	let lastError: unknown;
	for (const body of attempts) {
		try {
			const response = await apiRequest<unknown>(endpoint, {
				method: "POST",
				token,
				body,
			});

			return normalizePaymentVerify(response, provider);
		} catch (error) {
			lastError = error;
		}
	}

	throw lastError;
}

function normalizeMemberProfile(raw: unknown): MemberProfile {
	if (!isJsonRecord(raw)) {
		return {
			id: "",
			name: "Member",
			email: "",
			phone: "",
			rfidTag: "",
			avatarUrl: "",
			settings: {},
		};
	}

	const settings = isJsonRecord(raw.settings) ? raw.settings : {};

	return {
		id: pickString(raw, ["id", "uuid"]),
		name: pickString(raw, ["name"], "Member"),
		email: pickString(raw, ["email"], ""),
		phone: pickString(raw, ["phone"], ""),
		rfidTag: pickString(raw, ["rfid_tag", "rfidTag", "tag", "rfid"], ""),
		avatarUrl: pickString(raw, ["avatar_url"], ""),
		settings,
	};
}

function normalizeHelpTopic(raw: unknown): HelpTopic | null {
	if (!isJsonRecord(raw)) {
		return null;
	}

	return {
		id: pickString(raw, ["id", "uuid"]),
		title: pickString(raw, ["title"], "Topic"),
		description: pickString(raw, ["description"], ""),
		isActive: pickBoolean(raw, ["is_active"], true),
	};
}

function normalizeHelpTicket(raw: unknown): HelpTicket | null {
	if (!isJsonRecord(raw)) {
		return null;
	}

	const topic = isJsonRecord(raw.help_topic)
		? pickString(raw.help_topic, ["title"], "General")
		: pickString(raw, ["topic", "help_topic_title"], "General");

	return {
		id: pickString(raw, ["id", "uuid"]),
		subject: pickString(raw, ["subject"], "Help Ticket"),
		message: pickString(raw, ["message", "content"], ""),
		status: pickString(raw, ["status"], "open"),
		createdAt: toDisplayDate(pickString(raw, ["created_at"], "")),
		topic,
	};
}

export async function fetchMemberDashboard(token: string): Promise<DashboardData> {
	const [mePayload, membershipPayload, bookingsPayload, paymentsPayload, dashboardPayload] = await Promise.all([
		apiRequest<unknown>("/auth/me", { token }),
		apiRequest<unknown>("/member/membership", { token }),
		apiRequest<unknown>("/member/classes/bookings", { token }),
		apiRequest<unknown>("/member/payments", { token }),
		apiRequest<unknown>("/member/dashboard", { token }).catch(() => null),
	]);

	const bookings = toArray<unknown>(unwrapData(bookingsPayload, []))
		.map(normalizeBooking)
		.filter((item): item is DashboardBooking => Boolean(item));

	const payments = toArray<unknown>(unwrapData(paymentsPayload, []))
		.map(normalizePayment)
		.filter((item): item is PaymentItem => Boolean(item));

	let nextPaymentAmount = "-";
	let nextPaymentDate = "-";
	const dashboard = unwrapData(dashboardPayload, {} as JsonRecord);
	if (isJsonRecord(dashboard)) {
		const nextPayment = isJsonRecord(dashboard.next_payment) ? dashboard.next_payment : null;

		nextPaymentAmount = pickString(dashboard, ["next_payment_amount", "amount_due"], nextPaymentAmount);
		nextPaymentDate = toDisplayDate(pickString(dashboard, ["next_payment_date", "due_date"], ""));

		if (nextPayment) {
			const amount = pickString(nextPayment, ["amount"], "");
			const currency = pickString(nextPayment, ["currency"], "USD");
			if (amount) {
				nextPaymentAmount = `${currency} ${amount}`;
			}
			nextPaymentDate = toDisplayDate(pickString(nextPayment, ["due_date", "date", "created_at"], ""));
		}
	}

	if (nextPaymentAmount === "-" && payments.length > 0) {
		nextPaymentAmount = payments[0].amount;
		nextPaymentDate = payments[0].date;
	}

	return {
		user: normalizeUser(unwrapData(mePayload, mePayload)),
		membership: normalizeMembership(membershipPayload),
		bookings,
		payments,
		nextPaymentAmount,
		nextPaymentDate,
	};
}

export async function fetchClassSessions(token: string): Promise<ClassSession[]> {
	const payload = await apiRequest<unknown>("/member/classes/sessions", { token });
	return toArray<unknown>(unwrapData(payload, []))
		.map(normalizeSession)
		.filter((item): item is ClassSession => Boolean(item));
}

export async function fetchMemberPrograms(token: string): Promise<MemberProgramsData> {
	const payload = await apiRequest<unknown>("/member/programs", { token });
	const programs = toArray<unknown>(unwrapData(payload, []))
		.map(normalizeProgram)
		.filter((item): item is MemberProgram => Boolean(item));

	let membershipPlan = "Not Assigned";
	if (isJsonRecord(payload) && isJsonRecord(payload.meta)) {
		membershipPlan = pickString(payload.meta, ["membership_plan"], membershipPlan);
	}

	return {
		programs,
		membershipPlan,
	};
}

export async function fetchMemberPayments(token: string): Promise<MemberPayment[]> {
	const payload = await apiRequest<unknown>("/member/payments", { token });
	return toArray<unknown>(unwrapData(payload, []))
		.map(normalizeMemberPayment)
		.filter((item): item is MemberPayment => Boolean(item));
}

export async function fetchMemberInvoices(token: string): Promise<MemberPayment[]> {
	const payload = await apiRequest<unknown>("/member/payments/invoices", { token });
	return toArray<unknown>(unwrapData(payload, []))
		.map(normalizeMemberPayment)
		.filter((item): item is MemberPayment => Boolean(item));
}

export async function fetchPaymentDetail(token: string, paymentId: string): Promise<MemberPayment | null> {
	const payload = await apiRequest<unknown>(`/member/payments/${paymentId}`, { token });
	return normalizeMemberPayment(unwrapData(payload, payload));
}

export async function createEsewaCheckout(
	token: string,
	payload: { amount: number; description: string; due_date?: string; currency?: string },
): Promise<EsewaCheckoutForm> {
	const normalizedCheckout = await createPaymentCheckout(token, {
		provider: "esewa",
		currency: payload.currency ?? "NPR",
		amount: payload.amount,
		description: payload.description,
		due_date: payload.due_date,
	});

	const normalized = normalizedCheckout.esewa;
	if (!normalized) {
		throw new Error("Checkout started but eSewa form data was missing in response.");
	}

	return normalized;
}


export async function createPaymentCheckout(
	token: string,
	payload: PaymentCheckoutPayload,
): Promise<PaymentCheckoutResult> {
	const response = await apiRequest<unknown>("/member/payments/checkout", {
		method: "POST",
		token,
		body: {
			provider: payload.provider,
			currency: payload.currency ?? "NPR",
			amount: payload.amount,
			description: payload.description,
			...(payload.due_date ? { due_date: payload.due_date } : {}),
		},
	});

	const normalized = normalizePaymentCheckout(response, payload.provider);
	if (!normalized) {
		throw new Error("Checkout started but gateway payload was missing in response.");
	}

	if (payload.provider === "esewa" && !normalized.esewa) {
		throw new Error("Checkout started but eSewa form data was missing in response.");
	}

	if (payload.provider === "khalti" && !normalized.paymentUrl) {
		throw new Error("Checkout started but Khalti payment URL was missing in response.");
	}

	return normalized;
}

export async function verifyEsewaPayment(
	token: string,
	payload: { paymentId?: string; transactionUuid?: string; reference?: string },
): Promise<EsewaVerifyResult> {
	const result = await verifyPaymentWithEndpoint(
		token,
		"/member/payments/esewa/verify",
		payload,
		"esewa",
	);

	return normalizeEsewaVerify(result.raw);
}

export async function verifyKhaltiPayment(
	token: string,
	payload: { paymentId?: string; transactionUuid?: string; reference?: string },
): Promise<EsewaVerifyResult> {
	return verifyPaymentWithEndpoint(token, "/member/payments/khalti/verify", payload, "khalti");
}

export function getEsewaCallbackUrls(): { successUrl: string; failureUrl: string } {
	const apiBase = getApiBaseUrl().replace(/\/$/, "");
	const appBase = apiBase.endsWith("/api") ? apiBase.slice(0, -4) : apiBase;

	return {
		successUrl: `${appBase}/api/payments/esewa/success`,
		failureUrl: `${appBase}/api/payments/esewa/failure`,
	};
}

export async function fetchMemberProfile(token: string): Promise<MemberProfile> {
	const payload = await apiRequest<unknown>("/member/profile", { token });
	return normalizeMemberProfile(unwrapData(payload, payload));
}

export async function updateMemberProfile(
	token: string,
	payload: { name?: string; phone?: string; rfid_tag?: string },
): Promise<MemberProfile> {
	const response = await apiRequest<unknown>("/member/profile", {
		method: "PATCH",
		token,
		body: payload,
	});

	return normalizeMemberProfile(unwrapData(response, response));
}

export async function updateMemberSettings(token: string, settings: JsonRecord): Promise<JsonRecord> {
	const response = await apiRequest<unknown>("/member/settings", {
		method: "PATCH",
		token,
		body: { settings },
	});

	const data = unwrapData(response, {} as JsonRecord);
	return isJsonRecord(data) ? data : {};
}

export async function fetchHelpTopics(token: string): Promise<HelpTopic[]> {
	const payload = await apiRequest<unknown>("/member/help/topics", { token });
	return toArray<unknown>(unwrapData(payload, []))
		.map(normalizeHelpTopic)
		.filter((item): item is HelpTopic => Boolean(item));
}

export async function fetchHelpTickets(token: string): Promise<HelpTicket[]> {
	const payload = await apiRequest<unknown>("/member/help/tickets", { token });
	return toArray<unknown>(unwrapData(payload, []))
		.map(normalizeHelpTicket)
		.filter((item): item is HelpTicket => Boolean(item));
}

export async function createHelpTicket(
	token: string,
	payload: { help_topic_id: number; subject: string; message: string },
): Promise<HelpTicket | null> {
	const response = await apiRequest<unknown>("/member/help/tickets", {
		method: "POST",
		token,
		body: payload,
	});

	return normalizeHelpTicket(unwrapData(response, response));
}

export async function fetchMyBookings(token: string): Promise<ClassSession[]> {
	const payload = await apiRequest<unknown>("/member/classes/bookings", { token });

	return toArray<unknown>(unwrapData(payload, []))
		.map((raw) => {
			if (!isJsonRecord(raw)) {
				return null;
			}

			const session = normalizeSession(extractSessionInfo(raw));
			if (!session) {
				return null;
			}

			session.bookingId = pickString(raw, ["id", "uuid"]);
			return session;
		})
		.filter((item): item is ClassSession => Boolean(item));
}

export async function bookClassSession(token: string, classSessionId: string): Promise<void> {
	const attempts: Array<Record<string, string>> = [
		{ class_session_id: classSessionId },
		{ session_id: classSessionId },
		{ class_session: classSessionId },
	];

	let lastError: unknown;
	for (const body of attempts) {
		try {
			await apiRequest("/member/classes/bookings", {
				method: "POST",
				token,
				body,
			});
			return;
		} catch (error) {
			lastError = error;
		}
	}

	throw lastError;
}

export async function cancelBooking(token: string, bookingId: string): Promise<void> {
	await apiRequest(`/member/classes/bookings/${bookingId}`, {
		method: "DELETE",
		token,
	});
}
