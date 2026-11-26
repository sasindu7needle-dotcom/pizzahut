<?php

namespace App\Console\Commands;

use App\Services\VoucherService;
use Illuminate\Console\Command;

class GenerateVouchers extends Command
{
    protected $signature = 'vouchers:generate {count=100 : How many codes} {--prefix=PH : Code prefix}';

    protected $description = 'Pre-generate unique voucher codes for high scorers';

    public function handle(VoucherService $vouchers): int
    {
        $count = max(1, (int) $this->argument('count'));
        $made = $vouchers->generate($count, strtoupper((string) $this->option('prefix')));
        $this->info("Created {$made} voucher codes.");

        return self::SUCCESS;
    }
}
