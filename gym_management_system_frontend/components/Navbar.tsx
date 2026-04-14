"use client";
import { useState, useEffect } from "react";
import Link from "next/link";
import { getAuthToken, getStoredUser, AuthUser } from "@/lib/auth";

export default function Navbar() {
	const [scrolled, setScrolled] = useState(false);
	const [menuOpen, setMenuOpen] = useState(false);
	const [user, setUser] = useState<AuthUser | null>(null);
	const accountLabel = user?.email?.trim() || user?.name || "Account";

	useEffect(() => {
		const handleScroll = () => setScrolled(window.scrollY > 20);
		window.addEventListener("scroll", handleScroll);
		
		const token = getAuthToken();
		if (token) {
			setUser(getStoredUser());
		}

		return () => window.removeEventListener("scroll", handleScroll);
	}, []);

	return (
		<nav
			className={`fixed top-0 left-0 right-0 z-50 transition-all duration-500 ${scrolled
					? "bg-[#0a0a0a]/95 backdrop-blur-md border-b border-[#8B0000]/30 py-3"
					: "bg-transparent py-6"}`}>
			<div className="max-w-7xl mx-auto px-6 flex items-center justify-between">
				{/* Logo eta*/}
				<Link href="/" className="group flex items-center gap-2">
					<span className="text-2xl font-black tracking-tighter text-white font-[family-name:var(--font-display)]">
						GYM<span className="text-[#8B0000]">FLOW</span>
					</span>
				</Link>

				{/* Desktop ko Navbar */}
				<div className="hidden md:flex items-center gap-10">
					{[
						{ label: "Programs", href: "/program" },
						{ label: "Trainers", href: "/trainers" },
						{ label: "Pricing", href: "/pricing" },
					].map((item) => (
						<Link
							key={item.label}
							href={item.href}
							className="text-sm tracking-widest uppercase text-white/60 hover:text-white transition-colors duration-300 font-medium">
							{item.label}
						</Link>
					))}
				</div>

				{/* buttn */}
				<div className="hidden md:flex items-center gap-4">
					{user ? (
						<Link
							href="/member-dashboard"
							className="relative px-6 py-2.5 text-sm font-semibold tracking-wide text-white bg-[#8B0000] hover:bg-[#a00000] transition-colors duration-300 overflow-hidden group">
							<span className="relative z-10">{accountLabel}</span>
						</Link>
					) : (
						<>
							<Link href="/login" className="text-sm text-white/60 hover:text-white transition-colors tracking-wide">
								Sign in
							</Link>
							<Link href="/pricing" className="relative px-6 py-2.5 text-sm font-semibold tracking-widest uppercase text-white bg-[#8B0000] hover:bg-[#a00000] transition-colors duration-300 overflow-hidden group">
								<span className="relative z-10">Join Now</span>
							</Link>
						</>
					)}
				</div>

				{/* Mobile toggle ver */}
				<button onClick={() => setMenuOpen(!menuOpen)} className="md:hidden text-white p-2">
					<div className="w-6 flex flex-col gap-1.5">
						<span
							className={`block h-px bg-white transition-all duration-300 ${menuOpen ? "rotate-45 translate-y-2" : ""}`}>
						</span>
						<span
							className={`block h-px bg-white transition-all duration-300 ${menuOpen ? "opacity-0" : ""}`}>
						</span>
						<span
							className={`block h-px bg-white transition-all duration-300 ${menuOpen ? "-rotate-45 -translate-y-2" : ""}`}>
						</span>
					</div>
				</button>
			</div>

			{/* Mobile ver navbar */}
			{menuOpen && (
				<div className="md:hidden bg-[#0a0a0a] border-t border-[#8B0000]/20 px-6 py-6 flex flex-col gap-6">
					{["Programs", "Trainers", "Pricing"].map((item) => (
						<Link
							key={item}
							href={item === "Programs" ? "#programs" : `/${item.toLowerCase()}`}
							className="text-white/70 text-sm tracking-widest uppercase hover:text-white"
							onClick={() => setMenuOpen(false)}>
							{item}
						</Link>
					))}
					{user ? (
						<Link
							href="/member-dashboard"
							className="mt-2 text-center px-6 py-3 text-sm font-semibold tracking-wide text-white bg-[#8B0000]"
							onClick={() => setMenuOpen(false)}>
							{accountLabel}
						</Link>
					) : (
						<Link
							href="/login"
							className="mt-2 text-center px-6 py-3 text-sm font-semibold tracking-widest uppercase text-white bg-[#8B0000]"
							onClick={() => setMenuOpen(false)}>
							Join Now
						</Link>
					)}
				</div>
			)}
		</nav>
	);
}
