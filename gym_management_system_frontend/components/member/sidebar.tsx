"use client"

import Link from "next/link"
import { usePathname } from "next/navigation"
import { useState } from "react"
import {
    LayoutDashboard,
    Dumbbell,
    CreditCard,
    Calendar,
    User,
    HelpCircle,
    ChevronLeft,
    ChevronRight,
} from "lucide-react"

interface SidebarProps {
    onClose?: () => void
}

const menuItems = [
    { title: "Overview", href: "/member-dashboard", icon: LayoutDashboard },
    { title: "My Classes", href: "/member-dashboard/member-class", icon: Calendar },
    { title: "Programs", href: "/member-dashboard/programs", icon: Dumbbell },
    { title: "Payments", href: "/member-dashboard/payments", icon: CreditCard },
    { title: "Profile", href: "/member-dashboard/profile", icon: User },
    { title: "Help", href: "/member-dashboard/help", icon: HelpCircle },
]

export default function MemberSidebar({ onClose }: SidebarProps) {
    const pathname = usePathname()
    const [isMinimized, setIsMinimized] = useState(false)

    return (
        <div className={`flex h-full flex-col bg-[#0a0a0a] border-r border-white/5 transition-all duration-300 ${isMinimized ? "w-16" : "w-64"}`}>
            <Link href="/" onClick={onClose} className="flex h-16 items-center gap-2 border-b border-white/5 px-4">
                <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-[#8B0000] shrink-0">
                    <Dumbbell className="h-4 w-4 text-white" />
                </div>
                {!isMinimized && (
                    <span className="font-black tracking-tighter text-white text-lg">
                        GYM<span className="text-[#8B0000]">FLOW</span>
                    </span>
                )}
            </Link>

            <nav className="flex-1 px-3 py-4 space-y-1">
                {menuItems.map((item) => {
                    const isActive = pathname === item.href
                    return (
                        <Link key={item.title} href={item.href} onClick={onClose}>
                            <div className={`flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-all duration-200 cursor-pointer ${isMinimized ? "justify-center px-0" : ""} ${isActive ? "bg-[#8B0000]/20 text-[#ef4444] font-medium border border-[#8B0000]/30" : "text-white/40 hover:text-white/80 hover:bg-white/5"}`}>
                                <item.icon className="h-4 w-4 shrink-0" />
                                {!isMinimized && <span>{item.title}</span>}
                            </div>
                        </Link>
                    )
                })}
            </nav>

            <div className="border-t border-white/5 p-3 flex justify-center">
                <button onClick={() => setIsMinimized(!isMinimized)}
                    className="text-white/30 hover:text-white/60 transition-colors p-1">
                    {isMinimized ? <ChevronRight className="h-4 w-4" /> : <ChevronLeft className="h-4 w-4" />}
                </button>
            </div>
        </div>
    )
}