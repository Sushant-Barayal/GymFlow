"use client"

import { useCallback, useEffect, useState } from "react"
import { useRouter } from "next/navigation"
import { AlertCircle } from "lucide-react"
import { ApiError } from "@/lib/api"
import { clearAuthToken, getAuthToken } from "@/lib/auth"
import { extractApiFieldErrors, validateRfidTagUniqueness } from "@/lib/rfid-api"
import {
    fetchMemberProfile,
    updateMemberProfile,
    updateMemberSettings,
    type MemberProfile,
} from "@/lib/member-api"

export default function MemberProfilePage() {
    const [profile, setProfile] = useState<MemberProfile | null>(null)
    const [name, setName] = useState("")
    const [phone, setPhone] = useState("")
    const [rfidTag, setRfidTag] = useState("")
    const [rfidTagError, setRfidTagError] = useState("")
    const [theme, setTheme] = useState("dark")
    const [notifications, setNotifications] = useState(true)
    const [isLoading, setIsLoading] = useState(true)
    const [isSavingProfile, setIsSavingProfile] = useState(false)
    const [isSavingSettings, setIsSavingSettings] = useState(false)
    const [error, setError] = useState("")
    const [success, setSuccess] = useState("")
    const router = useRouter()

    const loadProfile = useCallback(async () => {
        const token = getAuthToken()
        if (!token) {
            router.replace("/login")
            return
        }

        setError("")
        setIsLoading(true)

        try {
            const data = await fetchMemberProfile(token)
            setProfile(data)
            setName(data.name)
            setPhone(data.phone)
            setRfidTag(data.rfidTag)
            setTheme(typeof data.settings.theme === "string" ? data.settings.theme : "dark")
            setNotifications(typeof data.settings.notifications === "boolean" ? data.settings.notifications : true)
        } catch (err) {
            if (err instanceof ApiError && err.status === 401) {
                clearAuthToken()
                router.replace("/login")
                return
            }

            if (err instanceof Error) {
                setError(err.message)
            } else {
                setError("Unable to load profile.")
            }
        } finally {
            setIsLoading(false)
        }
    }, [router])

    useEffect(() => {
        void loadProfile()
    }, [loadProfile])

    const handleSaveProfile = async (event: React.FormEvent) => {
        event.preventDefault()

        const token = getAuthToken()
        if (!token) {
            router.replace("/login")
            return
        }

        setError("")
        setSuccess("")
        setRfidTagError("")
        setIsSavingProfile(true)

        try {
            if (rfidTag.trim()) {
                const validate = await validateRfidTagUniqueness({
                    rfidTag: rfidTag.trim(),
                    token,
                    ignoreMemberId: profile?.id,
                })

                if (!validate.unique) {
                    setRfidTagError(validate.fieldErrors.rfid_tag || validate.message || "RFID tag is already assigned.")
                    setError(validate.message || "RFID tag already exists.")
                    return
                }
            }

            const updated = await updateMemberProfile(token, {
                name,
                phone,
                rfid_tag: rfidTag.trim() || undefined,
            })
            setProfile(updated)
            setRfidTag(updated.rfidTag)
            setSuccess("Profile updated successfully.")
        } catch (err) {
            if (err instanceof ApiError && err.status === 401) {
                clearAuthToken()
                router.replace("/login")
                return
            }

            const fieldErrors = extractApiFieldErrors(err)
            if (fieldErrors.rfid_tag) {
                setRfidTagError(fieldErrors.rfid_tag)
            }

            if (err instanceof Error) {
                setError(err.message)
            } else {
                setError("Could not update profile.")
            }
        } finally {
            setIsSavingProfile(false)
        }
    }

    const handleSaveSettings = async (event: React.FormEvent) => {
        event.preventDefault()

        const token = getAuthToken()
        if (!token) {
            router.replace("/login")
            return
        }

        setError("")
        setSuccess("")
        setIsSavingSettings(true)

        try {
            const mergedSettings = {
                ...(profile?.settings ?? {}),
                theme,
                notifications,
            }

            const settings = await updateMemberSettings(token, mergedSettings)
            setProfile((prev) => prev ? { ...prev, settings } : prev)
            setSuccess("Settings updated successfully.")
        } catch (err) {
            if (err instanceof ApiError && err.status === 401) {
                clearAuthToken()
                router.replace("/login")
                return
            }

            if (err instanceof Error) {
                setError(err.message)
            } else {
                setError("Could not update settings.")
            }
        } finally {
            setIsSavingSettings(false)
        }
    }

    return (
        <div className="space-y-8 py-2">
            <div>
                <h1 className="text-3xl font-black tracking-tight text-white">Profile</h1>
                <p className="text-white/40 text-base mt-1">Manage your personal information and preferences.</p>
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
                    Loading profile...
                </div>
            ) : (
                <div className="grid gap-5 lg:grid-cols-2">
                    <form id="profile-section" onSubmit={handleSaveProfile} className="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-4">
                        <h2 className="text-lg font-bold text-white">Basic Information</h2>

                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">Name</label>
                            <input
                                value={name}
                                onChange={(e) => setName(e.target.value)}
                                className="bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl"
                                required
                            />
                        </div>

                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">Email</label>
                            <input
                                value={profile?.email || ""}
                                disabled
                                className="bg-white/5 border border-white/10 px-4 py-3 text-white/40 text-sm rounded-xl"
                            />
                        </div>

                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">Phone</label>
                            <input
                                value={phone}
                                onChange={(e) => setPhone(e.target.value)}
                                className="bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl"
                            />
                        </div>

                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">RFID Tag</label>
                            <input
                                value={rfidTag}
                                onChange={(e) => {
                                    setRfidTag(e.target.value)
                                    if (rfidTagError) {
                                        setRfidTagError("")
                                    }
                                }}
                                placeholder="Optional RFID tag"
                                className="bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl"
                            />
                            {rfidTagError && <p className="text-xs text-red-300">{rfidTagError}</p>}
                        </div>

                        <button
                            type="submit"
                            disabled={isSavingProfile}
                            className="w-full py-3 bg-[#8B0000] hover:bg-[#a00000] text-white text-sm font-bold tracking-widest uppercase rounded-xl transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                            {isSavingProfile ? "Saving..." : "Save Profile"}
                        </button>
                    </form>

                    <form id="settings-section" onSubmit={handleSaveSettings} className="bg-white/5 border border-white/10 rounded-2xl p-6 space-y-4">
                        <h2 className="text-lg font-bold text-white">Settings</h2>

                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">Theme</label>
                            <select
                                value={theme}
                                onChange={(e) => setTheme(e.target.value)}
                                className="bg-[#0a0a0a] border border-white/10 px-4 py-3 text-white text-sm focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200 rounded-xl">
                                <option value="dark">Dark</option>
                                <option value="light">Light</option>
                                <option value="system">System</option>
                            </select>
                        </div>

                        <label className="flex items-center justify-between p-3 border border-white/10 rounded-xl">
                            <div>
                                <p className="text-white text-sm font-semibold">Notifications</p>
                                <p className="text-white/40 text-xs mt-1">Receive updates about classes and billing.</p>
                            </div>
                            <input
                                type="checkbox"
                                checked={notifications}
                                onChange={(e) => setNotifications(e.target.checked)}
                                className="h-4 w-4 accent-[#8B0000]"
                            />
                        </label>

                        <button
                            type="submit"
                            disabled={isSavingSettings}
                            className="w-full py-3 border border-white/20 text-white hover:border-[#8B0000] hover:text-[#ef4444] text-sm font-bold tracking-widest uppercase rounded-xl transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                            {isSavingSettings ? "Saving..." : "Save Settings"}
                        </button>
                    </form>
                </div>
            )}
        </div>
    )
}
