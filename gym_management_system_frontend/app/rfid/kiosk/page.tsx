"use client"

import { useEffect, useMemo, useRef, useState } from "react"
import { AlertCircle, CheckCircle2, Loader2, RefreshCcw, ShieldAlert } from "lucide-react"
import { RfidClientError, scanRfidAttendance, type RfidScanResult } from "@/lib/rfid-api"

type KioskState = "idle" | "scanning" | "granted" | "denied" | "error"

function toDisplayTime(value: string): string {
	const date = new Date(value)
	if (Number.isNaN(date.getTime())) {
		return value
	}

	return new Intl.DateTimeFormat("en-US", {
		hour: "numeric",
		minute: "2-digit",
		second: "2-digit",
		hour12: true,
		month: "short",
		day: "numeric",
		year: "numeric",
	}).format(date)
}

function CardTone({ state }: { state: KioskState }) {
	if (state === "granted") {
		return <div className="absolute inset-0 bg-green-900/10 border border-green-700/40 rounded-3xl" />
	}
	if (state === "denied") {
		return <div className="absolute inset-0 bg-red-900/10 border border-red-700/40 rounded-3xl" />
	}
	if (state === "error") {
		return <div className="absolute inset-0 bg-yellow-900/10 border border-yellow-700/40 rounded-3xl" />
	}
	return <div className="absolute inset-0 bg-white/5 border border-white/10 rounded-3xl" />
}

export default function RfidKioskPage() {
	const inputRef = useRef<HTMLInputElement>(null)
	const [kioskState, setKioskState] = useState<KioskState>("idle")
	const [scanValue, setScanValue] = useState("")
	const [deviceId, setDeviceId] = useState("")
	const [result, setResult] = useState<RfidScanResult | null>(null)
	const [errorMessage, setErrorMessage] = useState("")
	const [fieldError, setFieldError] = useState("")
	const [lastTag, setLastTag] = useState("")

	useEffect(() => {
		const storedDeviceId = window.localStorage.getItem("gymflow.rfid.device_id") || ""
		setDeviceId(storedDeviceId)
	}, [])

	useEffect(() => {
		window.localStorage.setItem("gymflow.rfid.device_id", deviceId)
	}, [deviceId])

	useEffect(() => {
		const timer = window.setTimeout(() => {
			inputRef.current?.focus()
		}, 80)

		return () => {
			window.clearTimeout(timer)
		}
	}, [])

	useEffect(() => {
		if (kioskState !== "granted" && kioskState !== "denied") {
			return
		}

		const timer = window.setTimeout(() => {
			setKioskState("idle")
			setResult(null)
			setErrorMessage("")
			setFieldError("")
			setScanValue("")
			inputRef.current?.focus()
		}, 2500)

		return () => {
			window.clearTimeout(timer)
		}
	}, [kioskState])

	const statusTitle = useMemo(() => {
		if (kioskState === "scanning") {
			return "Scanning tag..."
		}
		if (kioskState === "granted") {
			return "Access Granted"
		}
		if (kioskState === "denied") {
			return "Access Denied"
		}
		if (kioskState === "error") {
			return "Scan Failed"
		}
		return "Ready for Scan"
	}, [kioskState])

	const statusSubtitle = useMemo(() => {
		if (kioskState === "idle") {
			return "Present member RFID tag to scanner"
		}
		if (kioskState === "scanning") {
			return "Please hold while attendance is checked"
		}
		if (kioskState === "granted") {
			return "Member can enter the gate"
		}
		if (kioskState === "denied") {
			return result?.reason || "Tag was not granted access"
		}
		return errorMessage || "Please retry scan"
	}, [errorMessage, kioskState, result?.reason])

	const performScan = async (tag: string) => {
		const normalizedTag = tag.trim()
		if (!normalizedTag) {
			setFieldError("RFID tag is required.")
			return
		}

		setKioskState("scanning")
		setErrorMessage("")
		setFieldError("")
		setResult(null)
		setLastTag(normalizedTag)

		try {
			const response = await scanRfidAttendance({
				rfid_tag: normalizedTag,
				...(deviceId.trim() ? { device_id: deviceId.trim() } : {}),
				scanned_at: new Date().toISOString(),
			})

			setResult(response)
			setKioskState(response.granted ? "granted" : "denied")
		} catch (error) {
			if (error instanceof RfidClientError) {
				if (error.status === 401) {
					setErrorMessage("Device authorization failed. Check RFID device key configuration.")
				} else if (error.fieldErrors.rfid_tag) {
					setFieldError(error.fieldErrors.rfid_tag)
					setErrorMessage(error.message)
				} else if (error.isNetworkError) {
					setErrorMessage("Network failure while scanning. Please retry.")
				} else {
					setErrorMessage(error.message)
				}
			} else if (error instanceof Error) {
				setErrorMessage(error.message)
			} else {
				setErrorMessage("Unknown error while scanning tag.")
			}

			setKioskState("error")
		} finally {
			setScanValue("")
			window.setTimeout(() => {
				inputRef.current?.focus()
			}, 50)
		}
	}

	return (
		<main className="min-h-screen bg-[#0a0a0a] text-white p-5 md:p-10 flex items-center justify-center">
			<div className="w-full max-w-4xl space-y-6">
				<div className="text-center space-y-2">
					<p className="text-xs tracking-[0.35em] uppercase text-[#ef4444] font-semibold">RFID Gate Mode</p>
					<h1 className="text-5xl font-black tracking-tight">GymFlow Attendance</h1>
					<p className="text-white/45">Fast check-in screen for kiosk and gate devices.</p>
				</div>

				<div className="grid gap-4 md:grid-cols-[1fr_auto]">
					<input
						ref={inputRef}
						value={scanValue}
						onChange={(event) => {
							setScanValue(event.target.value)
							if (fieldError) {
								setFieldError("")
							}
						}}
						onBlur={() => {
							window.setTimeout(() => inputRef.current?.focus(), 30)
						}}
						onKeyDown={(event) => {
							if (event.key === "Enter") {
								event.preventDefault()
								void performScan(scanValue)
							}
						}}
						placeholder="Scan RFID tag"
						className="w-full bg-black/30 border border-white/15 px-5 py-4 rounded-2xl text-2xl tracking-wider focus:outline-none focus:border-[#8B0000]/70"
						autoCapitalize="off"
						autoCorrect="off"
						spellCheck={false}
					/>
					<button
						onClick={() => void performScan(scanValue)}
						disabled={kioskState === "scanning"}
						className="px-6 py-4 rounded-2xl bg-[#8B0000] hover:bg-[#a00000] text-white text-sm font-bold tracking-widest uppercase transition-colors disabled:opacity-60 disabled:cursor-not-allowed inline-flex items-center justify-center gap-2">
						{kioskState === "scanning" && <Loader2 className="h-4 w-4 animate-spin" />}
						Scan
					</button>
				</div>

				<div className="grid md:grid-cols-[1fr_auto] gap-3 items-center">
					<div className="flex flex-col gap-2">
						<label className="text-[10px] tracking-[0.25em] uppercase text-white/35 font-semibold">Device ID</label>
						<input
							value={deviceId}
							onChange={(event) => setDeviceId(event.target.value)}
							placeholder="Optional scanner device id"
							className="bg-black/25 border border-white/10 px-4 py-3 rounded-xl text-sm text-white/80 focus:outline-none focus:border-[#8B0000]/60"
						/>
					</div>
					<button
						onClick={() => inputRef.current?.focus()}
						className="h-fit px-4 py-3 rounded-xl border border-white/20 text-white/70 hover:text-white hover:border-white/40 text-xs tracking-widest uppercase font-bold transition-colors">
						Refocus Scanner
					</button>
				</div>

				{fieldError && (
					<div className="border border-red-700/40 bg-red-900/10 rounded-xl px-4 py-3 text-red-300 text-sm flex items-start gap-2">
						<AlertCircle className="h-4 w-4 mt-0.5" />
						<span>{fieldError}</span>
					</div>
				)}

				<div className="relative rounded-3xl overflow-hidden">
					<CardTone state={kioskState} />
					<div className="relative p-6 md:p-9 space-y-4">
						<div className="flex items-center gap-3">
							{kioskState === "scanning" && <Loader2 className="h-6 w-6 animate-spin text-yellow-300" />}
							{kioskState === "granted" && <CheckCircle2 className="h-6 w-6 text-green-400" />}
							{kioskState === "denied" && <ShieldAlert className="h-6 w-6 text-red-400" />}
							{kioskState === "error" && <AlertCircle className="h-6 w-6 text-yellow-300" />}
							<h2 className="text-3xl font-black tracking-tight">{statusTitle}</h2>
						</div>

						<p className="text-white/60 text-base">{statusSubtitle}</p>

						{result && (
							<div className="grid gap-3 md:grid-cols-3">
								<div className="border border-white/10 bg-black/20 rounded-xl px-4 py-3">
									<p className="text-xs uppercase tracking-widest text-white/40">Member</p>
									<p className="text-white font-semibold mt-1">{result.memberName || "Unknown"}</p>
								</div>
								<div className="border border-white/10 bg-black/20 rounded-xl px-4 py-3">
									<p className="text-xs uppercase tracking-widest text-white/40">Plan</p>
									<p className="text-white font-semibold mt-1">{result.memberPlan || "-"}</p>
								</div>
								<div className="border border-white/10 bg-black/20 rounded-xl px-4 py-3">
									<p className="text-xs uppercase tracking-widest text-white/40">Time</p>
									<p className="text-white font-semibold mt-1">{toDisplayTime(result.timestamp)}</p>
								</div>
							</div>
						)}

						{kioskState === "error" && (
							<div className="flex flex-wrap items-center gap-3 pt-1">
								{errorMessage && <p className="text-sm text-yellow-200">{errorMessage}</p>}
								<button
									onClick={() => void performScan(lastTag || scanValue)}
									disabled={!lastTag && !scanValue}
									className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#8B0000] hover:bg-[#a00000] text-xs font-bold tracking-widest uppercase transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
									<RefreshCcw className="h-3.5 w-3.5" />
									Retry Scan
								</button>
							</div>
						)}
					</div>
				</div>
			</div>
		</main>
	)
}
