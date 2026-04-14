<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Pricing Plans</h1>
            <p class="mt-1 text-sm text-slate-400">Manage membership pricing, billing cycles, and offerings.</p>
        </div>
        <button wire:click="{{ $showCreateForm ? 'closeCreateForm' : 'openCreateForm' }}" class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-white">{{ $showCreateForm ? 'Close Form' : 'Add Pricing Plan' }}</button>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Total Plans</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $totalPlans }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Active Plans</p><p class="mt-2 text-3xl font-bold text-emerald-300">{{ $activePlans }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Popular Plans</p><p class="mt-2 text-3xl font-bold text-amber-300">{{ $popularPlans }}</p></div>
    </div>

    @if ($showCreateForm)
        <div class="gf-panel p-4">
            <h2 class="gf-title mb-3">{{ $editingPricingPlanId ? 'Edit Pricing Plan' : 'Add Pricing Plan' }}</h2>
            <form wire:submit="{{ $editingPricingPlanId ? 'updatePricingPlan' : 'createPricingPlan' }}" class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="pricing-name" class="mb-1 block text-sm font-medium text-slate-300">Name</label>
                    <input id="pricing-name" wire:model="name" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <label for="pricing-slug" class="mb-1 block text-sm font-medium text-slate-300">Slug</label>
                    <input id="pricing-slug" wire:model="slug" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('slug')" class="mt-1" />
                </div>
                <div>
                    <label for="pricing-price" class="mb-1 block text-sm font-medium text-slate-300">Price</label>
                    <input id="pricing-price" wire:model="price" type="number" min="0" step="0.01" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <x-input-error :messages="$errors->get('price')" class="mt-1" />
                </div>
                <div>
                    <label for="pricing-cycle" class="mb-1 block text-sm font-medium text-slate-300">Billing Cycle</label>
                    <select id="pricing-cycle" wire:model="billing_cycle" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                        <option value="monthly">Monthly</option>
                        <option value="quarterly">Quarterly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                    <x-input-error :messages="$errors->get('billing_cycle')" class="mt-1" />
                </div>
                <div class="md:col-span-2 xl:col-span-4">
                    <label for="pricing-features" class="mb-1 block text-sm font-medium text-slate-300">Features (one per line)</label>
                    <textarea id="pricing-features" wire:model="featuresText" rows="4" placeholder="Unlimited classes&#10;1 personal training session" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100"></textarea>
                    <x-input-error :messages="$errors->get('featuresText')" class="mt-1" />
                </div>
                <div>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-200">
                        <input type="checkbox" wire:model="is_popular" class="rounded border-slate-600 bg-slate-900 text-cyan-500 focus:ring-cyan-500">
                        Mark as Popular
                    </label>
                    <x-input-error :messages="$errors->get('is_popular')" class="mt-1" />
                </div>
                <div>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-200">
                        <input type="checkbox" wire:model="is_active" class="rounded border-slate-600 bg-slate-900 text-cyan-500 focus:ring-cyan-500">
                        Active Plan
                    </label>
                    <x-input-error :messages="$errors->get('is_active')" class="mt-1" />
                </div>
                <div class="md:col-span-2 xl:col-span-4 flex flex-wrap gap-2">
                    <button type="submit" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">{{ $editingPricingPlanId ? 'Update Plan' : 'Save Plan' }}</button>
                    @if ($editingPricingPlanId)
                        <button type="button" wire:click="closeCreateForm" class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800">Cancel</button>
                    @endif
                </div>
            </form>
        </div>
    @endif

    <div class="gf-panel p-4">
        <div class="grid gap-3 md:grid-cols-3">
            <div>
                <label for="pricing-search" class="mb-1 block text-sm font-medium text-slate-300">Search</label>
                <input id="pricing-search" wire:model.live.debounce.300ms="search" type="text" placeholder="Search by name or slug" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
            </div>
            <div>
                <label for="pricing-status-filter" class="mb-1 block text-sm font-medium text-slate-300">Status</label>
                <select id="pricing-status-filter" wire:model.live="statusFilter" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <option>All</option>
                    <option>Active</option>
                    <option>Inactive</option>
                </select>
            </div>
            <div>
                <label for="pricing-cycle-filter" class="mb-1 block text-sm font-medium text-slate-300">Billing Cycle</label>
                <select id="pricing-cycle-filter" wire:model.live="billingCycleFilter" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    <option>All</option>
                    <option value="monthly">monthly</option>
                    <option value="quarterly">quarterly</option>
                    <option value="yearly">yearly</option>
                </select>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-3 py-2">Plan</th>
                        <th class="px-3 py-2">Price</th>
                        <th class="px-3 py-2">Billing</th>
                        <th class="px-3 py-2">Features</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @forelse ($pricingPlans as $plan)
                        <tr class="text-slate-200">
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-2">
                                    <p class="font-semibold">{{ $plan->name }}</p>
                                    @if ($plan->is_popular)
                                        <span class="rounded-full border border-amber-400/50 bg-amber-500/20 px-2 py-0.5 text-xs font-semibold text-amber-300">Popular</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-400">{{ $plan->slug }}</p>
                            </td>
                            <td class="px-3 py-3">Rs {{ number_format((float) $plan->price, 2) }}</td>
                            <td class="px-3 py-3 capitalize">{{ $plan->billing_cycle }}</td>
                            <td class="px-3 py-3">
                                @php($features = collect($plan->features ?? []))
                                @if ($features->isEmpty())
                                    <span class="text-slate-400">N/A</span>
                                @else
                                    <span class="text-slate-300">{{ $features->take(2)->implode(', ') }}</span>
                                    @if ($features->count() > 2)
                                        <span class="text-slate-400">+{{ $features->count() - 2 }} more</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-3 py-3"><x-status-badge :value="$plan->is_active ? 'Active' : 'Inactive'" /></td>
                            <td class="px-3 py-3">
                                <div class="flex justify-end gap-2">
                                    <button wire:click="editPricingPlan({{ $plan->id }})" class="rounded-lg border border-slate-700 px-2.5 py-1.5 text-xs font-semibold text-slate-200 hover:bg-slate-800">Edit</button>
                                    <button wire:click="deletePricingPlan({{ $plan->id }})" wire:confirm="Delete this pricing plan?" class="rounded-lg border border-rose-600/40 px-2.5 py-1.5 text-xs font-semibold text-rose-300 hover:bg-rose-900/30">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-10 text-center text-slate-400">No pricing plans found for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $pricingPlans->links() }}</div>
    </div>
</div>
