<x-admin.layout title="Ingredients">
    <x-slot:actions>
        <a href="{{ route('admin.ingredients.create') }}" class="admin-btn">+ New ingredient</a>
    </x-slot:actions>

    @foreach ([false => 'Toppings (correct items)', true => 'Wrong items (distractors)'] as $distractor => $heading)
        <section class="admin-card overflow-x-auto">
            <h2 class="admin-card-title">{{ $heading }}</h2>
            <table class="admin-table">
                <thead>
                    <tr><th class="w-14">Icon</th><th>Name</th><th>Colour</th><th>Used in</th><th>Status</th><th class="text-right">Order</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($ingredients->where('is_distractor', (bool) $distractor) as $ing)
                        <tr class="{{ $ing->is_active ? '' : 'opacity-60' }}">
                            <td><img src="{{ $ing->icon_url }}" alt="" class="h-10 w-10"></td>
                            <td class="font-medium text-white">{{ $ing->name }} <span class="block text-xs text-zinc-500">{{ $ing->slug }}</span></td>
                            <td><span class="inline-flex items-center gap-2"><span class="h-4 w-4 rounded-full border border-white/20" style="background: {{ $ing->color }}"></span><span class="font-mono text-xs text-zinc-400">{{ $ing->color }}</span></span></td>
                            <td class="text-zinc-400">{{ $distractor ? '—' : trans_choice('{0} no recipes|{1} 1 recipe|[2,*] :count recipes', $ing->pizzas_count) }}</td>
                            <td><span class="admin-badge {{ $ing->is_active ? 'is-green' : 'is-gray' }}">{{ $ing->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-right tabular-nums text-zinc-400">{{ $ing->sort_order }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route('admin.ingredients.edit', $ing) }}" class="admin-btn-ghost admin-btn-sm">Edit</a>
                                <x-admin.delete-button :action="route('admin.ingredients.destroy', $ing)" :confirm="'Delete '.$ing->name.'?'" class="admin-btn-sm" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-zinc-500">None yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    @endforeach
</x-admin.layout>
