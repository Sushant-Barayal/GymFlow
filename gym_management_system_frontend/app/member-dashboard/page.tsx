"use client"

import { useCallback, useEffect, useState } from "react"
import { useRouter, useSearchParams } from "next/navigation"
import { Calendar, CreditCard, Dumbbell, CheckCircle, AlertCircle } from "lucide-react"
import { ApiError } from "@/lib/api"
import { clearAuthToken, getAuthToken } from "@/lib/auth"
import { createPaymentCheckout, fetchMemberDashboard, type DashboardData, type PaymentProvider } from "@/lib/member-api"

const PLAN_SELECTION_STORAGE_KEY = "gymflow.selected.plan"

function parsePositiveAmount(raw: string): number | null {
    const value = Number(raw.replace(/[^0-9.]/g, ""))
    if (!Number.isFinite(value) || value <= 0) {
        return null
    }

    return value
}

function formatNprAmount(amount: number): string {
    const hasDecimals = amount % 1 !== 0
    return `NPR ${hasDecimals ? amount.toFixed(2) : amount.toFixed(0)}`
}

function readStoredPlanPrice(): number | null {
    if (typeof window === "undefined") {
        return null
    }

    const raw = localStorage.getItem(PLAN_SELECTION_STORAGE_KEY)
    if (!raw) {
        return null
    }

    try {
        const parsed = JSON.parse(raw) as { price?: number | string }
        if (typeof parsed.price === "number" && Number.isFinite(parsed.price) && parsed.price > 0) {
            return parsed.price
        }

        if (typeof parsed.price === "string") {
            return parsePositiveAmount(parsed.price)
        }
    } catch {
        return parsePositiveAmount(raw)
    }

    return null
}

function submitGatewayForm(actionUrl: string, fields: Record<string, string>): void {
    const form = document.createElement("form")
    form.method = "POST"
    form.action = actionUrl

    for (const [name, value] of Object.entries(fields)) {
        const input = document.createElement("input")
        input.type = "hidden"
        input.name = name
        input.value = value
        form.appendChild(input)
    }

    document.body.appendChild(form)
    form.submit()
}

export default function MemberDashboardPage() {
    const [data, setData] = useState<DashboardData | null>(null)
    const [isLoading, setIsLoading] = useState(true)
    const [isPaying, setIsPaying] = useState(false)
    const [activeProvider, setActiveProvider] = useState<PaymentProvider | null>(null)
    const [isPaymentPickerOpen, setIsPaymentPickerOpen] = useState(false)
    const [selectedPlanPrice, setSelectedPlanPrice] = useState<number | null>(null)
    const [error, setError] = useState("")
    const router = useRouter()
    const searchParams = useSearchParams()
    const selectedPlanParam = searchParams.get("plan") || ""
    const selectedPlanNameParam = searchParams.get("planName") || ""
    const selectedPlanPeriodParam = searchParams.get("period") || ""
    const selectedPlanPriceParam = searchParams.get("price") || ""

    const loadDashboard = useCallback(async () => {
        const token = getAuthToken()
        if (!token) {
            router.replace("/login")
            return
        }

        setError("")
        setIsLoading(true)

        try {
            const dashboard = await fetchMemberDashboard(token)
            setData(dashboard)
        } catch (err) {
            if (err instanceof ApiError && err.status === 401) {
                clearAuthToken()
                router.replace("/login")
                return
            }

            if (err instanceof Error) {
                setError(err.message)
            } else {
                setError("Could not load your dashboard right now.")
            }
        } finally {
            setIsLoading(false)
        }
    }, [router])

    useEffect(() => {
        void loadDashboard()
    }, [loadDashboard])

    useEffect(() => {
        const queryPrice = parsePositiveAmount(selectedPlanPriceParam)
        if (queryPrice !== null) {
            setSelectedPlanPrice(queryPrice)

            if (typeof window !== "undefined") {
                localStorage.setItem(
                    PLAN_SELECTION_STORAGE_KEY,
                    JSON.stringify({
                        plan: selectedPlanParam,
                        planName: selectedPlanNameParam,
                        period: selectedPlanPeriodParam,
                        price: queryPrice,
                    }),
                )
            }

            return
        }

        setSelectedPlanPrice(readStoredPlanPrice())
    }, [selectedPlanParam, selectedPlanNameParam, selectedPlanPeriodParam, selectedPlanPriceParam])

    const openPaymentPicker = () => {
        if (isPaying) {
            return
        }

        setError("")
        setIsPaymentPickerOpen(true)
    }

    const handleCheckout = async (provider: PaymentProvider) => {
        const token = getAuthToken()
        if (!token) {
            router.replace("/login")
            return
        }

        setError("")
        setIsPaymentPickerOpen(false)
        setActiveProvider(provider)
        setIsPaying(true)

        try {
            const amountFromSelection = selectedPlanPrice
            const amountFromUi = Number((data?.nextPaymentAmount || "").replace(/[^0-9.]/g, ""))
            const amount = (Number.isFinite(amountFromSelection) && amountFromSelection > 0)
                ? amountFromSelection
                : (Number.isFinite(amountFromUi) && amountFromUi > 0 ? amountFromUi : 49.99)
            const dueDate = new Date()
            dueDate.setDate(dueDate.getDate() + 7)
            const dueDateIso = dueDate.toISOString().slice(0, 10)
            const checkout = await createPaymentCheckout(token, {
                provider,
                amount,
                currency: "NPR",
                due_date: dueDateIso,
                description: "Membership checkout from member dashboard",
            })

            if (provider === "esewa" && checkout.esewa?.actionUrl) {
                submitGatewayForm(checkout.esewa.actionUrl, checkout.esewa.fields)
                return
            }

            if (!checkout.paymentUrl) {
                throw new Error("Checkout URL was not returned by the server.")
            }

            window.location.assign(checkout.paymentUrl)
            return
        } catch (err) {
            if (err instanceof ApiError && err.status === 401) {
                clearAuthToken()
                router.replace("/login")
                return
            }

            if (err instanceof Error) {
                setError(err.message)
            } else {
                setError("Payment checkout could not be started.")
            }
        } finally {
            setIsPaying(false)
            setActiveProvider(null)
        }
    }

    if (isLoading) {
        return (
            <div className="py-2">
                <div className="bg-white/5 border border-white/10 rounded-2xl p-6 animate-pulse">
                    <div className="h-5 w-52 bg-white/10 rounded mb-4" />
                    <div className="h-4 w-80 bg-white/10 rounded" />
                </div>
            </div>
        )
    }

    if (!data) {
        return (
            <div className="py-2">
                <div className="bg-red-900/10 border border-red-700/30 rounded-2xl p-5 text-red-300 text-sm">
                    <p className="font-semibold">Unable to load dashboard.</p>
                    <button
                        onClick={loadDashboard}
                        className="mt-3 px-4 py-2 bg-[#8B0000] hover:bg-[#a00000] text-white text-xs font-bold tracking-widest uppercase rounded-lg transition-colors">
                        Retry
                    </button>
                </div>
            </div>
        )
    }

    const membership = data.membership
    const bookedClasses = data.bookings
    const recentPayments = data.payments
    const visibleNextPaymentAmount = selectedPlanPrice ? formatNprAmount(selectedPlanPrice) : data.nextPaymentAmount

    return (
        <div className="space-y-8 py-2">
            <div>
                <h1 className="text-3xl font-black tracking-tight text-white">
                    Good morning, <span className="text-[#ef4444]">{data.user.name}</span> 👋
                </h1>
                <p className="text-white/40 text-base mt-1">Here&apos;s your live membership overview.</p>
            </div>

            {error && (
                <div className="border border-red-700/40 bg-red-900/10 rounded-xl px-4 py-3 text-red-300 text-sm flex items-start gap-2">
                    <AlertCircle className="h-4 w-4 mt-0.5" />
                    <span>{error}</span>
                </div>
            )}

            <div className="grid gap-5 md:grid-cols-3">
                <div className="bg-white/5 border border-white/10 rounded-2xl p-6">
                    <div className="flex items-center justify-between mb-5">
                        <p className="text-white/50 text-sm uppercase tracking-widest">Membership</p>
                        <div className="h-9 w-9 rounded-lg bg-[#8B0000]/20 flex items-center justify-center">
                            <Dumbbell className="h-5 w-5 text-[#ef4444]" />
                        </div>
                    </div>
                    <p className="text-3xl font-black text-white">{membership.plan}</p>
                    <p className="text-white/40 text-sm mt-1">Expires {membership.expiry}</p>
                    <div className="mt-4">
                        <div className="flex justify-between text-xs text-white/30 mb-2">
                            <span>{membership.daysLeft} days remaining</span>
                        </div>
                        <div className="h-2 bg-white/10 rounded-full overflow-hidden">
                            <div
                                className="h-full bg-[#8B0000] rounded-full"
                                style={{ width: `${Math.min((membership.daysLeft / 30) * 100, 100)}%` }}>
                            </div>
                        </div>
                    </div>
                </div>

                <div className="bg-white/5 border border-white/10 rounded-2xl p-6">
                    <div className="flex items-center justify-between mb-5">
                        <p className="text-white/50 text-sm uppercase tracking-widest">Classes</p>
                        <div className="h-9 w-9 rounded-lg bg-[#8B0000]/20 flex items-center justify-center">
                            <Calendar className="h-5 w-5 text-[#ef4444]" />
                        </div>
                    </div>
                    <p className="text-3xl font-black text-white">{bookedClasses.length}</p>
                    <p className="text-white/40 text-sm mt-1">Upcoming sessions booked</p>
                    <p className="text-white/30 text-sm mt-4">
                        Next —{" "}
                        <span className="text-white/60">
                            {bookedClasses[0] ? `${bookedClasses[0].name}, ${bookedClasses[0].day}` : "No class booked"}
                        </span>
                    </p>
                </div>

                <div className="bg-white/5 border border-white/10 rounded-2xl p-6">
                    <div className="flex items-center justify-between mb-5">
                        <p className="text-white/50 text-sm uppercase tracking-widest">Next Payment</p>
                        <div className="h-9 w-9 rounded-lg bg-[#8B0000]/20 flex items-center justify-center">
                            <CreditCard className="h-5 w-5 text-[#ef4444]" />
                        </div>
                    </div>
                    <p className="text-3xl font-black text-white">{visibleNextPaymentAmount}</p>
                    <p className="text-white/40 text-sm mt-1">Due {data.nextPaymentDate}</p>
                    <button
                        onClick={openPaymentPicker}
                        disabled={isPaying}
                        className="mt-4 w-full py-2.5 bg-[#8B0000] hover:bg-[#a00000] text-white text-sm font-bold tracking-widest uppercase transition-colors duration-200 rounded-xl disabled:opacity-60 disabled:cursor-not-allowed">
                        {isPaying ? `Processing ${activeProvider === "esewa" ? "eSewa" : "Khalti"}...` : "Pay Now"}
                    </button>
                </div>

            </div>
            <div className="grid gap-5 lg:grid-cols-2">
                <div className="bg-white/5 border border-white/10 rounded-2xl p-6">
                    <div className="flex items-center justify-between mb-6">
                        <h2 className="text-lg font-bold text-white">Upcoming Classes</h2>
                        <button
                            onClick={() => router.push("/member-dashboard/member-class")}
                            className="text-xs text-[#ef4444] hover:text-[#ff6666] uppercase tracking-widest transition-colors">
                            Book More
                        </button>
                    </div>
                    {bookedClasses.length === 0 ? (
                        <p className="text-sm text-white/30">No classes booked yet.</p>
                    ) : (
                        <div className="space-y-4">
                            {bookedClasses.map((cls) => (
                                <div key={cls.id} className="flex items-center justify-between py-3 border-b border-white/5 last:border-0">
                                    <div>
                                        <p className="text-base font-semibold text-white">{cls.name}</p>
                                        <p className="text-sm text-white/40 mt-0.5">{cls.trainer} · {cls.time} · {cls.day}</p>
                                    </div>
                                    <span className="text-xs px-3 py-1 rounded-full border border-green-700/50 text-green-400 font-semibold">
                                        Booked
                                    </span>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
                <div className="bg-white/5 border border-white/10 rounded-2xl p-6">
                    <div className="flex items-center justify-between mb-6">
                        <h2 className="text-lg font-bold text-white">Recent Payments</h2>
                    </div>
                    {recentPayments.length === 0 ? (
                        <p className="text-sm text-white/30">No payment records yet.</p>
                    ) : (
                        <div className="space-y-4">
                            {recentPayments.map((payment, index) => (
                                <div key={`${payment.id}-${index}`} className="flex items-center justify-between py-3 border-b border-white/5 last:border-0">
                                    <div>
                                        <p className="text-base font-semibold text-white">{payment.description}</p>
                                        <p className="text-sm text-white/40 mt-0.5">{payment.date}</p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <span className="text-base font-bold text-white">{payment.amount}</span>
                                        {payment.paid && <CheckCircle className="h-4 w-4 text-green-400" />}
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                <div className="bg-white/5 border border-white/10 rounded-2xl p-6 lg:col-span-2">
                    <h2 className="text-lg font-bold text-white mb-5">Quick Actions</h2>
                    <div className="grid grid-cols-2 md:grid-cols-3 gap-3">
                        {[
                            { label: "Book a Class", icon: Calendar, href: "/member-dashboard/member-class" },
                            { label: "View Programs", icon: Dumbbell, href: "/program" },
                            { label: "Make a Payment", icon: CreditCard, action: openPaymentPicker },
                        ].map((action) => (
                            <button key={action.label}
                                onClick={action.action ?? (() => router.push(action.href || "/"))}
                                className="flex items-center gap-3 px-5 py-4 bg-white/5 hover:bg-[#8B0000]/20 border border-white/10 hover:border-[#8B0000]/40 text-white/60 hover:text-white text-sm font-semibold transition-all duration-200 rounded-xl">
                                <action.icon className="h-5 w-5 text-[#ef4444]" />
                                {action.label}
                            </button>
                        ))}
                    </div>
                </div>

            </div>

            {isPaymentPickerOpen && (
                <div className="fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4">
                    <div className="w-full max-w-md rounded-2xl border border-white/10 bg-[#0f0f0f] p-6">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <p className="text-xs uppercase tracking-widest text-white/40">Choose Payment Method</p>
                                <h3 className="mt-1 text-xl font-bold text-white">Pay Membership Due</h3>
                            </div>
                            <button
                                onClick={() => setIsPaymentPickerOpen(false)}
                                className="text-white/60 hover:text-white text-sm"
                                aria-label="Close payment method picker">
                                Close
                            </button>
                        </div>

                        <div className="mt-5 grid gap-3 sm:grid-cols-2">
                            <button
                                onClick={() => void handleCheckout("esewa")}
                                disabled={isPaying}
                                className="rounded-xl border border-white/10 bg-white/5 hover:bg-[#8B0000]/20 px-4 py-4 text-left transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                                <p className="text-white text-base font-bold">eSewa</p>
                                <p className="text-white/40 text-xs mt-1">Continue via eSewa gateway</p>
                            </button>

                            <button
                                onClick={() => void handleCheckout("khalti")}
                                disabled={isPaying}
                                className="rounded-xl border border-white/10 bg-white/5 hover:bg-[#8B0000]/20 px-4 py-4 text-left transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                                <p className="text-white text-base font-bold">Khalti</p>
                                <p className="text-white/40 text-xs mt-1">Continue via Khalti checkout</p>
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    )
}
