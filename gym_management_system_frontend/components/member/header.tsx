"use client"

import { useState, useRef, useEffect } from "react"
import { useRouter } from "next/navigation"
import { House, Menu, LogOut, User, Settings } from "lucide-react"
import { clearAuthToken, fetchCurrentUser, getAuthToken, getStoredUser, logoutMember, type AuthUser } from "@/lib/auth"
import { ApiError } from "@/lib/api"

export default function MemberHeader({ onMenuClick }: { onMenuClick: () => void }) {
    const [profileOpen, setProfileOpen] = useState(false)
    const [user, setUser] = useState<AuthUser>({ name: "Member" })
    const profileRef = useRef<HTMLDivElement>(null)
    const router = useRouter()

    useEffect(() => {
        function handleClickOutside(event: MouseEvent) {
            if (profileRef.current && !profileRef.current.contains(event.target as Node)) {
                setProfileOpen(false)
            }
        }
        document.addEventListener("mousedown", handleClickOutside)
        return () => document.removeEventListener("mousedown", handleClickOutside)
    }, [])

    useEffect(() => {
        const token = getAuthToken()

        if (!token) {
            router.replace("/login")
            return
        }

        const stored = getStoredUser()
        if (stored) {
            setUser(stored)
        }

        fetchCurrentUser(token)
            .then((currentUser) => setUser(currentUser))
            .catch((error) => {
                if (error instanceof ApiError && error.status === 401) {
                    clearAuthToken()
                    router.replace("/login")
                }
            })
    }, [router])

    const handleLogout = async () => {
        const token = getAuthToken()

        try {
            if (token) {
                await logoutMember(token)
            } else {
                clearAuthToken()
            }
        } finally {
            router.push("/login")
        }
    }

    const handleNavigate = (path: string) => {
        setProfileOpen(false)
        router.push(path)
    }

    return (
        <header className="h-16 bg-[#0a0a0a] border-b border-white/5 flex items-center justify-between px-4 md:px-6 sticky top-0 z-40">
            <button onClick={onMenuClick} className="lg:hidden text-white/40 hover:text-white transition-colors p-1">
                <Menu className="h-5 w-5" />
            </button>

            <div className="hidden lg:block">
                <p className="text-xs text-white/30 tracking-widest uppercase">Member Portal</p>
            </div>

            <div className="flex-1" />
            <div className="relative" ref={profileRef}>
                <button onClick={() => setProfileOpen(!profileOpen)}
                    className="flex items-center gap-3 hover:opacity-80 transition-opacity">
                    <div className="text-right hidden sm:block">
                        <p className="text-sm font-semibold text-white leading-none">{user.name}</p>
                        <p className="text-xs text-white/30 mt-0.5">{user.role || "Member"}</p>
                    </div>
                    <div className="h-9 w-9 rounded-full bg-[#8B0000] flex items-center justify-center text-white text-sm font-black">
                        {(user.name || "M").charAt(0).toUpperCase()}
                    </div>
                </button>

                {profileOpen && (
                    <div className="absolute right-0 top-full mt-2 w-56 bg-[#0a0a0a] border border-white/10 rounded-lg shadow-xl z-50">
                        <div className="p-4 border-b border-white/5">
                            <p className="text-sm font-semibold text-white">{user.name}</p>
                            <p className="text-xs text-white/30 mt-0.5">{user.email || "-"}</p>
                            <span className="inline-block mt-2 text-[10px] tracking-widest uppercase px-2 py-0.5 border border-[#8B0000]/40 text-[#8B0000] font-semibold">
                                {user.role || "Member"}
                            </span>
                        </div>
                        <div className="p-1">
                            <button
                                onClick={() => handleNavigate("/")}
                                className="w-full flex items-center gap-2 px-3 py-2 text-sm text-white/40 hover:text-white hover:bg-white/5 rounded-md transition-colors">
                                <House className="h-4 w-4" />
                                Home
                            </button>
                            <button
                                onClick={() => handleNavigate("/member-dashboard/profile")}
                                className="w-full flex items-center gap-2 px-3 py-2 text-sm text-white/40 hover:text-white hover:bg-white/5 rounded-md transition-colors">
                                <User className="h-4 w-4" />
                                Profile
                            </button>
                            <button
                                onClick={() => handleNavigate("/member-dashboard/profile#settings-section")}
                                className="w-full flex items-center gap-2 px-3 py-2 text-sm text-white/40 hover:text-white hover:bg-white/5 rounded-md transition-colors">
                                <Settings className="h-4 w-4" />
                                Settings
                            </button>
                            <div className="border-t border-white/5 my-1" />
                            <button onClick={handleLogout}
                                className="w-full flex items-center gap-2 px-3 py-2 text-sm text-red-500/70 hover:text-red-400 hover:bg-white/5 rounded-md transition-colors">
                                <LogOut className="h-4 w-4" />
                                Log out
                            </button>
                        </div>
                    </div>
                )}
            </div>
        </header>
    )
}