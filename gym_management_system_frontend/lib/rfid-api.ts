import { ApiError, apiRequest, isJsonRecord, toArray, unwrapData } from "@/lib/api"

type JsonRecord = Record<string, unknown>

type RfidStatusFilter = "all" | "granted" | "denied"

export type RfidScanRequest = {
	rfid_tag: string
	device_id?: string
	scanned_at?: string
}

export type RfidScanResult = {
	granted: boolean
	reason: string
	memberName: string
	memberPlan: string
	timestamp: string
	raw: unknown
}

export type RfidAttendanceLog = {
	id: string
	memberName: string
	email: string
	rfidTag: string
	deviceId: string
	granted: boolean
	status: string
	reason: string
	timestamp: string
	raw: unknown
}

export type RfidAttendanceStats = {
	totalScans: number
	granted: number
	denied: number
	uniqueMembers: number
	raw: unknown
}

export class RfidClientError extends Error {
	status: number
	payload: unknown
	fieldErrors: Record<string, string>
	isNetworkError: boolean

	constructor(args: {
		message: string
		status?: number
		payload?: unknown
		fieldErrors?: Record<string, string>
		isNetworkError?: boolean
	}) {
		super(args.message)
		this.name = "RfidClientError"
		this.status = args.status ?? 0
		this.payload = args.payload
		this.fieldErrors = args.fieldErrors ?? {}
		this.isNetworkError = args.isNetworkError ?? false
	}
}

function pickString(record: JsonRecord, keys: string[], fallback = ""): string {
	for (const key of keys) {
		const value = record[key]
		if (typeof value === "string" && value.trim()) {
			return value
		}

		if (typeof value === "number") {
			return String(value)
		}
	}

	return fallback
}

function pickNumber(record: JsonRecord, keys: string[], fallback = 0): number {
	for (const key of keys) {
		const value = record[key]
		if (typeof value === "number" && Number.isFinite(value)) {
			return value
		}

		if (typeof value === "string" && value.trim()) {
			const parsed = Number(value)
			if (Number.isFinite(parsed)) {
				return parsed
			}
		}
	}

	return fallback
}

function pickBoolean(record: JsonRecord, keys: string[], fallback = false): boolean {
	for (const key of keys) {
		const value = record[key]
		if (typeof value === "boolean") {
			return value
		}

		if (typeof value === "number") {
			return value === 1
		}

		if (typeof value === "string") {
			const normalized = value.trim().toLowerCase()
			if (normalized === "true" || normalized === "1" || normalized === "granted") {
				return true
			}
			if (normalized === "false" || normalized === "0" || normalized === "denied") {
				return false
			}
		}
	}

	return fallback
}

function parseJson(raw: string): unknown {
	if (!raw.trim()) {
		return null
	}

	try {
		return JSON.parse(raw) as unknown
	} catch {
		return raw
	}
}

function messageFromPayload(payload: unknown, fallback: string): string {
	if (typeof payload === "string" && payload.trim()) {
		return payload
	}

	if (!isJsonRecord(payload)) {
		return fallback
	}

	const message = pickString(payload, ["message", "detail", "error", "reason"])
	if (message) {
		return message
	}

	const errors = extractValidationFieldErrors(payload)
	const first = Object.values(errors)[0]
	if (first) {
		return first
	}

	return fallback
}

function normalizeRfidScanResult(raw: unknown): RfidScanResult {
	const payload = unwrapData(raw, raw)
	if (!isJsonRecord(payload)) {
		return {
			granted: false,
			reason: "Unexpected response from scanner endpoint.",
			memberName: "",
			memberPlan: "",
			timestamp: new Date().toISOString(),
			raw: payload,
		}
	}

	const member = isJsonRecord(payload.member)
		? payload.member
		: isJsonRecord(payload.user)
			? payload.user
			: {}

	return {
		granted: pickBoolean(payload, ["granted", "is_granted", "access_granted"], false),
		reason: pickString(payload, ["reason", "message", "detail"]),
		memberName: pickString(member, ["name", "full_name"], pickString(payload, ["member_name"])),
		memberPlan: pickString(member, ["plan", "membership_plan"], pickString(payload, ["member_plan", "plan"])),
		timestamp: pickString(payload, ["timestamp", "scanned_at", "created_at"], new Date().toISOString()),
		raw: payload,
	}
}

function normalizeAttendanceLog(raw: unknown): RfidAttendanceLog | null {
	if (!isJsonRecord(raw)) {
		return null
	}

	const member = isJsonRecord(raw.member)
		? raw.member
		: isJsonRecord(raw.user)
			? raw.user
			: {}

	const granted = pickBoolean(raw, ["granted", "is_granted", "access_granted"], false)
	const statusRaw = pickString(raw, ["status"], granted ? "granted" : "denied")
	const status = statusRaw.toLowerCase() === "granted" || statusRaw.toLowerCase() === "denied"
		? statusRaw.toLowerCase()
		: granted
			? "granted"
			: "denied"

	return {
		id: pickString(raw, ["id", "uuid", "reference"], `${pickString(raw, ["rfid_tag", "tag"])}-${pickString(raw, ["created_at", "scanned_at"], "scan")}`),
		memberName: pickString(member, ["name", "full_name"], pickString(raw, ["member_name"], "Unknown")),
		email: pickString(member, ["email"], pickString(raw, ["email"])),
		rfidTag: pickString(raw, ["rfid_tag", "tag", "rfidTag"], "-"),
		deviceId: pickString(raw, ["device_id", "device", "scanner_id"], "-"),
		granted,
		status,
		reason: pickString(raw, ["reason", "message", "detail"]),
		timestamp: pickString(raw, ["scanned_at", "timestamp", "created_at"], "-"),
		raw,
	}
}

function normalizeAttendanceStats(raw: unknown): RfidAttendanceStats {
	const payload = unwrapData(raw, raw)
	if (!isJsonRecord(payload)) {
		return {
			totalScans: 0,
			granted: 0,
			denied: 0,
			uniqueMembers: 0,
			raw: payload,
		}
	}

	return {
		totalScans: pickNumber(payload, ["total_scans", "total", "scans"], 0),
		granted: pickNumber(payload, ["granted", "granted_scans"], 0),
		denied: pickNumber(payload, ["denied", "denied_scans"], 0),
		uniqueMembers: pickNumber(payload, ["unique_members", "uniqueMembers"], 0),
		raw: payload,
	}
}

export function extractValidationFieldErrors(payload: unknown): Record<string, string> {
	if (!isJsonRecord(payload)) {
		return {}
	}

	const errors = payload.errors
	if (!isJsonRecord(errors)) {
		return {}
	}

	const fieldErrors: Record<string, string> = {}
	for (const [field, rawMessages] of Object.entries(errors)) {
		if (Array.isArray(rawMessages) && typeof rawMessages[0] === "string") {
			fieldErrors[field] = rawMessages[0]
			continue
		}

		if (typeof rawMessages === "string" && rawMessages.trim()) {
			fieldErrors[field] = rawMessages
		}
	}

	return fieldErrors
}

export function extractApiFieldErrors(error: unknown): Record<string, string> {
	if (error instanceof ApiError) {
		return extractValidationFieldErrors(error.payload)
	}

	if (error instanceof RfidClientError) {
		return error.fieldErrors
	}

	return {}
}

export async function scanRfidAttendance(payload: RfidScanRequest): Promise<RfidScanResult> {
	try {
		const response = await fetch("/api/rfid/attendance/scan", {
			method: "POST",
			headers: {
				"Content-Type": "application/json",
			},
			body: JSON.stringify(payload),
			cache: "no-store",
		})

		const bodyText = await response.text()
		const responsePayload = parseJson(bodyText)

		if (!response.ok) {
			const fieldErrors = extractValidationFieldErrors(responsePayload)
			throw new RfidClientError({
				message: messageFromPayload(responsePayload, `RFID scan failed (${response.status}).`),
				status: response.status,
				payload: responsePayload,
				fieldErrors,
			})
		}

		return normalizeRfidScanResult(responsePayload)
	} catch (error) {
		if (error instanceof RfidClientError) {
			throw error
		}

		throw new RfidClientError({
			message: "Network error while sending scan request.",
			isNetworkError: true,
		})
	}
}

export async function fetchAdminRfidAttendanceLogs(
	token: string,
	params: {
		search?: string
		status?: RfidStatusFilter
		date?: string
		limit?: number
	},
): Promise<{ items: RfidAttendanceLog[]; total: number }> {
	const query = new URLSearchParams()
	if (params.search?.trim()) {
		query.set("search", params.search.trim())
	}
	if (params.status && params.status !== "all") {
		query.set("status", params.status)
	}
	if (params.date) {
		query.set("date", params.date)
	}
	if (params.limit && params.limit > 0) {
		query.set("limit", String(params.limit))
	}

	const path = `/admin/rfid/attendance/logs${query.toString() ? `?${query.toString()}` : ""}`
	const payload = await apiRequest<unknown>(path, { token })
	const data = unwrapData(payload, payload)

	const listSource =
		isJsonRecord(data) && Array.isArray(data.items)
			? data.items
			: data

	const items = toArray<unknown>(listSource)
		.map(normalizeAttendanceLog)
		.filter((item): item is RfidAttendanceLog => Boolean(item))

	let total = items.length
	if (isJsonRecord(payload) && isJsonRecord(payload.meta)) {
		total = pickNumber(payload.meta, ["total", "count"], total)
	}
	if (isJsonRecord(data) && !Array.isArray(data)) {
		total = pickNumber(data, ["total", "count"], total)
	}

	return {
		items,
		total,
	}
}

export async function fetchAdminRfidAttendanceStats(
	token: string,
	params: { from?: string; to?: string },
): Promise<RfidAttendanceStats> {
	const query = new URLSearchParams()
	if (params.from) {
		query.set("from", params.from)
	}
	if (params.to) {
		query.set("to", params.to)
	}

	const path = `/admin/rfid/attendance/stats${query.toString() ? `?${query.toString()}` : ""}`
	const payload = await apiRequest<unknown>(path, { token })
	return normalizeAttendanceStats(payload)
}

export async function validateRfidTagUniqueness(args: {
	rfidTag: string
	token?: string
	ignoreMemberId?: string
}): Promise<{ unique: boolean; message: string; fieldErrors: Record<string, string> }> {
	const normalizedTag = args.rfidTag.trim()
	if (!normalizedTag) {
		return {
			unique: true,
			message: "",
			fieldErrors: {},
		}
	}

	const body = {
		rfid_tag: normalizedTag,
		...(args.ignoreMemberId ? { ignore_member_id: args.ignoreMemberId } : {}),
	}

	const attempts = [
		"/rfid/tags/validate",
		"/member/rfid/tags/validate",
		"/admin/rfid/tags/validate",
	]

	for (const endpoint of attempts) {
		try {
			const payload = await apiRequest<unknown>(endpoint, {
				method: "POST",
				token: args.token,
				body,
			})
			const data = unwrapData(payload, payload)
			if (!isJsonRecord(data)) {
				return {
					unique: true,
					message: "",
					fieldErrors: {},
				}
			}

			const unique = pickBoolean(data, ["unique", "is_unique", "available"], true)
			const message = pickString(data, ["message", "detail", "reason"])
			return {
				unique,
				message,
				fieldErrors: unique
					? {}
					: { rfid_tag: message || "RFID tag is already assigned to another member." },
			}
		} catch (error) {
			if (error instanceof ApiError) {
				if (error.status === 404 || error.status === 405) {
					continue
				}

				const fieldErrors = extractValidationFieldErrors(error.payload)
				if (fieldErrors.rfid_tag) {
					return {
						unique: false,
						message: fieldErrors.rfid_tag,
						fieldErrors,
					}
				}

				throw error
			}

			throw error
		}
	}

	return {
		unique: true,
		message: "",
		fieldErrors: {},
	}
}
