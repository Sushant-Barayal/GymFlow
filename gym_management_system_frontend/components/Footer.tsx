import Link from "next/link";

export default function Footer() {
	return (
		<footer className="bg-[#060606] pt-20 pb-10">
			<div className="max-w-7xl mx-auto px-6">
				<div className="grid md:grid-cols-4 gap-12 mb-16">
					<div className="md:col-span-2">
						<Link href="/">
							<span className="text-3xl font-black tracking-tighter text-white">
								GYM<span className="text-[#8B0000]">FLOW</span>
							</span>
						</Link>
						<p className="text-white/30 text-sm leading-relaxed mt-4 max-w-xs">
							Where discipline meets excellence. Premium fitness for those who demand more from themselves.
						</p>
						<div className="flex gap-4 mt-6">
							{["IG", "TW", "YT", "FB"].map((s) => (
								<a
									key={s}
									href="#"
									className="w-9 h-9 border border-white/10 flex items-center justify-center text-white/30 text-xs font-bold hover:border-[#8B0000]/50 hover:text-[#8B0000] transition-all duration-300">
									{s}
								</a>
							))}
						</div>
					</div>

					<div>
						<p className="text-white text-xs tracking-[0.2em] uppercase font-semibold mb-6">
							Navigate
						</p>
						<div className="flex flex-col gap-3">
							{["Programs", "Trainers", "Pricing", "About Us", "Contact"].map(
								(item) => (
									<Link
										key={item}
										href={`/${item.toLowerCase().replace(" ", "-")}`}
										className="text-white/40 text-sm hover:text-white transition-colors duration-200">
										{item}
									</Link>
								)
							)}
						</div>
					</div>

					<div>
						<p className="text-white text-xs tracking-[0.2em] uppercase font-semibold mb-6">
							Visit Us
						</p>
						<div className="flex flex-col gap-3 text-sm text-white/40">
							<p>123 ABC Galli</p>
							<p>Fitness District, KTM</p>
							<p className="mt-2">Open Daily</p>
							<p>5:00 AM – 11:00 PM</p>
							<a
								href="mailto:hello@gymflow.com"
								className="mt-2 text-[#8B0000] hover:text-[#a00000] transition-colors">
								hello@gymflow.com
							</a>
						</div>
					</div>
				</div>

				<div className="border-t border-white/5 pt-8 flex flex-col md:flex-row items-center justify-between gap-4 text-xs text-white/20 tracking-wide">
					<p>© 2026 GymFlow. All rights reserved.</p>
					<div className="flex gap-6">
						<a href="#" className="hover:text-white/40 transition-colors">
							Privacy Policy
						</a>
						<a href="#" className="hover:text-white/40 transition-colors">
							Terms of Service
						</a>
					</div>
				</div>
			</div>
		</footer>
	);
}
