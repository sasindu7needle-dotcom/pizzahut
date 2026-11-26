<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\Pizza;
use App\Support\Uploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pizza varieties (the recipes): name, official photo, and which toppings
 * the player must collect (with required counts).
 */
class PizzaController extends Controller
{
    public function index(): View
    {
        return view('admin.pizzas.index', [
            'pizzas' => Pizza::with('ingredients')
                ->withCount(['gameSessions as plays' => fn ($q) => $q->completed()])
                ->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.pizzas.form', ['pizza' => new Pizza(['is_active' => true]), 'toppings' => $this->toppings()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $pizza = new Pizza;
        $this->save($pizza, $request);

        return redirect()->route('admin.pizzas.index')->with('status', "“{$pizza->name}” created.");
    }

    public function edit(Pizza $pizza): View
    {
        return view('admin.pizzas.form', ['pizza' => $pizza->load('ingredients'), 'toppings' => $this->toppings()]);
    }

    public function update(Request $request, Pizza $pizza): RedirectResponse
    {
        $this->save($pizza, $request);

        return redirect()->route('admin.pizzas.index')->with('status', "“{$pizza->name}” saved.");
    }

    public function destroy(Pizza $pizza): RedirectResponse
    {
        // Played pizzas are referenced by receipts and the leaderboard.
        if ($pizza->gameSessions()->exists()) {
            return back()->with('error', "“{$pizza->name}” has been played, so it can't be deleted. Untick “Active” to hide it instead.");
        }

        Uploads::delete($pizza->image_path);
        $pizza->delete();

        return redirect()->route('admin.pizzas.index')->with('status', 'Pizza deleted.');
    }

    private function toppings()
    {
        return Ingredient::toppings()->orderBy('sort_order')->orderBy('name')->get();
    }

    private function save(Pizza $pizza, Request $request): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['nullable', 'alpha_dash', 'max:120', Rule::unique('pizzas', 'slug')->ignore($pizza->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'recipe' => ['required', 'array'],
            'recipe.*.selected' => ['boolean'],
            'recipe.*.count' => ['nullable', 'integer', 'min:1', 'max:10'],
        ], [
            'recipe.required' => 'Pick at least one topping for the recipe.',
        ]);

        $toppingIds = Ingredient::toppings()->pluck('id')->all();
        $recipe = collect($data['recipe'])
            ->filter(fn ($row, $id) => ! empty($row['selected']) && in_array((int) $id, $toppingIds, true))
            ->mapWithKeys(fn ($row, $id) => [(int) $id => ['required_count' => (int) ($row['count'] ?? config('game.default_required_count'))]]);

        if ($recipe->isEmpty()) {
            back()->withInput()->withErrors(['recipe' => 'Pick at least one topping for the recipe.'])->throwResponse();
        }

        $pizza->fill([
            'name' => $data['name'],
            'slug' => ($data['slug'] ?? null) ?: Str::slug($data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        if ($request->boolean('remove_image')) {
            Uploads::delete($pizza->image_path);
            $pizza->image_path = null;
        }

        if ($request->hasFile('image')) {
            Uploads::delete($pizza->image_path);
            $pizza->image_path = Uploads::store($request->file('image'), 'pizzas');
        }

        $pizza->save();
        $pizza->ingredients()->sync($recipe->all());
    }
}
