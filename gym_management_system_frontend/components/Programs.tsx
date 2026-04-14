import Image from "next/image";
import { getPrograms } from "@/lib/public-api";

export default async function Programs() {
	const programs = (await getPrograms()).slice(0, 6);

	return (
		<section id="programs" className="bg-[#0a0a0a]">
			<div className="relative h-[60vh] min-h-[400px] overflow-hidden">
				<Image
					src="/gym.jpg"
					alt="GymFlow Training"
					fill
					className="object-cover object-center"
					priority>
				</Image>

				<div className="absolute inset-0 bg-[#0a0a0a]/60"></div>
				<div className="absolute inset-0 bg-gradient-to-b from-[#0a0a0a]/30 via-transparent to-[#0a0a0a]"></div>
				<div className="absolute inset-0 bg-gradient-to-r from-[#0a0a0a]/80 via-transparent to-transparent"></div>

				<div className="absolute left-0 top-0 bottom-0 w-1 bg-[#8B0000]"></div>
				<div className="absolute inset-0 flex flex-col justify-end max-w-7xl mx-auto px-6 pb-16">
					<div className="flex items-center gap-3 mb-4">
						<span className="h-px w-12 bg-[#8B0000]"></span>
						<span className="text-[#8B0000] text-xs tracking-[0.3em] uppercase font-semibold">
							What We Offer
						</span>
					</div>
					<h2 className="text-6xl md:text-7xl font-black tracking-tighter text-white leading-tight">
						ELITE
						<br />
						<span className="text-white/20">PROGRAMS</span>
					</h2>
					<p className="text-white/50 max-w-sm leading-relaxed text-sm mt-4">
						Six expertly designed programs, each targeting a different path to peak performance. Find yours.
					</p>
				</div>
			</div>

			<div className="max-w-7xl mx-auto px-6 py-20">
				<div className="grid md:grid-cols-2 lg:grid-cols-3 gap-px bg-white/5">
					{programs.map((program, index) => (
						<div key={program.id}
							className="group bg-[#0a0a0a] p-8 hover:bg-[#111111] transition-colors duration-300 cursor-pointer relative overflow-hidden">
							<span className="absolute top-6 right-8 text-6xl font-black text-white/5 group-hover:text-[#8B0000]/10 transition-colors duration-500 leading-none">
								{String(index + 1).padStart(2, "0")}
							</span>

							<span className="inline-block mb-6 text-[10px] tracking-[0.25em] uppercase px-3 py-1 border border-[#8B0000]/30 text-[#8B0000] font-semibold">
								{program.intensity}
							</span>

							<h3 className="text-xl font-black text-white tracking-tight mb-3 group-hover:text-[#8B0000] transition-colors duration-300">
								{program.title}
							</h3>

							<p className="text-white/40 text-sm leading-relaxed mb-6">
								{program.description}
							</p>

							{program.tags.length > 0 && (
								<div className="mt-6 flex flex-wrap gap-2 text-[10px] tracking-widest uppercase text-white/30">
									{program.tags.slice(0, 3).map((tag) => (
										<span key={tag} className="bg-white/5 px-2 py-1">
											{tag}
										</span>
									))}
								</div>
							)}
						</div>
					))}
				</div>
			</div>
		</section>
	);
}
