"use client"

import { useCallback, useEffect, useMemo, useState } from "react"
import { useRouter } from "next/navigation"
import { AlertCircle, Loader2, RefreshCcw } from "lucide-react"
import { ApiError } from "@/lib/api"
import { clearAuthToken, getAuthToken } from "@/lib/auth"
import {
	fetchAdminRfidAttendanceLogs,
	fetchAdminRfidAttendanceStats,
	type RfidAttendanceLog,
	type RfidAttendanceStats,
} from "@/lib/rfid-api"

type StatusFilter = "all" | "granted" | "denied"

function statusBadgeClass(granted: boolean): string {
	return granted
		? "border-green-700/50 text-green-400"
		: "border-red-700/50 text-red-400"
}

export default function AdminRfidAttendancePage() {
	const router = useRouter()

	const [logs, setLogs] = useState<RfidAttendanceLog[]>([])
	const [stats, setStats] = useState<RfidAttendanceStats>({
		totalScans: 0,
		granted: 0,
		denied: 0,
		uniqueMembers: 0,
		raw: null,
	})

	const [search, setSearch] = useState("")
	const [status, setStatus] = useState<StatusFilter>("all")
	const [date, setDate] = useState("")
	const [limit, setLimit] = useState(50)
	const [from, setFrom] = useState("")
	const [to, setTo] = useState("")
	const [isLoading, setIsLoading] = useState(true)
	const [isRefreshing, setIsRefreshing] = useState(false)
	const [error, setError] = useState("")
	const [total, setTotal] = useState(0)

	// ✅ NEW: last scan tracker
	const [lastSeenId, setLastSeenId] = useState<string | null>(null)

	// ==============================
	// 🔥 POPUP FUNCTION
	// ==============================
	function showPopup(log: RfidAttendanceLog) {
		const name = log.memberName || "Unknown User"

		const popup = document.createElement("div")

		popup.innerHTML = `
			<div style="
				position: fixed;
				top: 20px;
				right: 20px;
				background: ${log.granted ? "#16a34a" : "#dc2626"};
				color: white;
				padding: 14px 18px;
				border-radius: 12px;
				font-weight: bold;
				z-index: 99999;
				box-shadow: 0 10px 25px rgba(0,0,0,0.3);
				font-family: sans-serif;
			">
				${log.granted ? "✅" : "⛔"} ${name} ${log.granted ? "entered" : "denied access"}
			</div>
		`

		document.body.appendChild(popup)

		setTimeout(() => {
			popup.remove()
		}, 4000)
	}

	// ==============================
	// 🔄 LOAD DASHBOARD DATA
	// ==============================
	const loadDashboard = useCallback(async (showFullLoader: boolean) => {
		const token = getAuthToken()
		if (!token) {
			router.replace("/login")
			return
		}

		setError("")

		if (showFullLoader) setIsLoading(true)
		else setIsRefreshing(true)

		try {
			const [logsData, statsData] = await Promise.all([
				fetchAdminRfidAttendanceLogs(token, {
					search,
					status,
					date,
					limit,
				}),
				fetchAdminRfidAttendanceStats(token, {
					from: from || undefined,
					to: to || undefined,
				}),
			])

			setLogs(logsData.items)
			setTotal(logsData.total)
			setStats(statsData)

			// ==============================
			// 🚨 NEW SCAN DETECTION
			// ==============================
			const latest = logsData.items?.[0]

if (latest) {
	if (lastSeenId !== latest.timestamp) {
		setLastSeenId(latest.timestamp)
		showPopup(latest)
	}
}
		} catch (requestError) {
			if (requestError instanceof ApiError && requestError.status === 401) {
				clearAuthToken()
				router.replace("/login")
				return
			}

			setError(
				requestError instanceof Error
					? requestError.message
					: "Unable to load RFID attendance dashboard."
			)
		} finally {
			setIsLoading(false)
			setIsRefreshing(false)
		}
	}, [date, from, limit, router, search, status, to, lastSeenId])

	// initial load
	useEffect(() => {
		void loadDashboard(true)
	}, [loadDashboard])

	// auto refresh every 10 sec
	useEffect(() => {
		const timer = window.setInterval(() => {
			void loadDashboard(false)
		}, 10000)

		return () => window.clearInterval(timer)
	}, [loadDashboard])

	const grantedRate = useMemo(() => {
		if (stats.totalScans <= 0) return "0%"
		return `${Math.round((stats.granted / stats.totalScans) * 100)}%`
	}, [stats])

	// ==============================
	// UI
	// ==============================
	return (
		<main className="bg-[#0a0a0a] min-h-screen text-white p-6 md:p-8 space-y-7">

			{/* HEADER */}
			<div className="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
				<div>
					<p className="text-xs tracking-[0.3em] uppercase text-[#ef4444] font-semibold">
						Admin Panel
					</p>
					<h1 className="text-4xl font-black">RFID Attendance</h1>
					<p className="text-white/45 mt-2">
						Live RFID scan activity dashboard
					</p>
				</div>

				<button
					onClick={() => void loadDashboard(false)}
					disabled={isRefreshing}
					className="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#8B0000]"
				>
					<RefreshCcw className={`h-4 w-4 ${isRefreshing ? "animate-spin" : ""}`} />
					Refresh
				</button>
			</div>

			{/* STATS */}
			<div className="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
				<div className="bg-white/5 p-5 rounded-xl">Total: {stats.totalScans}</div>
				<div className="bg-white/5 p-5 rounded-xl text-green-400">
					Granted: {stats.granted}
				</div>
				<div className="bg-white/5 p-5 rounded-xl text-red-400">
					Denied: {stats.denied}
				</div>
				<div className="bg-white/5 p-5 rounded-xl">
					Unique: {stats.uniqueMembers}
				</div>
			</div>

			{/* ERROR */}
			{error && (
				<div className="text-red-400 flex gap-2">
					<AlertCircle />
					{error}
				</div>
			)}

			{/* LOADING */}
			{isLoading ? (
				<div className="flex items-center gap-2 text-white/60">
					<Loader2 className="animate-spin" />
					Loading...
				</div>
			) : (
				<div className="bg-white/5 rounded-xl overflow-hidden">
					<table className="w-full">
						<thead>
							<tr className="text-left text-xs text-white/40">
								<th className="p-3">Time</th>
								<th>Member</th>
								<th>Tag</th>
								<th>Status</th>
							</tr>
						</thead>
						<tbody>
							{logs.map((log) => (
								<tr key={log.id} className="border-t border-white/10">
									<td className="p-3 text-sm">{log.timestamp}</td>
									<td>{log.memberName}</td>
									<td>{log.rfidTag}</td>
									<td>
										<span className={statusBadgeClass(log.granted)}>
											{log.status}
										</span>
									</td>
								</tr>
							))}
						</tbody>
					</table>
				</div>
			)}
		</main>
	)
}