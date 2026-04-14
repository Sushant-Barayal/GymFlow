import { NextResponse } from "next/server"

type RouteContext = {
	params: Promise<{
		path: string[]
	}>
}

function getBackendBaseUrl(): string {
	return (
		process.env.API_BASE_URL ||
		process.env.NEXT_PUBLIC_API_BASE_URL ||
		"http://127.0.0.1:8000/api"
	).replace(/\/$/, "")
}

function buildTargetUrl(pathSegments: string[], search: string): string {
	const targetPath = `/${pathSegments.map(encodeURIComponent).join("/")}`
	return `${getBackendBaseUrl()}${targetPath}${search}`
}

function sanitizeHeaders(headers: Headers): Headers {
	const forwarded = new Headers(headers)
	forwarded.delete("host")
	forwarded.delete("connection")
	forwarded.delete("content-length")
	return forwarded
}

async function proxyRequest(request: Request, context: RouteContext) {
	const { path } = await context.params
	const url = new URL(request.url)
	const targetUrl = buildTargetUrl(path, url.search)
	const headers = sanitizeHeaders(request.headers)

	let body: BodyInit | undefined
	if (request.method !== "GET" && request.method !== "HEAD") {
		const buffer = await request.arrayBuffer()
		if (buffer.byteLength > 0) {
			body = buffer
		}
	}

	try {
		const response = await fetch(targetUrl, {
			method: request.method,
			headers,
			body,
			cache: "no-store",
		})

		return new NextResponse(response.body, {
			status: response.status,
			headers: response.headers,
		})
	} catch {
		return NextResponse.json(
			{ message: "Backend API is temporarily unavailable." },
			{ status: 503 },
		)
	}
}

export async function GET(request: Request, context: RouteContext) {
	return proxyRequest(request, context)
}

export async function POST(request: Request, context: RouteContext) {
	return proxyRequest(request, context)
}

export async function PUT(request: Request, context: RouteContext) {
	return proxyRequest(request, context)
}

export async function PATCH(request: Request, context: RouteContext) {
	return proxyRequest(request, context)
}

export async function DELETE(request: Request, context: RouteContext) {
	return proxyRequest(request, context)
}
