@php
    $editing = $pizza->exists;
    $recipe = $pizza->ingredients->mapWithKeys(fn ($i) => [$i->id => $i->pivot->required_count]);
@endphp

<x-admin.layout :title="$editing ? 'Edit '.$pizza->name : 'New pizza'">
    <form method="POST" enctype="multipart/form-data"
          action="{{ $editing ? route('admin.pizzas.update', $pizza) : route('admin.pizzas.store') }}"
          class="grid gap-6 xl:grid-cols-[2fr_3fr]">
        @csrf
        @if ($editing) @method('PUT') @endif

        <section class="admin-card space-y-4">
            <h2 class="admin-card-title">Details</h2>

            <div>
                <label for="name" class="admin-label">Name</label>
                <input id="name" name="name" value="{{ old('name', $pizza->name) }}" required maxlength="80" class="admin-input @error('name') is-invalid @enderror">
                <p class="admin-help">Use the official Pizza Hut menu name.</p>
            </div>
            <div>
                <label for="slug" class="admin-label">Slug <span class="text-zinc-500">(optional)</span></label>
                <input id="slug" name="slug" value="{{ old('slug', $pizza->slug) }}" maxlength="120" class="admin-input @error('slug') is-invalid @enderror">
            </div>
            <div>
                <label for="description" class="admin-label">Short description</label>
                <textarea id="description" name="description" rows="3" maxlength="500" class="admin-input">{{ old('description', $pizza->description) }}</textarea>
            </div>

            <div x-data="{ preview: null }">
                <span class="admin-label">Official photo</span>
                <div class="flex items-center gap-4">
                    <div class="h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-zinc-950">
                        <template x-if="preview"><img :src="preview" alt="" class="h-full w-full object-cover"></template>
                        <template x-if="!preview">
                            @if ($pizza->image_url)
                                <img src="{{ $pizza->image_url }}" alt="" class="h-full w-full object-cover">
                            @else
                                <span class="grid h-full place-items-center text-center text-xs text-zinc-500">Drawn by<br>the game</span>
                            @endif
                        </template>
                    </div>
                    <div class="space-y-2">
                        <input type="file" name="image" accept="image/png,image/jpeg,image/webp"
                               @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                               class="block text-sm text-zinc-300 file:mr-3 file:rounded-lg file:border-0 file:bg-white/10 file:px-3 file:py-2 file:text-sm file:text-white">
                        <p class="admin-help">Square JPG / PNG / WebP, transparent background ideal. Max 4 MB.</p>
                        @if ($pizza->image_path)
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_image" value="1" class="admin-check"> Remove photo (use the drawn pizza)</label>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-6">
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="admin-check" @checked(old('is_active', $pizza->is_active))> Active (shown to players)
                </label>
                <label class="flex items-center gap-2 text-sm">
                    Order <input type="number" name="sort_order" min="0" max="9999" value="{{ old('sort_order', $pizza->sort_order ?? 0) }}" class="admin-input w-24">
                </label>
            </div>
        </section>

        <section class="admin-card">
            <h2 class="admin-card-title">Recipe — toppings to collect</h2>
            <p class="mb-4 text-sm text-zinc-400">Tick the correct toppings and how many of each the player needs. Everything else falls as a distractor.</p>
            @error('recipe') <p class="mb-3 text-sm text-red-300">{{ $message }}</p> @enderror

            <ul class="grid gap-2 sm:grid-cols-2">
                @foreach ($toppings as $t)
                    @php
                        $checked = old("recipe.{$t->id}.selected", $recipe->has($t->id));
                        $count = old("recipe.{$t->id}.count", $recipe[$t->id] ?? config('game.default_required_count'));
                    @endphp
                    <li x-data="{ on: {{ $checked ? 'true' : 'false' }} }"
                        class="flex items-center gap-3 rounded-xl border px-3 py-2 transition"
                        :class="on ? 'border-brand-red/60 bg-brand-red/10' : 'border-white/10'">
                        <input type="hidden" name="recipe[{{ $t->id }}][selected]" value="0">
                        <input type="checkbox" id="r{{ $t->id }}" name="recipe[{{ $t->id }}][selected]" value="1" x-model="on" class="admin-check" @checked($checked)>
                        <label for="r{{ $t->id }}" class="flex min-w-0 flex-1 items-center gap-2">
                            <img src="{{ $t->icon_url }}" alt="" class="h-8 w-8">
                            <span class="truncate {{ $t->is_active ? '' : 'text-zinc-500' }}">{{ $t->name }}{{ $t->is_active ? '' : ' (inactive)' }}</span>
                        </label>
                        <label class="flex items-center gap-1 text-sm text-zinc-400" x-show="on">
                            ×<input type="number" name="recipe[{{ $t->id }}][count]" min="1" max="10" value="{{ $count }}" class="admin-input w-16 py-1" aria-label="{{ $t->name }} required count">
                        </label>
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="flex gap-3 xl:col-span-2">
            <button type="submit" class="admin-btn">{{ $editing ? 'Save pizza' : 'Create pizza' }}</button>
            <a href="{{ route('admin.pizzas.index') }}" class="admin-btn-ghost">Cancel</a>
        </div>
    </form>
</x-admin.layout>
