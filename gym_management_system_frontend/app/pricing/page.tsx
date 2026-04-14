import Image from "next/image";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { getFaqs, getPricingPlans, type PricingPlan } from "@/lib/public-api";

export default async function PricingPage() {
const [plans, faqs] = await Promise.all([getPricingPlans(), getFaqs()]);

const planLoginHref = (plan: PricingPlan) => {
const numericPrice = plan.price.replace(/[^0-9.]/g, "");
const query = new URLSearchParams({
plan: plan.id,
planName: plan.name,
price: numericPrice || plan.price,
period: plan.period,
});

return `/login?${query.toString()}`;
};

return (
<main className="bg-[#0a0a0a] min-h-screen">
<Navbar />
<section className="pt-40 pb-20 max-w-7xl mx-auto px-6">
<div className="flex items-center gap-3 mb-4">
<span className="h-px w-12 bg-[#8B0000]"></span>
<span className="text-[#8B0000] text-xs tracking-[0.3em] uppercase font-semibold">
Membership Plans
</span>
</div>
<div className="flex flex-col md:flex-row md:items-end justify-between gap-6">
<h1 className="text-6xl md:text-7xl font-black tracking-tighter text-white leading-tight">
SIMPLE.
<br />
<span className="text-white/20">TRANSPARENT.</span>
</h1>
<p className="text-white/40 max-w-sm text-sm leading-relaxed">
No hidden fees. No confusing tiers. Live plans are now loaded from your Laravel backend.
</p>
</div>
</section>

<section className="max-w-7xl mx-auto px-6 pb-24">
<div className="grid lg:grid-cols-5 gap-px bg-white/5">
<div className="lg:col-span-2 relative min-h-[500px] overflow-hidden">
<Image src="/dumbell.jpg" alt="GymFlow Equipment" fill className="object-cover object-center" />
<div className="absolute inset-0 bg-gradient-to-r from-transparent to-[#0a0a0a]/60"></div>
<div className="absolute inset-0 bg-[#0a0a0a]/30"></div>
<div className="absolute left-0 top-0 bottom-0 w-1 bg-[#8B0000]"></div>
</div>

<div className="lg:col-span-3 grid md:grid-cols-3 gap-px bg-white/5">
{plans.map((plan) => (
<div key={plan.id}
className={`relative flex flex-col p-8 ${plan.highlight
? "bg-[#8B0000]/10 border border-[#8B0000]/40"
: "bg-[#0a0a0a]"}`}>
{plan.badge && (
<span className="inline-block mb-4 text-[10px] tracking-[0.2em] uppercase px-3 py-1 bg-[#8B0000] text-white font-semibold w-fit">
{plan.badge}
</span>
)}

<h3 className="text-lg font-black text-white tracking-tight mb-1">
{plan.name}
</h3>
<p className="text-white/30 text-xs mb-6">{plan.description}</p>

<div className="mb-8">
<div className="flex items-baseline gap-1">
<span className="text-white/40 text-sm">Rs.</span>
<span className="text-4xl font-black text-white tracking-tighter">
{plan.price}
</span>
</div>
<span className="text-white/30 text-xs tracking-wide">
{plan.period}
</span>
</div>

<div className="flex flex-col gap-3 mb-8 flex-1">
{(plan.features.length > 0 ? plan.features : [{ text: "Full gym access", included: true }]).map((feature, i) => (
<div key={`${plan.id}-${i}`} className="flex items-start gap-3">
<span className={`mt-0.5 text-xs font-black ${feature.included ? "text-[#8B0000]" : "text-white/15"}`}>
{feature.included ? "✓" : "✕"}
</span>
<span className={`text-xs leading-relaxed ${feature.included ? "text-white/60" : "text-white/20"}`}>
{feature.text}
</span>
</div>
))}
</div>

<a href={planLoginHref(plan)} className={`text-center py-3 text-xs font-bold tracking-widest uppercase transition-colors duration-300 ${plan.highlight
? "bg-[#8B0000] text-white hover:bg-[#a00000]"
: "border border-white/20 text-white hover:border-[#8B0000] hover:text-[#8B0000]"}`}>
Get Started
</a>
</div>
))}
</div>
</div>
</section>

<section className="max-w-7xl mx-auto px-6 pb-32">
<div className="flex items-center gap-3 mb-4">
<span className="h-px w-12 bg-[#8B0000]"></span>
<span className="text-[#8B0000] text-xs tracking-[0.3em] uppercase font-semibold">
FAQ
</span>
</div>
<h2 className="text-4xl md:text-5xl font-black tracking-tighter text-white mb-16">
COMMON
<br />
<span className="text-white/20">QUESTIONS.</span>
</h2>

<div className="divide-y divide-white/5">
{faqs.map((faq) => (
<details key={faq.id} className="group py-6 cursor-pointer">
<summary className="flex items-center justify-between list-none">
<span className="text-white font-semibold text-sm tracking-wide pr-8">
{faq.q}
</span>
<span className="text-[#8B0000] text-lg font-black shrink-0 transition-transform duration-300 group-open:rotate-45">
+
</span>
</summary>
<p className="text-white/40 text-sm leading-relaxed mt-4 max-w-2xl">
{faq.a}
</p>
</details>
))}
</div>
</section>

<section className="max-w-7xl mx-auto px-6 pb-24">
<div className="bg-[#8B0000] px-10 py-14 flex flex-col md:flex-row items-center justify-between gap-8">
<div>
<h3 className="text-3xl md:text-4xl font-black text-white tracking-tighter mb-2">
READY TO START?
</h3>
<p className="text-white/70 text-sm">
Walk in any day. No appointment needed for your first visit.
</p>
</div>
<a href="/login" className="shrink-0 px-10 py-4 bg-white text-[#8B0000] text-sm font-black tracking-widest uppercase hover:bg-white/90 transition-colors">
Join GymFlow Today
</a>
</div>
</section>

<Footer />
</main>
);
}
