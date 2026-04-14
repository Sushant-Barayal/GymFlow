import Image from "next/image";
import { getTestimonials } from "@/lib/public-api";

export default async function Testimonials() {
	const testimonials = await getTestimonials();

	return (
		<section className="relative bg-[#080808] overflow-hidden">

			<div className="absolute inset-0">
				<Image
					src="/barbell.jpg"
					alt="GymFlow atmosphere"
					fill
					className="object-cover object-center">
				</Image>
				<div className="absolute inset-0 bg-[#080808]/80"></div>
				<div className="absolute inset-0 bg-gradient-to-t from-[#080808] via-[#080808]/60 to-[#080808]/90"></div>
			</div>

			<div className="absolute left-0 top-0 bottom-0 w-1 bg-[#8B0000]"></div>

			<div className="relative z-10 max-w-7xl mx-auto px-6 py-32">
				<div className="mb-20">
					<div className="flex items-center gap-3 mb-4">
						<span className="h-px w-12 bg-[#8B0000]"></span>
						<span className="text-[#8B0000] text-xs tracking-[0.3em] uppercase font-semibold">
							Real Results
						</span>
					</div>
					<h2 className="text-5xl md:text-6xl font-black tracking-tighter text-white leading-tight">
						THEIR
						<br />
						<span className="text-white/20">STORIES.</span>
					</h2>
				</div>

				<div className="grid md:grid-cols-3 gap-px bg-white/5">
					{testimonials.map((t, i) => (
						<div key={i} className="bg-transparent backdrop-blur-sm p-10 flex flex-col justify-between group hover:bg-[#0f0f0f]/5 transition-colors duration-300">
							<div>
								<span className="text-5xl text-[#8B0000] font-black leading-none mb-6 block">
									&ldquo;
								</span>
								<p className="text-white/70 leading-relaxed text-[15px] mb-10 italic font-light">
									{t.quote}
								</p>
							</div>

							<div className="flex items-center gap-4 pt-6 border-t border-white/5">
								<div className="w-10 h-10 rounded-full bg-[#8B0000]/40 border border-[#8B0000]/40 flex items-center justify-center text-[#8B0000] text-xs font-black tracking-wider">
									{t.initials}
								</div>
								<div>
									<p className="text-white text-sm font-semibold">{t.name}</p>
									<p className="text-white/30 text-xs tracking-wide">
										{t.role}
									</p>
								</div>
								<span className="ml-auto text-[10px] tracking-widest uppercase font-bold text-[#8B0000]/90 border border-[#8B0000]/80 px-2 py-1 hidden lg:block">
									{t.program}
								</span>
							</div>
						</div>
					))}
				</div>
			</div>
		</section>
	);
}
