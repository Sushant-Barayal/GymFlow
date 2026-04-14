import { NextResponse } from "next/server"

type ScanBody = {
	rfid_tag?: string
	device_id?: string
	scanned_at?: string
}

function getBackendApiBase(): string {
	const base =
		process.env.API_BASE_URL ||
		process.env.NEXT_PUBLIC_API_BASE_URL ||
		"http://127.0.0.1:8000/api"

	return base.replace(/\/$/, "")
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

export async function POST(request: Request) {
	const deviceKey = process.env.RFID_DEVICE_KEY || process.env.RFID_ATTENDANCE_DEVICE_KEY || ""
	if (!deviceKey.trim()) {
		return NextResponse.json(
			{ message: "RFID device key is missing for kiosk deployment." },
			{ status: 401 },
		)
	}

	let body: ScanBody = {}
	try {
		body = (await request.json()) as ScanBody
	} catch {
		return NextResponse.json(
			{ message: "Invalid scan payload." },
			{ status: 422 },
		)
	}

	if (!body.rfid_tag || !body.rfid_tag.trim()) {
		return NextResponse.json(
			{
				message: "RFID tag is required.",
				errors: {
					rfid_tag: ["RFID tag is required."],
				},
			},
			{ status: 422 },
		)
	}

	const payload = {
		rfid_tag: body.rfid_tag.trim(),
		...(body.device_id?.trim() ? { device_id: body.device_id.trim() } : {}),
		...(body.scanned_at?.trim() ? { scanned_at: body.scanned_at.trim() } : {}),
	}

	try {
		const response = await fetch(`${getBackendApiBase()}/rfid/attendance/scan`, {
			method: "POST",
			headers: {
				"Content-Type": "application/json",
				"X-Device-Key": deviceKey.trim(),
			},
			body: JSON.stringify(payload),
			cache: "no-store",
		})

		const responseText = await response.text()
		const responsePayload = parseJson(responseText)

		if (!response.ok) {
			if (typeof responsePayload === "string") {
				return NextResponse.json({ message: responsePayload }, { status: response.status })
			}

			return NextResponse.json(responsePayload, { status: response.status })
		}

		if (typeof responsePayload === "string") {
			return NextResponse.json({ message: responsePayload }, { status: 200 })
		}

		return NextResponse.json(responsePayload, { status: 200 })
	} catch {
		return NextResponse.json(
			{ message: "RFID scan service is temporarily unavailable." },
			{ status: 503 },
		)
	}
}
