<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Support\Uploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Falling items: real toppings and "wrong" distractors.
 * Icons ship as SVG in public/assets/ingredients; admins upload PNG/WebP.
 */
class IngredientController extends Controller
{
    public function index(): View
    {
        return view('admin.ingredients.index', [
            'ingredients' => Ingredient::withCount('pizzas')
                ->orderBy('is_distractor')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.ingredients.form', ['ingredient' => new Ingredient(['is_active' => true, 'color' => '#F6B425'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $ingredient = new Ingredient;
        $this->save($ingredient, $request, iconRequired: true);

        return redirect()->route('admin.ingredients.index')->with('status', "“{$ingredient->name}” created.");
    }

    public function edit(Ingredient $ingredient): View
    {
        return view('admin.ingredients.form', ['ingredient' => $ingredient]);
    }

    public function update(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $this->save($ingredient, $request);

        return redirect()->route('admin.ingredients.index')->with('status', "“{$ingredient->name}” saved.");
    }

    public function destroy(Ingredient $ingredient): RedirectResponse
    {
        if ($ingredient->pizzas()->exists()) {
            return back()->with('error', "“{$ingredient->name}” is used in a pizza recipe. Remove it from the recipe first, or untick “Active”.");
        }

        Uploads::delete($ingredient->icon_path);
        $ingredient->delete();

        return redirect()->route('admin.ingredients.index')->with('status', 'Ingredient deleted.');
    }

    private function save(Ingredient $ingredient, Request $request, bool $iconRequired = false): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'slug' => ['nullable', 'alpha_dash', 'max:120', Rule::unique('ingredients', 'slug')->ignore($ingredient->id)],
            'icon' => [$iconRequired ? 'required' : 'nullable', 'file', 'mimes:png,webp', 'max:2048', 'dimensions:min_width=64,min_height=64'],
            'is_distractor' => ['boolean'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'icon.required' => 'Upload a PNG or WebP icon (square, transparent background works best).',
            'color.regex' => 'Use a hex colour like #F6B425.',
        ]);

        // A topping used in a recipe can't silently become a distractor.
        if ($request->boolean('is_distractor') && $ingredient->exists && $ingredient->pizzas()->exists()) {
            back()->withInput()->withErrors(['is_distractor' => 'Remove this topping from every pizza recipe before marking it as a wrong item.'])->throwResponse();
        }

        $ingredient->fill([
            'name' => $data['name'],
            'slug' => ($data['slug'] ?? null) ?: Str::slug($data['name']),
            'is_distractor' => $request->boolean('is_distractor'),
            'color' => strtoupper($data['color']),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        if ($request->hasFile('icon')) {
            Uploads::delete($ingredient->icon_path);
            $ingredient->icon_path = Uploads::store($request->file('icon'), 'ingredients', 320);
        }

        $ingredient->save();
    }
}
