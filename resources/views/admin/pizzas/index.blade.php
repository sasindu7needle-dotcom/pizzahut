<x-admin.layout title="Pizzas">
    <x-slot:actions>
        <a href="{{ route('admin.pizzas.create') }}" class="admin-btn">+ New pizza</a>
    </x-slot:actions>

    <p class="text-sm text-zinc-400">The pizzas players choose from. Use official Pizza Hut menu names and photos; without a photo the game draws the pizza itself.</p>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($pizzas as $pizza)
            <article class="admin-card flex flex-col gap-4 {{ $pizza->is_active ? '' : 'opacity-60' }}">
                <div class="flex items-start gap-4">
                    <div class="h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-zinc-950">
                        @if ($pizza->image_url)
                            <img src="{{ $pizza->image_url }}" alt="" class="h-full w-full object-cover">
                        @else
                            <x-pizza-render :pizza="$pizza" class="h-full w-full" />
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate text-lg font-semibold text-white">{{ $pizza->name }}</h2>
                        <p class="text-sm text-zinc-400">{{ number_format($pizza->plays) }} plays · order {{ $pizza->sort_order }}</p>
                        <span class="admin-badge mt-2 {{ $pizza->is_active ? 'is-green' : 'is-gray' }}">{{ $pizza->is_active ? 'Active' : 'Hidden' }}</span>
                    </div>
                </div>

                <ul class="flex flex-wrap gap-2" aria-label="Recipe">
                    @foreach ($pizza->ingredients as $ing)
                        <li class="flex items-center gap-1.5 rounded-full bg-white/5 py-1 pl-1 pr-3 text-sm">
                            <img src="{{ $ing->icon_url }}" alt="" class="h-6 w-6">{{ $ing->name }} <span class="text-zinc-400">×{{ $ing->pivot->required_count }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-auto flex gap-2">
                    <a href="{{ route('admin.pizzas.edit', $pizza) }}" class="admin-btn-ghost admin-btn-sm">Edit</a>
                    <x-admin.delete-button :action="route('admin.pizzas.destroy', $pizza)" :confirm="'Delete '.$pizza->name.'?'" class="admin-btn-sm" />
                </div>
            </article>
        @endforeach
    </div>
</x-admin.layout>
