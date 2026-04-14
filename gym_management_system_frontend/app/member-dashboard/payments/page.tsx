"use client"

import { type FormEvent, useEffect, useMemo, useState } from "react"
import { useSearchParams } from "next/navigation"
import { AlertCircle, CheckCircle2, Clock3, Loader2, RefreshCcw, XCircle } from "lucide-react"
import {
	useMemberPaymentActions,
	type PaymentUiState,
} from "@/components/member/payments/useMemberPaymentActions"
import {
    type MemberPayment,
    type PaymentProvider,
} from "@/lib/member-api"

type PaymentTab = "checkout" | "payments" | "invoices"

type PaymentResultCard = {
	provider: PaymentProvider
	status: string
	reference: string
	gatewayStatus: string
	message: string
}

function statusClass(status: string): string {
    const normalized = status.toLowerCase()

    if (normalized === "paid" || normalized === "success" || normalized === "completed") {
        return "border-green-700/50 text-green-400"
    }

    if (normalized === "pending" || normalized === "processing" || normalized === "initiated") {
        return "border-yellow-700/50 text-yellow-400"
    }

    if (normalized === "failed" || normalized === "cancelled" || normalized === "error") {
        return "border-red-700/50 text-red-400"
    }

    return "border-white/20 text-white/50"
}

function uiStateClass(state: PaymentUiState): string {
    if (state === "success") {
        return "border-green-700/50 text-green-300 bg-green-900/10"
    }

    if (state === "pending" || state === "loading") {
        return "border-yellow-700/50 text-yellow-300 bg-yellow-900/10"
    }

    if (state === "failed") {
        return "border-red-700/50 text-red-300 bg-red-900/10"
    }

    return "border-white/20 text-white/50 bg-white/3"
}

function toProviderLabel(provider: string): string {
    const normalized = provider.trim().toLowerCase()
    if (normalized.includes("khalti")) {
        return "Khalti"
    }

    return "eSewa"
}

function normalizeProvider(value: string): PaymentProvider {
    const normalized = value.trim().toLowerCase()
    if (normalized.includes("khalti")) {
        return "khalti"
    }

    return "esewa"
}

function getDefaultDueDate(): string {
    const date = new Date()
    date.setDate(date.getDate() + 7)
    return date.toISOString().slice(0, 10)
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

function toResultCard(payload: {
    provider: PaymentProvider
    status?: string
    reference?: string
    gatewayStatus?: string
    message?: string
}): PaymentResultCard {
    return {
        provider: payload.provider,
        status: payload.status || "pending",
        reference: payload.reference || "-",
        gatewayStatus: payload.gatewayStatus || "-",
        message: payload.message || "",
    }
}

function metadataEntries(payment: MemberPayment): Array<{ key: string; value: string }> {
    return Object.entries(payment.metadata || {})
        .filter(([, value]) => value !== null && value !== undefined && value !== "")
        .slice(0, 8)
        .map(([key, value]) => {
            if (typeof value === "string" || typeof value === "number" || typeof value === "boolean") {
                return { key, value: String(value) }
            }

            return { key, value: JSON.stringify(value) }
        })
}

function ResultStateIcon({ status }: { status: string }) {
    const normalized = status.toLowerCase()

    if (normalized === "paid" || normalized === "success" || normalized === "completed") {
        return <CheckCircle2 className="h-5 w-5 text-green-400" />
    }

    if (normalized === "failed" || normalized === "error" || normalized === "cancelled") {
        return <XCircle className="h-5 w-5 text-red-400" />
    }

    return <Clock3 className="h-5 w-5 text-yellow-400" />
}

function StateBadge({ label, state }: { label: string; state: PaymentUiState }) {
    return (
        <span className={`inline-flex items-center gap-1.5 text-[10px] uppercase tracking-widest font-bold px-2.5 py-1.5 rounded-full border ${uiStateClass(state)}`}>
            {state === "loading" && <Loader2 className="h-3 w-3 animate-spin" />}
            {label}: {state}
        </span>
    )
}

export default function MemberPaymentsPage() {
    const searchParams = useSearchParams()
    const callbackStatus = searchParams.get("status") || searchParams.get("payment_status") || ""
    const callbackReference =
        searchParams.get("reference") ||
        searchParams.get("transaction_uuid") ||
        searchParams.get("pidx") ||
        ""
    const callbackGatewayStatus =
        searchParams.get("gateway_status") ||
        searchParams.get("transaction_status") ||
        searchParams.get("provider_status") ||
        ""
    const callbackMessage = searchParams.get("message") || searchParams.get("detail") || ""
    const callbackProvider = normalizeProvider(
        searchParams.get("provider") || searchParams.get("gateway") || searchParams.get("payment_provider") || "",
    )
    const callbackResultCard =
        callbackStatus || callbackReference || callbackGatewayStatus || callbackMessage
            ? toResultCard({
                provider: callbackProvider,
                status: callbackStatus,
                reference: callbackReference,
                gatewayStatus: callbackGatewayStatus,
                message: callbackMessage,
            })
            : null

    const [tab, setTab] = useState<PaymentTab>("checkout")
    const [provider, setProvider] = useState<PaymentProvider>("khalti")
    const [amount, setAmount] = useState("49.99")
    const [currency, setCurrency] = useState("NPR")
    const [dueDate, setDueDate] = useState(getDefaultDueDate)
    const [description, setDescription] = useState("Membership renewal")
    const [manualProvider, setManualProvider] = useState<PaymentProvider>(callbackResultCard?.provider || "khalti")
    const [manualReference, setManualReference] = useState(callbackResultCard?.reference === "-" ? "" : (callbackResultCard?.reference || ""))
    const [localError, setLocalError] = useState("")
    const [resultCard, setResultCard] = useState<PaymentResultCard | null>(callbackResultCard)

    const {
        error,
        payments,
        invoices,
        historyState,
        checkoutState,
        checkoutResult,
        verificationState,
        verifyingReference,
        refreshHistory,
        checkoutPayment,
        verifyPayment,
        verifyPaymentRecord,
    } = useMemberPaymentActions()

    useEffect(() => {
        void refreshHistory()
    }, [refreshHistory])

    const currentList = useMemo(() => {
        if (tab === "invoices") {
            return invoices
        }

        if (tab === "payments") {
            return payments
        }

        return []
    }, [invoices, payments, tab])

    const handleCheckout = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault()
        setLocalError("")

        const numericAmount = Number(amount)
        if (!Number.isFinite(numericAmount) || numericAmount <= 0) {
            setLocalError("Amount must be a valid number greater than zero.")
            return
        }

        if (!description.trim()) {
            setLocalError("Please add a payment description.")
            return
        }

        const result = await checkoutPayment({
            provider,
            amount: numericAmount,
            currency: currency.trim() || "NPR",
            due_date: dueDate || undefined,
            description: description.trim(),
        })

        if (!result) {
            return
        }

        const reference = result.reference || result.paymentId || result.esewa?.transactionUuid || ""
        setManualProvider(result.provider)
        if (reference) {
            setManualReference(reference)
        }

        setResultCard(
            toResultCard({
                provider: result.provider,
                status: result.status,
                reference,
                gatewayStatus: "",
                message: result.message,
            }),
        )

        if (result.provider === "khalti" && result.paymentUrl) {
            window.location.assign(result.paymentUrl)
        }
    }

    const handleManualVerify = async () => {
        setLocalError("")
        const reference = manualReference.trim()

        if (!reference) {
            setLocalError("Enter a payment reference before verification.")
            return
        }

        const verifyResult = await verifyPayment({
            provider: manualProvider,
            reference,
            transactionUuid: reference,
        })

        if (!verifyResult) {
            return
        }

        setResultCard(
            toResultCard({
                provider: verifyResult.provider,
                status: verifyResult.status,
                reference: verifyResult.reference || verifyResult.payment?.reference,
                gatewayStatus: verifyResult.gatewayStatus || verifyResult.payment?.gatewayStatus,
                message: verifyResult.message,
            }),
        )
    }

    const handleVerifyRecord = async (payment: MemberPayment) => {
        setLocalError("")
        const verifyResult = await verifyPaymentRecord(payment)
        if (!verifyResult) {
            return
        }

        setResultCard(
            toResultCard({
                provider: verifyResult.provider,
                status: verifyResult.status,
                reference: verifyResult.reference || verifyResult.payment?.reference,
                gatewayStatus: verifyResult.gatewayStatus || verifyResult.payment?.gatewayStatus,
                message: verifyResult.message,
            }),
        )
    }

    return (
        <div className="space-y-8 py-2">
            <div>
                <h1 className="text-3xl font-black tracking-tight text-white">Payments</h1>
                <p className="text-white/40 text-base mt-1">Checkout with eSewa or Khalti and monitor every transaction.</p>
            </div>

            <div className="flex flex-wrap items-center gap-2">
                <StateBadge label="Checkout" state={checkoutState} />
                <StateBadge label="Verification" state={verificationState} />
                <StateBadge label="History" state={historyState} />
            </div>

            <div className="flex flex-wrap border border-white/10 rounded-xl overflow-hidden w-fit">
                <button
                    onClick={() => setTab("checkout")}
                    className={`px-6 py-2.5 text-sm font-bold tracking-widest uppercase transition-colors duration-200 ${tab === "checkout" ? "bg-[#8B0000] text-white" : "text-white/30 hover:text-white/60"}`}>
                    Checkout
                </button>
                <button
                    onClick={() => setTab("payments")}
                    className={`px-6 py-2.5 text-sm font-bold tracking-widest uppercase transition-colors duration-200 ${tab === "payments" ? "bg-[#8B0000] text-white" : "text-white/30 hover:text-white/60"}`}>
                    Payment History
                </button>
                <button
                    onClick={() => setTab("invoices")}
                    className={`px-6 py-2.5 text-sm font-bold tracking-widest uppercase transition-colors duration-200 ${tab === "invoices" ? "bg-[#8B0000] text-white" : "text-white/30 hover:text-white/60"}`}>
                    Invoices
                </button>
            </div>

            {(error || localError) && (
                <div className="border border-red-700/40 bg-red-900/10 rounded-xl px-4 py-3 text-red-300 text-sm flex items-start gap-2">
                    <AlertCircle className="h-4 w-4 mt-0.5" />
                    <span>{error || localError}</span>
                </div>
            )}

            {(resultCard || callbackResultCard) && (
                <div className="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-4">
                    <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div className="inline-flex items-center gap-2">
                            <ResultStateIcon status={(resultCard || callbackResultCard)?.status || "pending"} />
                            <h2 className="text-white font-bold text-lg">Payment Result</h2>
                        </div>
                        <button
                            onClick={() => void handleManualVerify()}
                            disabled={verificationState === "loading"}
                            className="inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#8B0000] hover:bg-[#a00000] text-white text-xs font-bold tracking-widest uppercase rounded-lg transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                            <RefreshCcw className={`h-3.5 w-3.5 ${verificationState === "loading" ? "animate-spin" : ""}`} />
                            Re-check Status
                        </button>
                    </div>

                    <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div className="border border-white/10 rounded-xl p-3">
                            <p className="text-white/40 text-xs uppercase tracking-widest">Provider</p>
                            <p className="text-white mt-1 font-semibold">{toProviderLabel((resultCard || callbackResultCard)?.provider || "esewa")}</p>
                        </div>
                        <div className="border border-white/10 rounded-xl p-3">
                            <p className="text-white/40 text-xs uppercase tracking-widest">Status</p>
                            <p className="mt-1">
                                <span className={`text-[10px] px-2 py-1 rounded-full border uppercase tracking-widest font-semibold ${statusClass((resultCard || callbackResultCard)?.status || "pending")}`}>
                                    {(resultCard || callbackResultCard)?.status}
                                </span>
                            </p>
                        </div>
                        <div className="border border-white/10 rounded-xl p-3">
                            <p className="text-white/40 text-xs uppercase tracking-widest">Reference</p>
                            <p className="text-white mt-1 font-semibold break-all">{(resultCard || callbackResultCard)?.reference}</p>
                        </div>
                        <div className="border border-white/10 rounded-xl p-3">
                            <p className="text-white/40 text-xs uppercase tracking-widest">Gateway Status</p>
                            <p className="text-white mt-1 font-semibold break-all">{(resultCard || callbackResultCard)?.gatewayStatus}</p>
                        </div>
                    </div>

                    {(resultCard || callbackResultCard)?.message && (
                        <p className="text-sm text-white/60">{(resultCard || callbackResultCard)?.message}</p>
                    )}
                </div>
            )}

            {tab === "checkout" && (
                <div className="space-y-5">
                    <form onSubmit={handleCheckout} className="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-5">
                        <div className="grid gap-5 md:grid-cols-2">
                            <label className="block">
                                <span className="text-white/40 text-xs uppercase tracking-widest">Provider</span>
                                <select
                                    value={provider}
                                    onChange={(event) => setProvider(event.target.value as PaymentProvider)}
                                    className="mt-2 w-full bg-black/30 border border-white/10 px-4 py-3 text-white text-sm focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl">
                                    <option value="khalti">Khalti</option>
                                    <option value="esewa">eSewa</option>
                                </select>
                            </label>

                            <label className="block">
                                <span className="text-white/40 text-xs uppercase tracking-widest">Amount</span>
                                <input
                                    value={amount}
                                    onChange={(event) => setAmount(event.target.value)}
                                    inputMode="decimal"
                                    placeholder="Enter amount"
                                    className="mt-2 w-full bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl"
                                />
                            </label>

                            <label className="block">
                                <span className="text-white/40 text-xs uppercase tracking-widest">Currency</span>
                                <input
                                    value={currency}
                                    onChange={(event) => setCurrency(event.target.value.toUpperCase())}
                                    placeholder="NPR"
                                    className="mt-2 w-full bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl"
                                />
                            </label>

                            <label className="block">
                                <span className="text-white/40 text-xs uppercase tracking-widest">Due Date</span>
                                <input
                                    type="date"
                                    value={dueDate}
                                    onChange={(event) => setDueDate(event.target.value)}
                                    className="mt-2 w-full bg-transparent border border-white/10 px-4 py-3 text-white text-sm focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl"
                                />
                            </label>
                        </div>

                        <label className="block">
                            <span className="text-white/40 text-xs uppercase tracking-widest">Description</span>
                            <textarea
                                value={description}
                                onChange={(event) => setDescription(event.target.value)}
                                rows={3}
                                placeholder="Membership payment for April"
                                className="mt-2 w-full bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl"
                            />
                        </label>

                        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <p className="text-xs text-white/40">
                                Checkout is initiated through your backend API only. No gateway secrets are stored in the frontend.
                            </p>
                            <button
                                type="submit"
                                disabled={checkoutState === "loading"}
                                className="inline-flex items-center justify-center gap-2 px-5 py-3 bg-[#8B0000] hover:bg-[#a00000] text-white text-sm font-bold tracking-widest uppercase rounded-xl transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                                {checkoutState === "loading" && <Loader2 className="h-4 w-4 animate-spin" />}
                                {provider === "khalti" ? "Checkout with Khalti" : "Checkout with eSewa"}
                            </button>
                        </div>
                    </form>

                    <div className="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-4">
                        <h2 className="text-white font-bold">Manual Status Verification</h2>
                        <div className="grid md:grid-cols-[160px_1fr_auto] gap-3">
                            <select
                                value={manualProvider}
                                onChange={(event) => setManualProvider(event.target.value as PaymentProvider)}
                                className="bg-black/30 border border-white/10 px-4 py-3 text-white text-sm focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl">
                                <option value="khalti">Khalti</option>
                                <option value="esewa">eSewa</option>
                            </select>
                            <input
                                value={manualReference}
                                onChange={(event) => setManualReference(event.target.value)}
                                placeholder="Payment reference / transaction UUID / pidx"
                                className="bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl"
                            />
                            <button
                                onClick={() => void handleManualVerify()}
                                disabled={verificationState === "loading"}
                                className="inline-flex items-center justify-center gap-2 px-5 py-3 bg-[#8B0000] hover:bg-[#a00000] text-white text-sm font-bold tracking-widest uppercase rounded-xl transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                                {verificationState === "loading" && <Loader2 className="h-4 w-4 animate-spin" />}
                                Verify
                            </button>
                        </div>
                    </div>

                    {checkoutResult?.provider === "esewa" && checkoutResult.esewa && (
                        <div className="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-4">
                            <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                                <h2 className="text-white font-bold">eSewa Gateway Payload</h2>
                                <button
                                    onClick={() => submitGatewayForm(checkoutResult.esewa.actionUrl, checkoutResult.esewa.fields)}
                                    className="inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#8B0000] hover:bg-[#a00000] text-white text-xs font-bold tracking-widest uppercase rounded-lg transition-colors">
                                    Continue to eSewa
                                </button>
                            </div>
                            <p className="text-xs text-white/50 break-all">Action URL: {checkoutResult.esewa.actionUrl}</p>
                            <pre className="bg-black/40 border border-white/10 rounded-xl p-3 text-xs text-white/70 overflow-auto">
                                {JSON.stringify(
                                    {
                                        provider: checkoutResult.provider,
                                        reference: checkoutResult.reference,
                                        payment_id: checkoutResult.paymentId,
                                        fields: checkoutResult.esewa.fields,
                                        gateway: checkoutResult.gateway,
                                    },
                                    null,
                                    2,
                                )}
                            </pre>
                        </div>
                    )}

                    {checkoutResult?.provider === "khalti" && checkoutResult.paymentUrl && (
                        <div className="border border-yellow-700/40 bg-yellow-900/10 rounded-xl px-4 py-3 text-yellow-300 text-sm flex items-start gap-2">
                            <Clock3 className="h-4 w-4 mt-0.5" />
                            <span>Khalti checkout initialized. Redirecting to secure payment page...</span>
                        </div>
                    )}
                </div>
            )}

            {tab !== "checkout" && historyState === "loading" ? (
                <div className="bg-white/5 border border-white/10 rounded-2xl p-6 text-white/40 text-sm flex items-center gap-2">
                    <Loader2 className="h-4 w-4 animate-spin" />
                    Loading records...
                </div>
            ) : tab !== "checkout" && currentList.length === 0 ? (
                <div className="bg-white/5 border border-white/10 rounded-2xl p-6 text-white/40 text-sm">
                    No {tab === "payments" ? "payments" : "invoices"} found.
                </div>
            ) : tab !== "checkout" ? (
                <div className="bg-white/5 border border-white/10 rounded-2xl overflow-hidden">
                    <div className="divide-y divide-white/5">
                        {currentList.map((payment) => (
                            <div key={`${payment.id}-${payment.reference}`} className="p-5 hover:bg-white/3 transition-colors space-y-4">
                                <div className="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                                    <div>
                                        <p className="text-white font-semibold">{payment.description}</p>
                                        <p className="text-sm text-white/40 mt-1 break-all">
                                            Ref: {payment.reference}
                                        </p>
                                    </div>
                                    <span className={`text-[10px] px-2 py-1 rounded-full border uppercase tracking-widest font-semibold ${statusClass(payment.status)}`}>
                                        {payment.status}
                                    </span>
                                </div>

                                <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
                                    <p className="text-white/70">
                                        <span className="text-white/40">Provider:</span> {toProviderLabel(payment.provider)}
                                    </p>
                                    <p className="text-white/70">
                                        <span className="text-white/40">Amount:</span> {payment.currency} {payment.amount}
                                    </p>
                                    <p className="text-white/70">
                                        <span className="text-white/40">Due:</span> {payment.dueDate}
                                    </p>
                                    <p className="text-white/70">
                                        <span className="text-white/40">Paid:</span> {payment.paidAt}
                                    </p>
                                    <p className="text-white/70 sm:col-span-2">
                                        <span className="text-white/40">Created:</span> {payment.createdAt}
                                    </p>
                                    <p className="text-white/70 sm:col-span-2 break-all">
                                        <span className="text-white/40">Gateway Status:</span> {payment.gatewayStatus || "-"}
                                    </p>
                                </div>

                                {metadataEntries(payment).length > 0 && (
                                    <div className="space-y-2">
                                        <p className="text-xs uppercase tracking-widest text-white/35">Provider Metadata</p>
                                        <div className="flex flex-wrap gap-2">
                                            {metadataEntries(payment).map((entry) => (
                                                <span key={`${payment.id}-${entry.key}`} className="text-[11px] px-2.5 py-1 rounded-full border border-white/10 text-white/60 bg-white/2 max-w-full truncate">
                                                    {entry.key}: {entry.value}
                                                </span>
                                            ))}
                                        </div>
                                    </div>
                                )}

                                <div className="flex justify-end">
                                    <button
                                        onClick={() => void handleVerifyRecord(payment)}
                                        disabled={verificationState === "loading" && verifyingReference === payment.reference}
                                        className="inline-flex items-center gap-2 px-3 py-2 text-[10px] rounded-lg border border-[#8B0000]/40 text-[#ef4444] hover:bg-[#8B0000]/20 uppercase tracking-widest font-bold transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                                        {verificationState === "loading" && verifyingReference === payment.reference && (
                                            <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                        )}
                                        Re-check
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            ) : null}
        </div>
    )
}
