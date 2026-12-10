<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SettingsService;
use App\Support\Uploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * Every key in config/game.php "defaults" is editable here, grouped.
 * Brand files (logo / white logo / key visual) are uploaded on the same page.
 */
class SettingController extends Controller
{
    public const GROUPS = [
        'timing' => 'Timing',
        'scoring' => 'Scoring',
        'spawning' => 'Difficulty & spawning',
        'players' => 'Players & kiosk',
        'winner' => 'Winner & extra slice',
        'rewards' => 'Vouchers',
        'brand' => 'Pizza Hut brand',
    ];

    /** Extra constraints on top of the type rule. */
    public const LIMITS = [
        'round_duration' => [15, 300], 'prepare_seconds' => [1, 30], 'idle_timeout' => [15, 600],
        'bake_seconds' => [2, 20], 'points_correct' => [1, 1000], 'points_wrong' => [0, 1000],
        'missed_penalty' => [0, 1000], 'combo_threshold' => [1, 20], 'combo_multiplier' => [1, 5],
        'combo_duration' => [1, 30], 'all_toppings_bonus' => [0, 5000], 'spawn_min_ms' => [150, 3000],
        'spawn_max_ms' => [150, 5000], 'correct_ratio' => [10, 100], 'final_phase_seconds' => [0, 120],
        'final_phase_correct_ratio' => [10, 100], 'fall_speed_min' => [50, 2000], 'fall_speed_max' => [50, 3000],
        'max_plays_per_day' => [0, 100], 'leaderboard_size' => [3, 50], 'leaderboard_refresh' => [5, 300],
        'voucher_threshold' => [0, 100000], 'win_threshold' => [0, 100000],
    ];

    public function __construct(private SettingsService $settings) {}

    public function edit(): View
    {
        $values = $this->settings->all();
        $groups = [];

        foreach (config('game.defaults') as $key => [$default, $type, $group, $label]) {
            $groups[$group][$key] = compact('key', 'default', 'type', 'label') + [
                'value' => $values[$key] ?? $default,
                'limits' => self::LIMITS[$key] ?? null,
            ];
        }

        return view('admin.settings', [
            'groups' => array_replace(array_intersect_key(self::GROUPS, $groups), $groups),
            'groupLabels' => self::GROUPS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $defaults = config('game.defaults');
        $rules = [];

        foreach ($defaults as $key => [$default, $type]) {
            $rules[$key] = match (true) {
                $type === 'file' => ['nullable'],
                $type === 'int' => ['required', 'integer', 'min:'.(self::LIMITS[$key][0] ?? 0), 'max:'.(self::LIMITS[$key][1] ?? 100000)],
                $type === 'bool' => ['boolean'],
                $key === 'interaction_mode' => ['required', 'in:tap,drag'],
                $key === 'mobile_regex' => ['required', 'string', 'max:120'],
                $key === 'order_now_url' => ['nullable', 'url:http,https', 'max:255'],
                $key === 'terms_url' => ['nullable', 'string', 'max:255'],
                default => ['nullable', 'string', 'max:255'],
            };

            if ($type === 'file') {
                $rules["files.$key"] = ['nullable', 'file', 'max:4096',
                    match ($key) {
                        'key_visual_path' => 'mimes:jpg,jpeg,png,webp,svg',
                        'game_base_path' => 'mimes:png,webp,jpg,jpeg',
                        default => 'mimes:svg,png,webp',
                    }];
                $rules["remove.$key"] = ['boolean'];
            }
        }

        $validated = validator($request->all(), $rules, [
            'order_now_url.url' => 'The order-now link must be a full http(s) address.',
        ])->after(function (Validator $v) use ($request) {
            if (@preg_match('/'.str_replace('/', '\/', (string) $request->input('mobile_regex')).'/', '') === false) {
                $v->errors()->add('mobile_regex', 'The mobile number pattern is not a valid regular expression.');
            }
            if ((int) $request->input('spawn_max_ms') < (int) $request->input('spawn_min_ms')) {
                $v->errors()->add('spawn_max_ms', 'Slowest spawn interval must be at least the fastest one.');
            }
            if ((int) $request->input('fall_speed_max') < (int) $request->input('fall_speed_min')) {
                $v->errors()->add('fall_speed_max', 'Max fall speed must be at least the starting speed.');
            }
            if ((int) $request->input('final_phase_seconds') >= (int) $request->input('round_duration')) {
                $v->errors()->add('final_phase_seconds', 'The final phase must be shorter than the round.');
            }
        })->validate();

        foreach ($defaults as $key => [$default, $type]) {
            if ($type === 'file') {
                $this->saveFile($request, $key);

                continue;
            }

            $this->settings->set($key, match ($type) {
                'bool' => $request->boolean($key),
                'int' => (int) $validated[$key],
                default => (string) ($validated[$key] ?? ''),
            });
        }

        return back()->with('status', 'Settings saved. The kiosk uses them from the next screen it loads.');
    }

    /**
     * Quick "round time" editor (dashboard + top of settings). Keeps the
     * final hard phase shorter than the round so the save never conflicts.
     */
    public function roundTime(Request $request): RedirectResponse
    {
        [$min, $max] = self::LIMITS['round_duration'];
        $seconds = (int) $request->validate([
            'round_seconds' => ['required', 'integer', "min:$min", "max:$max"],
        ], [], ['round_seconds' => 'round time'])['round_seconds'];

        $this->settings->set('round_duration', $seconds);

        $message = "Round time set to {$seconds} seconds. It applies from the next round that starts.";
        $final = (int) $this->settings->get('final_phase_seconds');
        if ($final >= $seconds) {
            $newFinal = max(0, intdiv($seconds, 3));
            $this->settings->set('final_phase_seconds', $newFinal);
            $message .= " The final hard phase was shortened to {$newFinal} seconds to fit.";
        }

        return back()->with('status', $message);
    }

    /** Restore every game setting to its config/game.php default (brand files are kept). */
    public function reset(): RedirectResponse
    {
        $fileKeys = collect(config('game.defaults'))->filter(fn ($d) => $d[1] === 'file')->keys();
        Setting::whereNotIn('key', $fileKeys)->delete();
        $this->settings->flush();

        return back()->with('status', 'Game settings restored to their defaults. Brand files were kept.');
    }

    private function saveFile(Request $request, string $key): void
    {
        $current = $this->settings->get($key);

        if ($request->boolean("remove.$key")) {
            Uploads::delete($current);
            $this->settings->set($key, '');
            $current = '';
        }

        if ($file = $request->file("files.$key")) {
            Uploads::assertSafeSvg($file, "files.$key");
            Uploads::delete($current);
            $this->settings->set($key, Uploads::store($file, 'brand'));
        }
    }
}
