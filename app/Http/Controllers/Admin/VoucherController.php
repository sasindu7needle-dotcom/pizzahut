<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use App\Services\VoucherService;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Voucher pool: bulk generate / import, see who got which code, mark redeemed.
 */
class VoucherController extends Controller
{
    public const STATUSES = ['available', 'assigned', 'redeemed'];

    public function index(Request $request): View
    {
        return view('admin.vouchers', [
            'vouchers' => $this->query($request)->paginate(30)->withQueryString(),
            'filters' => $request->only('q', 'status'),
            'counts' => [
                'available' => Voucher::available()->count(),
                'assigned' => Voucher::whereNotNull('game_session_id')->whereNull('redeemed_at')->count(),
                'redeemed' => Voucher::whereNotNull('redeemed_at')->count(),
            ],
            'enabled' => (bool) setting('vouchers_enabled'),
            'threshold' => (int) setting('voucher_threshold'),
        ]);
    }

    public function generate(Request $request, VoucherService $vouchers): RedirectResponse
    {
        $data = $request->validate([
            'count' => ['required', 'integer', 'min:1', 'max:5000'],
            'prefix' => ['nullable', 'alpha_num', 'max:6'],
        ]);

        $made = $vouchers->generate($data['count'], strtoupper($data['prefix'] ?: 'PH'));

        return back()->with('status', "{$made} voucher codes generated.");
    }

    public function import(Request $request, VoucherService $vouchers): RedirectResponse
    {
        $request->validate([
            'codes' => ['nullable', 'string', 'max:200000'],
            'file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $lines = preg_split('/\R/', (string) $request->input('codes'));
        if ($file = $request->file('file')) {
            $lines = array_merge($lines, file($file->getRealPath(), FILE_IGNORE_NEW_LINES));
        }

        // CSV: first column only; drop a header row if present.
        $codes = collect($lines)
            ->map(fn ($line) => trim(str_getcsv((string) $line, escape: '')[0] ?? '', " \t\"\xEF\xBB\xBF"))
            ->reject(fn ($code) => $code === '' || strcasecmp($code, 'code') === 0);

        if ($codes->isEmpty()) {
            return back()->withErrors(['codes' => 'Paste codes (one per line) or choose a CSV file.']);
        }

        $added = $vouchers->import($codes);
        $skipped = $codes->unique()->count() - $added;

        return back()->with('status', "{$added} codes imported".($skipped ? ", {$skipped} skipped (duplicates or too long)." : '.'));
    }

    public function toggleRedeemed(Voucher $voucher): RedirectResponse
    {
        if (! $voucher->game_session_id) {
            return back()->with('error', 'Only a voucher given to a player can be redeemed.');
        }

        $voucher->update(['redeemed_at' => $voucher->redeemed_at ? null : now()]);

        return back()->with('status', $voucher->redeemed_at ? "{$voucher->code} marked as redeemed." : "{$voucher->code} marked as not redeemed.");
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        if ($voucher->game_session_id) {
            return back()->with('error', 'That code was already given to a player and can’t be deleted.');
        }

        $voucher->delete();

        return back()->with('status', "{$voucher->code} deleted.");
    }

    public function export(Request $request): StreamedResponse
    {
        $tz = config('game.display_timezone');
        $fmt = fn ($at) => $at?->timezone($tz)->format('Y-m-d H:i') ?? '';

        return Csv::download('vouchers-'.now($tz)->format('Ymd-His').'.csv',
            ['Code', 'Status', 'Order no.', 'Player', 'Mobile', 'Score', 'Given', 'Redeemed'],
            function (callable $write) use ($request, $fmt) {
                $this->query($request)->chunk(500, function ($vouchers) use ($write, $fmt) {
                    foreach ($vouchers as $v) {
                        $write([
                            $v->code, $this->status($v), $v->gameSession?->short_code, $v->gameSession?->player?->name,
                            $v->gameSession?->player?->mobile, $v->gameSession?->score, $fmt($v->assigned_at), $fmt($v->redeemed_at),
                        ]);
                    }
                });
            });
    }

    public function status(Voucher $voucher): string
    {
        return $voucher->redeemed_at ? 'redeemed' : ($voucher->game_session_id ? 'assigned' : 'available');
    }

    private function query(Request $request): Builder
    {
        return Voucher::query()
            ->with('gameSession.player')
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $term = '%'.trim($request->string('q')).'%';
                $q->where(fn ($w) => $w->where('code', 'like', $term)
                    ->orWhereHas('gameSession.player', fn ($p) => $p->where('name', 'like', $term)->orWhere('mobile', 'like', $term)));
            })
            ->when($request->query('status') === 'available', fn ($q) => $q->whereNull('game_session_id'))
            ->when($request->query('status') === 'assigned', fn ($q) => $q->whereNotNull('game_session_id')->whereNull('redeemed_at'))
            ->when($request->query('status') === 'redeemed', fn ($q) => $q->whereNotNull('redeemed_at'))
            ->orderByRaw('assigned_at IS NULL')
            ->orderByDesc('assigned_at')
            ->orderBy('id');
    }
}
