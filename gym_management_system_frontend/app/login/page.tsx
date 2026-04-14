"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { getAuthToken, loginMember, registerMember } from "@/lib/auth";
import { ApiError } from "@/lib/api";
import { extractApiFieldErrors, validateRfidTagUniqueness } from "@/lib/rfid-api";

export default function MemberLoginPage() {
    const [tab, setTab] = useState<"login" | "signup">("login");
    const [email, setEmail] = useState("");
    const [password, setPassword] = useState("");
    const [name, setName] = useState("");
    const [phone, setPhone] = useState("");
    const [rfidTag, setRfidTag] = useState("");
    const [rfidTagError, setRfidTagError] = useState("");
    const [error, setError] = useState("");
    const [success, setSuccess] = useState("");
    const [isLoading, setIsLoading] = useState(false);
    const router = useRouter();
    const searchParams = useSearchParams();

    const selectedPlanParams = new URLSearchParams();
    for (const key of ["plan", "planName", "price", "period"]) {
        const value = searchParams.get(key);
        if (value) {
            selectedPlanParams.set(key, value);
        }
    }
    const dashboardHref = selectedPlanParams.toString()
        ? `/member-dashboard?${selectedPlanParams.toString()}`
        : "/member-dashboard";

    useEffect(() => {
        if (getAuthToken()) {
            router.replace(dashboardHref);
        }
    }, [dashboardHref, router]);

    const handleLogin = async (e: React.FormEvent) => {
        e.preventDefault();
        setError("");
        setSuccess("");
        setRfidTagError("");
        setIsLoading(true);

        try {
            await loginMember({ email, password });
            router.push(dashboardHref);
        } catch (error) {
            if (error instanceof ApiError || error instanceof Error) {
                setError(error.message);
            } else {
                setError("Unable to sign in right now. Please try again.");
            }
        } finally {
            setIsLoading(false);
        }
    };

    const handleSignup = async (e: React.FormEvent) => {
        e.preventDefault();
        setError("");
        setSuccess("");
        setRfidTagError("");
        setIsLoading(true);

        if (!name || !email || !phone || !password) {
            setError("Please fill in all fields.");
            setIsLoading(false);
            return;
        }

        try {
            if (rfidTag.trim()) {
                const validate = await validateRfidTagUniqueness({ rfidTag: rfidTag.trim() });
                if (!validate.unique) {
                    setRfidTagError(validate.fieldErrors.rfid_tag || validate.message || "RFID tag is already assigned.");
                    setError(validate.message || "RFID tag already exists.");
                    setIsLoading(false);
                    return;
                }
            }

            await registerMember({
                name,
                email,
                phone,
                password,
                ...(rfidTag.trim() ? { rfid_tag: rfidTag.trim() } : {}),
            });
            setSuccess("Account created! You can now sign in.");
            setName("");
            setEmail("");
            setPhone("");
            setPassword("");
            setRfidTag("");
            setTab("login");
        } catch (error) {
            const fieldErrors = extractApiFieldErrors(error);
            if (fieldErrors.rfid_tag) {
                setRfidTagError(fieldErrors.rfid_tag);
            }

            if (error instanceof ApiError || error instanceof Error) {
                setError(error.message);
            } else {
                setError("Unable to create account right now. Please try again.");
            }
        } finally {
            setIsLoading(false);
        }
    };

    return (
        <main className="bg-[#0a0a0a] min-h-screen flex items-center justify-center relative overflow-hidden">
            <div className="absolute left-0 top-0 bottom-0 w-1 bg-[#8B0000]"></div>
            <div className="relative z-10 w-full max-w-md px-6">
                <div className="mb-12 text-center">
                    <Link href="/">
                        <span className="text-3xl font-black tracking-tighter text-white">
                            GYM<span className="text-[#8B0000]">FLOW</span>
                        </span>
                    </Link>
                </div>

                <div className="mb-10">
                    <div className="flex items-center gap-3 mb-4">
                        <span className="h-px w-12 bg-[#8B0000]"></span>
                        <span className="text-[#8B0000] text-xs tracking-[0.3em] uppercase font-semibold">
                            Member Portal
                        </span>
                    </div>
                    <h1 className="text-5xl font-black tracking-tighter text-white leading-none">
                        {tab === "login" ? (
                            <>WELCOME<br /><span className="text-white/20">BACK.</span></>
                        ) : (
                            <>JOIN<br /><span className="text-white/20">US.</span></>
                        )}
                    </h1>
                </div>
                <div className="flex border border-white/10 mb-8">
                    <button onClick={() => { setTab("login"); setError(""); setSuccess(""); }}
                        className={`flex-1 py-3 text-xs tracking-widest uppercase font-bold transition-colors duration-200 ${tab === "login"
                                ? "bg-[#8B0000] text-white"
                                : "text-white/30 hover:text-white/60"
                            }`}>
                        Sign In
                    </button>
                    <button onClick={() => { setTab("signup"); setError(""); setSuccess(""); }}
                        className={`flex-1 py-3 text-xs tracking-widest uppercase font-bold transition-colors duration-200 ${tab === "signup"
                                ? "bg-[#8B0000] text-white"
                                : "text-white/30 hover:text-white/60"
                            }`}>
                        Sign Up
                    </button>
                </div>

                {error && (
                    <div className="mb-5 border border-[#8B0000]/50 bg-[#8B0000]/10 px-4 py-3 text-sm text-[#8B0000] tracking-wide">
                        {error}
                    </div>
                )}
                {success && (
                    <div className="mb-5 border border-green-800/50 bg-green-900/10 px-4 py-3 text-sm text-green-500 tracking-wide">
                        {success}
                    </div>
                )}

                {tab === "login" && (
                    <form onSubmit={handleLogin} className="flex flex-col gap-5">
                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">
                                Email
                            </label>
                            <input
                                type="email"
                                value={email}
                                onChange={(e) => setEmail(e.target.value)}
                                placeholder="member@gymflow.com"
                                required
                                disabled={isLoading}
                                className="bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200">
                            </input>
                        </div>
                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">
                                Password
                            </label>
                            <input
                                type="password"
                                value={password}
                                onChange={(e) => setPassword(e.target.value)}
                                placeholder="••••••••"
                                required
                                disabled={isLoading}
                                className="bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200">
                            </input>
                        </div>
                        <button
                            type="submit"
                            disabled={isLoading}
                            className="mt-2 px-8 py-4 bg-[#8B0000] text-white text-sm font-bold tracking-widest uppercase hover:bg-[#a00000] transition-colors duration-300 disabled:opacity-50 disabled:cursor-not-allowed">
                            {isLoading ? "Signing in..." : "Sign In"}
                        </button>
                    </form>
                )}

                {tab === "signup" && (
                    <form onSubmit={handleSignup} className="flex flex-col gap-5">
                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">
                                Full Name
                            </label>
                            <input
                                type="text"
                                value={name}
                                onChange={(e) => setName(e.target.value)}
                                placeholder="e.g. Dewansha Dongol"
                                required
                                disabled={isLoading}
                                className="bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200">
                            </input>
                        </div>
                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">
                                Email
                            </label>
                            <input
                                type="email"
                                value={email}
                                onChange={(e) => setEmail(e.target.value)}
                                placeholder="you@email.com"
                                required
                                disabled={isLoading}
                                className="bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200">
                            </input>
                        </div>
                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">
                                Phone
                            </label>
                            <input
                                type="tel"
                                value={phone}
                                onChange={(e) => setPhone(e.target.value)}
                                placeholder="98XXXXXXXX"
                                required
                                disabled={isLoading}
                                className="bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200">
                            </input>
                        </div>
                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">
                                RFID Tag
                            </label>
                            <input
                                type="text"
                                value={rfidTag}
                                onChange={(e) => {
                                    setRfidTag(e.target.value)
                                    if (rfidTagError) {
                                        setRfidTagError("")
                                    }
                                }}
                                placeholder="Optional RFID tag"
                                disabled={isLoading}
                                className="bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200">
                            </input>
                            {rfidTagError && <p className="text-xs text-red-300">{rfidTagError}</p>}
                        </div>
                        <div className="flex flex-col gap-2">
                            <label className="text-[10px] tracking-[0.25em] uppercase text-white/40 font-semibold">
                                Password
                            </label>
                            <input
                                type="password"
                                value={password}
                                onChange={(e) => setPassword(e.target.value)}
                                placeholder="••••••••"
                                required
                                disabled={isLoading}
                                className="bg-transparent border border-white/10 px-4 py-3 text-white text-sm placeholder:text-white/20 focus:outline-none focus:border-[#8B0000]/60 transition-colors duration-200">
                            </input>
                        </div>
                        <button
                            type="submit"
                            disabled={isLoading}
                            className="mt-2 px-8 py-4 bg-[#8B0000] text-white text-sm font-bold tracking-widest uppercase hover:bg-[#a00000] transition-colors duration-300 disabled:opacity-50 disabled:cursor-not-allowed">
                            {isLoading ? "Creating account..." : "Create Account"}
                        </button>
                    </form>
                )}

                <div className="mt-8 text-center">
                    <Link href="/" className="text-xs text-white/20 tracking-widest uppercase hover:text-white/40 transition-colors duration-200">
                        ← Back to site
                    </Link>
                </div>

            </div>
        </main>
    );
}