<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterPlayerRequest;
use App\Services\GameSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function __construct(private GameSessionService $sessions) {}

    public function create(): View
    {
        return view('pages.register', [
            'ageGroups' => config('game.age_groups'),
            'termsUrl' => setting('terms_url'),
        ]);
    }

    public function store(RegisterPlayerRequest $request): RedirectResponse
    {
        $this->sessions->register($request->validated(), $request);

        return redirect()->route('choose');
    }
}
