"use client"

import { useCallback, useEffect, useMemo, useState } from "react"
import { Calendar, Clock, User, CheckCircle, Plus, X } from "lucide-react"
import { useRouter } from "next/navigation"
import { ApiError } from "@/lib/api"
import { bookClassSession, cancelBooking, fetchClassSessions, fetchMyBookings, type ClassSession } from "@/lib/member-api"
import { clearAuthToken, getAuthToken } from "@/lib/auth"

export default function ClassesPage() {
    const [tab, setTab] = useState<"available" | "booked">("booked")
    const [availableClasses, setAvailableClasses] = useState<ClassSession[]>([])
    const [bookedClasses, setBookedClasses] = useState<ClassSession[]>([])
    const [activeId, setActiveId] = useState("")
    const [isLoading, setIsLoading] = useState(true)
    const [error, setError] = useState("")
    const router = useRouter()

    const loadClasses = useCallback(async () => {
        const token = getAuthToken()
        if (!token) {
            router.replace("/login")
            return
        }

        setError("")
        setIsLoading(true)

        try {
            const [sessions, bookings] = await Promise.all([
                fetchClassSessions(token),
                fetchMyBookings(token),
            ])

            setAvailableClasses(sessions)
            setBookedClasses(bookings)
        } catch (err) {
            if (err instanceof ApiError && err.status === 401) {
                clearAuthToken()
                router.replace("/login")
                return
            }

            if (err instanceof Error) {
                setError(err.message)
            } else {
                setError("Unable to load class sessions.")
            }
        } finally {
            setIsLoading(false)
        }
    }, [router])

    useEffect(() => {
        void loadClasses()
    }, [loadClasses])

    const bookedSessionIds = useMemo(() => {
        return new Set(bookedClasses.map((booking) => booking.id))
    }, [bookedClasses])

    const handleBook = async (id: string) => {
        const token = getAuthToken()
        if (!token) {
            router.replace("/login")
            return
        }

        setError("")
        setActiveId(id)

        try {
            await bookClassSession(token, id)
            await loadClasses()
            setTab("booked")
        } catch (err) {
            if (err instanceof ApiError && err.status === 401) {
                clearAuthToken()
                router.replace("/login")
                return
            }

            if (err instanceof Error) {
                setError(err.message)
            } else {
                setError("Booking failed. Please try again.")
            }
        } finally {
            setActiveId("")
        }
    }

    const handleCancel = async (bookingId: string) => {
        const token = getAuthToken()
        if (!token) {
            router.replace("/login")
            return
        }

        setError("")
        setActiveId(bookingId)

        try {
            await cancelBooking(token, bookingId)
            await loadClasses()
        } catch (err) {
            if (err instanceof ApiError && err.status === 401) {
                clearAuthToken()
                router.replace("/login")
                return
            }

            if (err instanceof Error) {
                setError(err.message)
            } else {
                setError("Could not cancel booking.")
            }
        } finally {
            setActiveId("")
        }
    }

    return (
        <div className="space-y-8 py-2">

            <div className="flex border border-white/10 rounded-xl overflow-hidden w-fit">
                <button
                    onClick={() => setTab("booked")}
                    className={`px-6 py-2.5 text-sm font-bold tracking-widest uppercase transition-colors duration-200 ${tab === "booked" ? "bg-[#8B0000] text-white" : "text-white/30 hover:text-white/60"
                        }`}>
                    My Classes
                </button>
                <button
                    onClick={() => setTab("available")}
                    className={`px-6 py-2.5 text-sm font-bold tracking-widest uppercase transition-colors duration-200 ${tab === "available" ? "bg-[#8B0000] text-white" : "text-white/30 hover:text-white/60"
                        }`}>
                    All Classes
                </button>
            </div>

            {error && (
                <div className="border border-red-700/40 bg-red-900/10 rounded-xl px-4 py-3 text-red-300 text-sm">
                    {error}
                </div>
            )}

            {isLoading ? (
                <div className="bg-white/5 border border-white/10 rounded-2xl p-6 text-white/40 text-sm">
                    Loading classes...
                </div>
            ) : tab === "available" ? (
                <div className="bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
                    <div className="divide-y divide-white/5">
                        {availableClasses.map((cls) => {
                            const isBooked = bookedSessionIds.has(cls.id)
                            const isFull = cls.slots === 0
                            return (
                                <div key={cls.id} className="flex flex-col md:flex-row md:items-center justify-between gap-4 p-6 hover:bg-white/[0.03] transition-colors">
                                    <div className="flex-1">
                                        <div className="flex items-center gap-3 mb-2">
                                            <h3 className="text-lg font-bold text-white">{cls.name}</h3>
                                            {isFull && (
                                                <span className="text-[10px] px-2 py-0.5 rounded-full border border-red-800/50 text-red-400 font-bold uppercase tracking-widest">
                                                    Full
                                                </span>
                                            )}
                                        </div>
                                        <div className="flex flex-wrap gap-4 text-sm text-white/40">
                                            <span className="flex items-center gap-1.5">
                                                <User className="h-3.5 w-3.5 text-[#ef4444]" />
                                                {cls.trainer}
                                            </span>
                                            <span className="flex items-center gap-1.5">
                                                <Clock className="h-3.5 w-3.5 text-[#ef4444]" />
                                                {cls.time} · {cls.duration}
                                            </span>
                                            <span className="flex items-center gap-1.5">
                                                <Calendar className="h-3.5 w-3.5 text-[#ef4444]" />
                                                {cls.day}
                                            </span>
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-4 shrink-0">
                                        <p className="text-sm text-white/30">
                                            <span className={cls.slots <= 2 ? "text-red-400 font-semibold" : "text-white/50"}>
                                                {cls.slots}
                                            </span>
                                            <span> / {cls.total} slots</span>
                                        </p>
                                        <button
                                            onClick={() => handleBook(cls.id)}
                                            disabled={isBooked || isFull || activeId === cls.id}
                                            className={`flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-bold uppercase tracking-widest transition-all duration-200 ${isBooked
                                                ? "bg-green-900/20 border border-green-700/40 text-green-400 cursor-default"
                                                : isFull
                                                    ? "bg-white/5 border border-white/10 text-white/20 cursor-not-allowed"
                                                    : "bg-[#8B0000] hover:bg-[#a00000] text-white"
                                                }`}
                                        >
                                            {isBooked ? (
                                                <><CheckCircle className="h-4 w-4" /> Booked</>
                                            ) : activeId === cls.id ? (
                                                <>Booking...</>
                                            ) : (
                                                <><Plus className="h-4 w-4" /> Book</>
                                            )}
                                        </button>
                                    </div>
                                </div>
                            )
                        })}
                        {availableClasses.length === 0 && (
                            <div className="p-8 text-center text-white/30 text-sm">No class sessions available right now.</div>
                        )}
                    </div>
                </div>
            ) : (
                <div className="bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
                    {bookedClasses.length === 0 ? (
                        <div className="p-12 text-center text-white/30">
                            <Calendar className="h-10 w-10 mx-auto mb-3 opacity-30" />
                            <p className="text-base">No classes booked yet.</p>
                        </div>
                    ) : (
                        <div className="divide-y divide-white/5">
                            {bookedClasses.map((cls) => (
                                <div key={cls.bookingId || cls.id} className="flex flex-col md:flex-row md:items-center justify-between gap-4 p-6 hover:bg-white/[0.03] transition-colors">
                                    <div className="flex-1">
                                        <h3 className="text-lg font-bold text-white mb-2">{cls.name}</h3>
                                        <div className="flex flex-wrap gap-4 text-sm text-white/40">
                                            <span className="flex items-center gap-1.5">
                                                <User className="h-3.5 w-3.5 text-[#ef4444]" />
                                                {cls.trainer}
                                            </span>
                                            <span className="flex items-center gap-1.5">
                                                <Clock className="h-3.5 w-3.5 text-[#ef4444]" />
                                                {cls.time} · {cls.duration}
                                            </span>
                                            <span className="flex items-center gap-1.5">
                                                <Calendar className="h-3.5 w-3.5 text-[#ef4444]" />
                                                {cls.day}
                                            </span>
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <span className="text-xs px-3 py-1.5 rounded-full border border-green-700/50 text-green-400 font-bold uppercase tracking-widest shrink-0">
                                            Booked
                                        </span>
                                        {cls.bookingId && (
                                            <button
                                                onClick={() => handleCancel(cls.bookingId as string)}
                                                disabled={activeId === cls.bookingId}
                                                className="inline-flex items-center gap-1.5 text-xs px-3 py-1.5 rounded-full border border-red-700/50 text-red-300 hover:text-red-200 hover:border-red-500/60 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                                                <X className="h-3.5 w-3.5" />
                                                {activeId === cls.bookingId ? "Cancelling..." : "Cancel"}
                                            </button>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            )}

        </div>
    )
}
