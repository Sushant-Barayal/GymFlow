"use client"

import { useCallback, useEffect, useState } from "react"
import { useRouter } from "next/navigation"
import { AlertCircle, LifeBuoy } from "lucide-react"
import { ApiError } from "@/lib/api"
import { clearAuthToken, getAuthToken } from "@/lib/auth"
import {
    createHelpTicket,
    fetchHelpTickets,
    fetchHelpTopics,
    type HelpTicket,
    type HelpTopic,
} from "@/lib/member-api"

export default function MemberHelpPage() {
    const [topics, setTopics] = useState<HelpTopic[]>([])
    const [tickets, setTickets] = useState<HelpTicket[]>([])
    const [helpTopicId, setHelpTopicId] = useState("")
    const [subject, setSubject] = useState("")
    const [message, setMessage] = useState("")
    const [isLoading, setIsLoading] = useState(true)
    const [isSubmitting, setIsSubmitting] = useState(false)
    const [error, setError] = useState("")
    const [success, setSuccess] = useState("")
    const router = useRouter()

    const loadHelpData = useCallback(async () => {
        const token = getAuthToken()
        if (!token) {
            router.replace("/login")
            return
        }

        setError("")
        setIsLoading(true)

        try {
            const [topicList, ticketList] = await Promise.all([
                fetchHelpTopics(token),
                fetchHelpTickets(token),
            ])

            setTopics(topicList)
            setTickets(ticketList)

            if (topicList.length > 0) {
                setHelpTopicId((prev) => prev || topicList[0].id)
            }
        } catch (err) {
            if (err instanceof ApiError && err.status === 401) {
                clearAuthToken()
                router.replace("/login")
                return
            }

            if (err instanceof Error) {
                setError(err.message)
            } else {
                setError("Unable to load help center data.")
            }
        } finally {
            setIsLoading(false)
        }
    }, [router])

    useEffect(() => {
        void loadHelpData()
    }, [loadHelpData])

    const handleCreateTicket = async (event: React.FormEvent) => {
        event.preventDefault()

        const token = getAuthToken()
        if (!token) {
            router.replace("/login")
            return
        }

        const topicIdAsNumber = Number(helpTopicId)
        if (!Number.isFinite(topicIdAsNumber) || topicIdAsNumber <= 0) {
            setError("Please choose a help topic.")
            return
        }

        setError("")
        setSuccess("")
        setIsSubmitting(true)

        try {
            const ticket = await createHelpTicket(token, {
                help_topic_id: topicIdAsNumber,
                subject,
                message,
            })

            if (ticket) {
                setTickets((prev) => [ticket, ...prev])
            } else {
                await loadHelpData()
            }

            setSubject("")
            setMessage("")
            setSuccess("Help ticket created successfully.")
        } catch (err) {
            if (err instanceof ApiError && err.status === 401) {
                clearAuthToken()
                router.replace("/login")
                return
            }

            if (err instanceof Error) {
                setError(err.message)
            } else {
                setError("Could not create ticket.")
            }
        } finally {
            setIsSubmitting(false)
        }
    }

    return (
        <div className="space-y-8 py-2">
            <div>
                <h1 className="text-3xl font-black tracking-tight text-white">Help Center</h1>
                <p className="text-white/40 text-base mt-1">Browse topics or raise a support ticket.</p>
            </div>

            {error && (
                <div className="border border-red-700/40 bg-red-900/10 rounded-xl px-4 py-3 text-red-300 text-sm flex items-start gap-2">
                    <AlertCircle className="h-4 w-4 mt-0.5" />
                    <span>{error}</span>
                </div>
            )}

            {success && (
                <div className="border border-green-700/40 bg-green-900/10 rounded-xl px-4 py-3 text-green-300 text-sm">
                    {success}
                </div>
            )}

            {isLoading ? (
                <div className="bg-white/5 border border-white/10 rounded-2xl p-6 text-white/40 text-sm">
                    Loading help center...
                </div>
            ) : (
                <div className="grid gap-5 lg:grid-cols-2">
                    <form onSubmit={handleCreateTicket} className="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-4">
                        <h2 className="text-lg font-bold text-white">Create Ticket</h2>

                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">Topic</label>
                            <select
                                value={helpTopicId}
                                onChange={(e) => setHelpTopicId(e.target.value)}
                                className="bg-[#0a0a0a] border border-white/10 px-4 py-3 text-white text-sm focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl"
                                required>
                                {topics.map((topic) => (
                                    <option key={topic.id} value={topic.id}>{topic.title}</option>
                                ))}
                            </select>
                        </div>

                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">Subject</label>
                            <input
                                value={subject}
                                onChange={(e) => setSubject(e.target.value)}
                                className="bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl"
                                placeholder="Need billing help"
                                required
                            />
                        </div>

                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">Message</label>
                            <textarea
                                value={message}
                                onChange={(e) => setMessage(e.target.value)}
                                rows={5}
                                className="bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl"
                                placeholder="Describe your issue"
                                required
                            />
                        </div>

                        <button
                            type="submit"
                            disabled={isSubmitting}
                            className="w-full py-3 bg-[#8B0000] hover:bg-[#a00000] text-white text-sm font-bold tracking-widest uppercase rounded-xl transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                            {isSubmitting ? "Submitting..." : "Submit Ticket"}
                        </button>
                    </form>

                    <div className="bg-white/5 border border-white/10 rounded-2xl p-6">
                        <h2 className="text-lg font-bold text-white mb-4">My Tickets</h2>

                        {tickets.length === 0 ? (
                            <div className="text-white/40 text-sm flex items-center gap-2">
                                <LifeBuoy className="h-4 w-4" />
                                No tickets raised yet.
                            </div>
                        ) : (
                            <div className="space-y-3">
                                {tickets.map((ticket) => (
                                    <div key={ticket.id} className="border border-white/10 rounded-xl p-4">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <p className="text-white font-semibold text-sm">{ticket.subject}</p>
                                                <p className="text-white/40 text-xs mt-1">{ticket.topic} · {ticket.createdAt}</p>
                                            </div>
                                            <span className={`text-[10px] px-2 py-1 rounded-full border uppercase tracking-widest font-semibold ${ticket.status.toLowerCase() === "open" ? "border-yellow-700/50 text-yellow-400" : "border-green-700/50 text-green-400"}`}>
                                                {ticket.status}
                                            </span>
                                        </div>
                                        <p className="text-white/50 text-sm mt-3 leading-relaxed">{ticket.message}</p>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            )}
        </div>
    )
}
