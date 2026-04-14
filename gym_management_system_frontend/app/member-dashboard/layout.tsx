"use client"

import type React from "react"
import { useEffect, useState } from "react"
import { useRouter } from "next/navigation"
import MemberSidebar from "@/components/member/sidebar"
import MemberHeader from "@/components/member/header"
import { getAuthToken } from "@/lib/auth"

export default function MemberDashboardLayout({ children }: { children: React.ReactNode }) {
    const [sidebarOpen, setSidebarOpen] = useState(false)
    const router = useRouter()

    useEffect(() => {
        if (!getAuthToken()) {
            router.replace("/login")
        }
    }, [router])

    return (
        <div className="flex h-screen overflow-hidden bg-[#0a0a0a]">
            <div className={`fixed inset-y-0 left-0 z-50 transform transition-transform duration-200 lg:static lg:translate-x-0 ${sidebarOpen ? "translate-x-0" : "-translate-x-full"}`}>
                <MemberSidebar onClose={() => setSidebarOpen(false)} />
            </div>

            {sidebarOpen && (
                <div className="fixed inset-0 z-40 bg-black/60 lg:hidden" onClick={() => setSidebarOpen(false)} />
            )}

            <div className="flex flex-1 flex-col overflow-hidden">
                <MemberHeader onMenuClick={() => setSidebarOpen(!sidebarOpen)} />
                <main className="flex-1 overflow-y-auto">
                    <div className="max-w-6xl mx-auto p-6 space-y-6">{children}</div>
                </main>
            </div>

        </div>
    )
}