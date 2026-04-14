<div class="space-y-5" x-data="{ openFaq: 0 }">
    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Help</h1>
        <p class="mt-1 text-sm text-slate-400">Support resources for admin workflows and troubleshooting.</p>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <a href="https://laravel.com/docs" target="_blank" rel="noopener noreferrer" class="gf-panel p-4 transition hover:-translate-y-0.5 hover:border-cyan-500/40">
            <h2 class="text-lg font-semibold text-slate-100">Documentation</h2>
            <p class="mt-2 text-sm text-slate-400">Browse setup guides and product references.</p>
        </a>
        <a href="mailto:support@gymflow.com?subject=Live%20Chat%20Request" class="gf-panel p-4 transition hover:-translate-y-0.5 hover:border-cyan-500/40">
            <h2 class="text-lg font-semibold text-slate-100">Live Chat</h2>
            <p class="mt-2 text-sm text-slate-400">Chat with support during office hours.</p>
        </a>
        <div class="gf-panel p-4">
            <h2 class="text-lg font-semibold text-slate-100">Phone Support</h2>
            <a href="tel:+97712345678" class="mt-2 block text-sm text-cyan-300">+977-1-234-5678</a>
        </div>
        <div class="gf-panel p-4">
            <h2 class="text-lg font-semibold text-slate-100">Email Support</h2>
            <a href="mailto:support@gymflow.com" class="mt-2 block text-sm text-cyan-300">support@gymflow.com</a>
        </div>
    </div>

    <div class="gf-panel p-4">
        <h2 class="gf-title">Frequently Asked Questions</h2>
        <div class="mt-4 space-y-3">
            @foreach ($faqs as $index => $faq)
                <div class="rounded-xl border border-slate-800 bg-slate-950/50">
                    <button @click="openFaq = openFaq === {{ $index }} ? -1 : {{ $index }}" class="flex w-full items-center justify-between px-4 py-3 text-left">
                        <div>
                            <p class="font-semibold text-slate-100">{{ $faq['question'] }}</p>
                            <span class="mt-1 inline-block rounded-full bg-slate-800 px-2 py-0.5 text-xs text-slate-300">{{ $faq['category'] }}</span>
                        </div>
                        <span class="text-slate-500" x-text="openFaq === {{ $index }} ? '-' : '+'"></span>
                    </button>
                    <div x-show="openFaq === {{ $index }}" x-transition class="px-4 pb-4 text-sm text-slate-400">
                        {{ $faq['answer'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
