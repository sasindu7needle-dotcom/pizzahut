@php $editing = $ingredient->exists; @endphp

<x-admin.layout :title="$editing ? 'Edit '.$ingredient->name : 'New ingredient'">
    <form method="POST" enctype="multipart/form-data"
          action="{{ $editing ? route('admin.ingredients.update', $ingredient) : route('admin.ingredients.store') }}"
          class="admin-card max-w-2xl space-y-5"
          x-data="{ preview: null, color: @js(old('color', $ingredient->color)) }">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="admin-label">Name</label>
                <input id="name" name="name" value="{{ old('name', $ingredient->name) }}" required maxlength="60" class="admin-input @error('name') is-invalid @enderror">
            </div>
            <div>
                <label for="slug" class="admin-label">Slug <span class="text-zinc-500">(optional)</span></label>
                <input id="slug" name="slug" value="{{ old('slug', $ingredient->slug) }}" maxlength="120" class="admin-input @error('slug') is-invalid @enderror">
            </div>
        </div>

        <div>
            <span class="admin-label">Icon</span>
            <div class="flex items-center gap-4">
                <div class="grid h-20 w-20 shrink-0 place-items-center rounded-xl bg-zinc-950">
                    <template x-if="preview"><img :src="preview" alt="" class="h-16 w-16 object-contain"></template>
                    <template x-if="!preview">
                        @if ($ingredient->icon_url)<img src="{{ $ingredient->icon_url }}" alt="" class="h-16 w-16 object-contain">@else<span class="text-xs text-zinc-500">No icon</span>@endif
                    </template>
                </div>
                <div>
                    <input type="file" name="icon" accept="image/png,image/webp" {{ $editing ? '' : 'required' }}
                           @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                           class="block text-sm text-zinc-300 file:mr-3 file:rounded-lg file:border-0 file:bg-white/10 file:px-3 file:py-2 file:text-sm file:text-white">
                    <p class="admin-help">Square PNG or WebP with a transparent background, at least 64×64 (256×256 recommended). Max 2 MB.</p>
                </div>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="color" class="admin-label">Particle colour</label>
                <div class="flex items-center gap-2">
                    <input type="color" x-model="color" class="h-10 w-12 cursor-pointer rounded border border-white/15 bg-zinc-950" aria-label="Pick colour">
                    <input id="color" name="color" x-model="color" pattern="#[0-9A-Fa-f]{6}" maxlength="7" class="admin-input font-mono @error('color') is-invalid @enderror">
                </div>
                <p class="admin-help">Used for the sparkle burst when it is caught.</p>
            </div>
            <div>
                <label for="sort_order" class="admin-label">Order</label>
                <input id="sort_order" type="number" name="sort_order" min="0" max="9999" value="{{ old('sort_order', $ingredient->sort_order ?? 0) }}" class="admin-input">
            </div>
        </div>

        <fieldset class="space-y-3">
            <label class="flex items-start gap-3 text-sm">
                <input type="hidden" name="is_distractor" value="0">
                <input type="checkbox" name="is_distractor" value="1" class="admin-check mt-0.5" @checked(old('is_distractor', $ingredient->is_distractor))>
                <span><span class="font-medium text-white">Wrong item (distractor)</span><span class="block text-zinc-400">Players lose points for catching it. Leave unticked for a real topping.</span></span>
            </label>
            <label class="flex items-center gap-3 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="admin-check" @checked(old('is_active', $ingredient->is_active))>
                <span class="font-medium text-white">Active</span>
            </label>
        </fieldset>

        <div class="flex gap-3">
            <button type="submit" class="admin-btn">{{ $editing ? 'Save ingredient' : 'Create ingredient' }}</button>
            <a href="{{ route('admin.ingredients.index') }}" class="admin-btn-ghost">Cancel</a>
        </div>
    </form>
</x-admin.layout>
