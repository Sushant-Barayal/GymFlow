import Link from "next/link";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { getTrainers } from "@/lib/public-api";

export default async function TrainersPage() {
	const trainers = await getTrainers();

	return (
		<main className="bg-[#0a0a0a] min-h-screen">
			<Navbar />

			<section className="relative pt-40 pb-24 overflow-hidden">
				<div className="absolute left-0 top-0 bottom-0 w-1 bg-[#8B0000]"></div>
				<div className="max-w-7xl mx-auto px-6">
					<div className="flex items-center gap-3 mb-6">
						<span className="h-px w-12 bg-[#8B0000]"></span>
						<span className="text-[#8B0000] text-xs tracking-[0.3em] uppercase font-semibold">
							Meet The Team
						</span>
					</div>
					<h1 className="text-6xl md:text-7xl xl:text-8xl font-black leading-[0.9] tracking-tighter text-white mb-6">
						OUR
						<br />
						<span className="text-white/20">TRAINERS.</span>
					</h1>
					<p className="text-white/50 text-lg leading-relaxed max-w-xl font-light">
						Certified coaches, now loaded directly from your backend so trainer profiles stay current.
					</p>
				</div>
			</section>

			<section className="max-w-7xl mx-auto px-6 pb-24">
				<div className="grid md:grid-cols-2 xl:grid-cols-3 gap-px bg-white/5">
					{trainers.map((trainer) => (
						<article key={trainer.id} className="bg-[#0a0a0a] p-8 hover:bg-white/[0.02] transition-colors duration-300">
							<div className="flex items-start justify-between gap-4 mb-6">
								<div>
									<p className="text-xs tracking-[0.2em] uppercase text-[#8B0000] font-semibold mb-2">
										{trainer.role}
									</p>
									<h2 className="text-2xl font-black tracking-tight text-white">
										{trainer.name}
									</h2>
								</div>
								<div className="w-14 h-14 rounded-full border border-[#8B0000]/40 flex items-center justify-center text-[#8B0000] font-black tracking-wider shrink-0">
									{trainer.initials}
								</div>
							</div>

							<p className="text-sm text-white/45 leading-relaxed mb-6 min-h-[72px]">
								{trainer.bio}
							</p>

							{trainer.specialties.length > 0 && (
								<div className="flex flex-wrap gap-2 mb-6">
									{trainer.specialties.map((specialty) => (
										<span
											key={`${trainer.id}-${specialty}`}
											className="text-[10px] tracking-widest uppercase text-white/35 bg-white/5 px-2 py-1"
										>
											{specialty}
										</span>
									))}
								</div>
							)}

							<div className="flex items-center justify-between text-xs">
								<div>
									<p className="text-white/30 uppercase tracking-widest text-[10px]">Experience</p>
									<p className="text-white/80 mt-0.5">{trainer.experience}</p>
								</div>
								<div className="text-right">
									<p className="text-white/30 uppercase tracking-widest text-[10px]">Rating</p>
									<p className="text-[#8B0000] font-bold mt-0.5">{trainer.rating} / 5</p>
								</div>
							</div>
						</article>
					))}
				</div>
			</section>

			<section className="max-w-7xl mx-auto px-6 pb-32">
				<div className="bg-[#8B0000] px-10 py-12 flex flex-col md:flex-row items-center justify-between gap-6">
					<div>
						<p className="text-white font-black text-2xl tracking-tight">Train with GymFlow experts</p>
						<p className="text-white/70 text-sm mt-1">Pick your plan and book sessions with your preferred coach.</p>
					</div>
					<div className="flex items-center gap-3">
						<Link
							href="/pricing"
							className="shrink-0 px-8 py-4 bg-white text-[#8B0000] text-sm font-black tracking-widest uppercase hover:bg-white/90 transition-colors duration-200"
						>
							View Plans
						</Link>
						<Link
							href="/login"
							className="shrink-0 px-8 py-4 border border-white/50 text-white text-sm font-black tracking-widest uppercase hover:bg-white/10 transition-colors duration-200"
						>
							Join Now
						</Link>
					</div>
				</div>
			</section>

			<Footer />
		</main>
	);
}