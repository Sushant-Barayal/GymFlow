import Link from "next/link";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { getPrograms } from "@/lib/public-api";

export default async function ProgramsPage() {
const programs = await getPrograms();

return (
<main className="bg-[#0a0a0a] min-h-screen">
<Navbar />
<section className="relative pt-40 pb-24 overflow-hidden">
<div className="absolute left-0 top-0 bottom-0 w-1 bg-[#8B0000]"></div>
<div className="max-w-7xl mx-auto px-6">
<div className="flex items-center gap-3 mb-6">
<span className="h-px w-12 bg-[#8B0000]"></span>
<span className="text-[#8B0000] text-xs tracking-[0.3em] uppercase font-semibold">
What We Offer
</span>
</div>
<h1 className="text-6xl md:text-7xl xl:text-8xl font-black leading-[0.9] tracking-tighter text-white mb-6">
OUR
<br />
<span className="text-white/20">PROGRAMS.</span>
</h1>
<p className="text-white/50 text-lg leading-relaxed max-w-md font-light">
Train with real programs pulled directly from the GymFlow backend.
</p>
</div>
</section>

<section className="max-w-7xl mx-auto px-6 pb-24">
<div className="flex flex-col divide-y divide-white/5">
{programs.map((program, index) => (
<div key={program.id} className="group flex flex-row items-start gap-6 py-10 hover:bg-white/[0.02] px-4 -mx-4 transition-colors duration-300">
<span className="text-5xl font-black text-white/10 group-hover:text-[#8B0000]/20 transition-colors duration-500 shrink-0 w-16">
{String(index + 1).padStart(2, "0")}
</span>

<div className="flex-1">
<div className="flex flex-wrap items-center gap-3 mb-2">
<h3 className="text-2xl font-black text-white tracking-tight group-hover:text-[#8B0000] transition-colors duration-300">
{program.title}
</h3>
<span className="text-[10px] tracking-[0.25em] uppercase px-3 py-1 border border-[#8B0000]/30 text-[#8B0000] font-semibold">
{program.intensity}
</span>
</div>

<p className="text-white/40 text-sm leading-relaxed max-w-xl mb-4">
{program.description}
</p>

{program.tags.length > 0 && (
<div className="flex flex-wrap gap-2 mb-5">
{program.tags.map((tag) => (
<span key={`${program.id}-${tag}`} className="text-[10px] tracking-widest uppercase text-white/30 bg-white/5 px-2 py-1">
{tag}
</span>
))}
</div>
)}

<div className="flex flex-wrap gap-6 text-xs">
<div>
<span className="text-[#8B0000]/100 uppercase text-bold tracking-widest text-[10px]">Trainer</span>
<p className="text-white/80 mt-0.5">{program.trainer || "GymFlow Team"}</p>
</div>
<div>
<span className="text-[#8B0000]/100 uppercase text-bold tracking-widest text-[10px]">Schedule</span>
<p className="text-white/80 mt-0.5">{program.schedule || "Flexible"}</p>
</div>
<div>
<span className="text-[#8B0000]/100 uppercase text-bold tracking-widest text-[10px]">Duration</span>
<p className="text-white/80 mt-0.5">{program.duration || "Varies"}</p>
</div>
</div>
</div>
</div>
))}
</div>
</section>

<section className="max-w-7xl mx-auto px-6 pb-32">
<div className="bg-[#8B0000] px-10 py-12 flex flex-col md:flex-row items-center justify-between gap-6">
<div>
<p className="text-white font-black text-2xl tracking-tight">Ready to get started?</p>
<p className="text-white/70 text-sm mt-1">Pick a program and join GymFlow today. No excuses.</p>
</div>
<Link href="/pricing" className="shrink-0 px-8 py-4 bg-white text-[#8B0000] text-sm font-black tracking-widest uppercase hover:bg-white/90 transition-colors duration-200">
View Membership Plans →
</Link>
</div>
</section>

<Footer />
</main>
);
}
