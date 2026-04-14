"use client"

import { useCallback, useEffect, useState } from "react"
import { useRouter } from "next/navigation"
import { AlertCircle, Calendar, Clock3, Dumbbell, User } from "lucide-react"
import { ApiError } from "@/lib/api"
import { clearAuthToken, getAuthToken } from "@/lib/auth"
import { fetchMemberPrograms, type MemberProgram } from "@/lib/member-api"

export default function MemberProgramsPage() {
    const [programs, setPrograms] = useState<MemberProgram[]>([])
    const [membershipPlan, setMembershipPlan] = useState("Not Assigned")
    const [isLoading, setIsLoading] = useState(true)
    const [error, setError] = useState("")
    const router = useRouter()

    const loadPrograms = useCallback(async () => {
        const token = getAuthToken()
        if (!token) {
            router.replace("/login")
            return
        }

        setError("")
        setIsLoading(true)

        try {
            const response = await fetchMemberPrograms(token)
            setPrograms(response.programs)
            setMembershipPlan(response.membershipPlan)
        } catch (err) {
            if (err instanceof ApiError && err.status === 401) {
                clearAuthToken()
                router.replace("/login")
                return
            }

            if (err instanceof Error) {
                setError(err.message)
            } else {
                setError("Unable to load your programs.")
            }
        } finally {
            setIsLoading(false)
        }
    }, [router])

    useEffect(() => {
        void loadPrograms()
    }, [loadPrograms])

    return (
        <div className="space-y-8 py-2">
            <div className="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-black tracking-tight text-white">My Programs</h1>
                    <p className="text-white/40 text-base mt-1">Programs available for your membership plan.</p>
                </div>
                <span className="inline-flex w-fit items-center gap-2 text-[10px] tracking-[0.2em] uppercase px-3 py-2 border border-[#8B0000]/40 text-[#ef4444] font-semibold">
                    <Dumbbell className="h-3.5 w-3.5" />
                    Plan: {membershipPlan}
                </span>
            </div>

            {error && (
                <div className="border border-red-700/40 bg-red-900/10 rounded-xl px-4 py-3 text-red-300 text-sm flex items-start gap-2">
                    <AlertCircle className="h-4 w-4 mt-0.5" />
                    <span>{error}</span>
                </div>
            )}

            {isLoading ? (
                <div className="bg-white/5 border border-white/10 rounded-2xl p-6 text-white/40 text-sm">
                    Loading programs...
                </div>
            ) : programs.length === 0 ? (
                <div className="bg-white/5 border border-white/10 rounded-2xl p-6 text-white/40 text-sm">
                    No programs available for your plan yet.
                </div>
            ) : (
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {programs.map((program) => (
                        <div key={program.id} className="bg-white/5 border border-white/10 rounded-2xl p-6 hover:border-[#8B0000]/30 transition-colors">
                            <div className="flex items-center justify-between mb-3">
                                <h3 className="text-lg font-bold text-white tracking-tight">{program.name}</h3>
                                <span className={`text-[10px] px-2 py-1 rounded-full uppercase tracking-widest font-semibold ${program.isActive ? "border border-green-700/50 text-green-400" : "border border-white/20 text-white/40"}`}>
                                    {program.isActive ? "Active" : "Inactive"}
                                </span>
                            </div>

                            <p className="text-sm text-white/40 leading-relaxed min-h-[48px]">{program.description || "No description provided."}</p>

                            <div className="mt-5 space-y-2 text-sm text-white/50">
                                <p className="flex items-center gap-2">
                                    <User className="h-4 w-4 text-[#ef4444]" />
                                    {program.trainer}
                                </p>
                                <p className="flex items-center gap-2">
                                    <Calendar className="h-4 w-4 text-[#ef4444]" />
                                    {program.schedule}
                                </p>
                                <p className="flex items-center gap-2">
                                    <Clock3 className="h-4 w-4 text-[#ef4444]" />
                                    {program.duration} · Capacity {program.capacity || "-"}
                                </p>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    )
}
