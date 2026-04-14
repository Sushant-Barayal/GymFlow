"use client";
import { useEffect, useRef } from "react";
import Link from "next/link";

export default function Hero() {
	const headingRef = useRef<HTMLHeadingElement>(null);

	useEffect(() => {
		const el = headingRef.current;
		if (!el) return;
		el.style.opacity = "0";
		el.style.transform = "translateY(40px)";
		setTimeout(() => {
			el.style.transition = "opacity 1s ease, transform 1s ease";
			el.style.opacity = "1";
			el.style.transform = "translateY(0)";
		}, 100);
	}, []);

	return (
		<section className="relative min-h-screen flex items-center justify-center overflow-hidden bg-[#0a0a0a]">

			<div className="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[800px] h-[800px] rounded-full bg-[#8B0000]/10 blur-[120px] pointer-events-none"></div>
			<div className="relative z-10 max-w-7xl mx-auto py-32 px-6 grid md:grid-cols-2 gap-16 items-center">
				<div>
					<h1
						ref={headingRef}
						className="text-6xl md:text-7xl xl:text-8xl font-black leading-[0.9] tracking-tighter text-white mb-8">
						FORGE
						<br />
						YOUR
						<br />
						<span className="text-[#8B0000]">LEGACY.</span>
					</h1>
					<p className="text-white/50 text-lg leading-relaxed max-w-md mb-10 font-light">
						Where discipline meets excellence. GymFlow is built for those who refuse to settle.
					</p>

					<div className="flex flex-wrap gap-4">
						<Link href="/pricing" className="px-8 py-4 bg-[#8B0000] text-white text-sm font-bold tracking-widest uppercase hover:bg-[#a00000] transition-colors duration-300">
							Start Today
						</Link>
						<Link href="#programs" className="px-8 py-4 border border-white/20 text-white text-sm font-bold tracking-widest uppercase hover:border-white/50 transition-colors duration-300">
				
							Explore Programs
						</Link>
					</div>
				</div>

				<div className="flex flex-col gap-px">
					{[
						{ number: "5+", label: "Years of Excellence" },
						{ number: "10+", label: "Expert Coaches" },
						{ number: "300+", label: "Active Members" },
						{ number: "2", label: "Premium Locations" },
					].map((stat) => (
						<div
							key={stat.label}
							className="group flex items-center justify-between px-8 py-6 border border-white/5 hover:border-[#8B0000]/40 hover:bg-white/[0.02] transition-all duration-300 cursor-default">
							<span className="text-4xl font-black text-white tracking-tighter">
								{stat.number}
							</span>
							<span className="text-white/40 text-sm tracking-widest uppercase group-hover:text-white/60 transition-colors">
								{stat.label}
							</span>
						</div>
					))}
				</div>
			</div>
		</section>
	);
}
