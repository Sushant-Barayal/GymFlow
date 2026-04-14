import { getStats } from "@/lib/public-api";

export default async function Stats() {
	const stats = await getStats();

	return (
		<section className="bg-[#0a0a0a] relative overflow-hidden">

			<div className="h-px bg-gradient-to-r from-transparent via-[#8B0000]/50 to-transparent"></div>

			<div className="max-w-7xl mx-auto px-6 py-28">

				<div className="flex items-center gap-3 mb-20 justify-center">
					<span className="h-px w-12 bg-[#8B0000]" />
					<span className="text-[#8B0000] text-xs tracking-[0.3em] uppercase font-semibold">
						By The Numbers
					</span>
					<span className="h-px w-12 bg-[#8B0000]"></span>
				</div>

				<div className="grid grid-cols-2 lg:grid-cols-4 gap-px bg-white/5">
					{stats.map((stat, i) => (
						<div key={i}
							className="bg-[#0a0a0a] px-8 py-12 text-center group hover:bg-[#111] transition-colors duration-300">
							<div className="text-5xl md:text-6xl font-black text-white tracking-tighter mb-2 group-hover:text-[#8B0000] transition-colors duration-500">
								{stat.number}
							</div>
							<div className="text-white text-sm font-semibold tracking-widest uppercase mb-2">
								{stat.label}
							</div>
							<div className="text-white/25 text-xs tracking-wide">
								{stat.sub}
							</div>
						</div>
					))}
				</div>


				<div className="mt-px bg-[#8B0000] px-8 py-8 flex flex-col md:flex-row items-center justify-between gap-6">
					<div>
						<p className="text-white font-black text-xl tracking-tight">
							Ready to become a number?
						</p>
						<p className="text-white/70 text-sm mt-1">
							Join thousands already training at GymFlow.
						</p>
					</div>
					<a href="/pricing" className="shrink-0 px-8 py-3 bg-white text-[#8B0000] text-sm font-black tracking-widest uppercase hover:bg-white/90 transition-colors duration-200">
						View Membership Plans →
					</a>
				</div>
			</div>
			<div className="h-px bg-gradient-to-r from-transparent via-[#8B0000]/50 to-transparent" />
		</section>
	);
}
