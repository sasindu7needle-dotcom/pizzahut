<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChoosePizzaRequest;
use App\Models\Pizza;
use App\Services\GameSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PizzaSelectionController extends Controller
{
    public function __construct(private GameSessionService $sessions) {}

    public function index(Request $request): View|RedirectResponse
    {
        $session = $this->sessions->current($request);

        if (! $session) {
            return redirect()->route('register');
        }

        return view('pages.choose', [
            'session' => $session->load('player'),
            'pizzas' => Pizza::active()->with('ingredients')->get(),
        ]);
    }

    public function store(ChoosePizzaRequest $request): RedirectResponse
    {
        $session = $this->sessions->current($request);

        if (! $session) {
            return redirect()->route('register');
        }

        $this->sessions->choosePizza($session, Pizza::findOrFail($request->integer('pizza_id')));

        return redirect()->route('prepare', $session);
    }
}
