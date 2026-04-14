"use client"

import { useCallback, useState } from "react"
import { useRouter } from "next/navigation"
import { ApiError } from "@/lib/api"
import { clearAuthToken, getAuthToken } from "@/lib/auth"
import {
	createPaymentCheckout,
	fetchMemberInvoices,
	fetchMemberPayments,
	verifyEsewaPayment,
	verifyKhaltiPayment,
	type EsewaVerifyResult,
	type MemberPayment,
	type PaymentCheckoutPayload,
	type PaymentCheckoutResult,
	type PaymentProvider,
} from "@/lib/member-api"

export type PaymentUiState = "idle" | "loading" | "success" | "failed" | "pending"

type VerifyPaymentPayload = {
	provider: PaymentProvider
	paymentId?: string
	transactionUuid?: string
	reference?: string
}

function toPaymentUiState(value: string): PaymentUiState {
	const normalized = value.trim().toLowerCase()
	if (!normalized) {
		return "pending"
	}

	if (normalized === "paid" || normalized === "success" || normalized === "completed") {
		return "success"
	}

	if (normalized === "failed" || normalized === "error" || normalized === "cancelled") {
		return "failed"
	}

	if (normalized === "processing" || normalized === "pending" || normalized === "initiated") {
		return "pending"
	}

	return "pending"
}

function normalizeProvider(raw: string): PaymentProvider {
	const normalized = raw.trim().toLowerCase()
	if (normalized.includes("khalti")) {
		return "khalti"
	}

	return "esewa"
}

function toErrorMessage(error: unknown, fallback: string): string {
	if (error instanceof Error && error.message.trim()) {
		return error.message
	}

	return fallback
}

export function useMemberPaymentActions() {
	const router = useRouter()
	const [payments, setPayments] = useState<MemberPayment[]>([])
	const [invoices, setInvoices] = useState<MemberPayment[]>([])
	const [error, setError] = useState("")
	const [historyState, setHistoryState] = useState<PaymentUiState>("idle")
	const [checkoutState, setCheckoutState] = useState<PaymentUiState>("idle")
	const [verificationState, setVerificationState] = useState<PaymentUiState>("idle")
	const [checkoutResult, setCheckoutResult] = useState<PaymentCheckoutResult | null>(null)
	const [verificationResult, setVerificationResult] = useState<EsewaVerifyResult | null>(null)
	const [verifyingReference, setVerifyingReference] = useState("")

	const requireToken = useCallback((): string | null => {
		const token = getAuthToken()
		if (!token) {
			router.replace("/login")
			return null
		}

		return token
	}, [router])

	const handleRequestError = useCallback((requestError: unknown, fallback: string) => {
		if (requestError instanceof ApiError && requestError.status === 401) {
			clearAuthToken()
			router.replace("/login")
			return
		}

		setError(toErrorMessage(requestError, fallback))
	}, [router])

	const refreshHistory = useCallback(async (options?: { silent?: boolean }) => {
		const token = requireToken()
		if (!token) {
			return false
		}

		if (!options?.silent) {
			setError("")
			setHistoryState("loading")
		}

		try {
			const [allPayments, allInvoices] = await Promise.all([
				fetchMemberPayments(token),
				fetchMemberInvoices(token),
			])

			setPayments(allPayments)
			setInvoices(allInvoices)
			if (!options?.silent) {
				setHistoryState("success")
			}
			return true
		} catch (requestError) {
			if (!options?.silent) {
				setHistoryState("failed")
				handleRequestError(requestError, "Unable to load payment history.")
			}
			return false
		}
	}, [handleRequestError, requireToken])

	const checkoutPayment = useCallback(async (payload: PaymentCheckoutPayload): Promise<PaymentCheckoutResult | null> => {
		const token = requireToken()
		if (!token) {
			return null
		}

		setError("")
		setCheckoutState("loading")
		setCheckoutResult(null)

		try {
			const result = await createPaymentCheckout(token, payload)
			setCheckoutResult(result)
			setCheckoutState(toPaymentUiState(result.status))
			await refreshHistory({ silent: true })
			return result
		} catch (requestError) {
			setCheckoutState("failed")
			handleRequestError(requestError, "Payment checkout could not be started.")
			return null
		}
	}, [handleRequestError, refreshHistory, requireToken])

	const verifyPayment = useCallback(async (payload: VerifyPaymentPayload): Promise<EsewaVerifyResult | null> => {
		const token = requireToken()
		if (!token) {
			return null
		}

		setError("")
		setVerificationState("loading")
		setVerificationResult(null)
		setVerifyingReference(payload.reference || payload.paymentId || payload.transactionUuid || "")

		try {
			const verifyResponse = payload.provider === "khalti"
				? await verifyKhaltiPayment(token, payload)
				: await verifyEsewaPayment(token, payload)

			setVerificationResult(verifyResponse)
			setVerificationState(toPaymentUiState(verifyResponse.status))
			await refreshHistory({ silent: true })
			return verifyResponse
		} catch (requestError) {
			setVerificationState("failed")
			handleRequestError(requestError, "Payment status verification failed.")
			return null
		} finally {
			setVerifyingReference("")
		}
	}, [handleRequestError, refreshHistory, requireToken])

	const verifyPaymentRecord = useCallback(async (payment: MemberPayment): Promise<EsewaVerifyResult | null> => {
		const reference = payment.reference !== "-" ? payment.reference : undefined
		return verifyPayment({
			provider: normalizeProvider(payment.provider),
			paymentId: payment.id || undefined,
			reference,
			transactionUuid: reference,
		})
	}, [verifyPayment])

	return {
		error,
		payments,
		invoices,
		historyState,
		checkoutState,
		checkoutResult,
		verificationState,
		verificationResult,
		verifyingReference,
		refreshHistory,
		checkoutPayment,
		verifyPayment,
		verifyPaymentRecord,
	}
}
