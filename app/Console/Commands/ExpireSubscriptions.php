<?php

namespace App\Console\Commands;

use App\Models\MarketplaceSubscription;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ExpireSubscriptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expire marketplace subscriptions that have passed their end date';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting subscription expiry check...');

        try {
            $expiredCount = MarketplaceSubscription::on('central')
                ->where(function ($query) {
                    $query
                        ->where(function ($subQuery) {
                            $subQuery
                                ->whereIn('status', ['active', 'cancelled'])
                                ->whereNotNull('ends_at')
                                ->where('ends_at', '<=', Carbon::now());
                        })
                        ->orWhere(function ($subQuery) {
                            $subQuery
                                ->where('status', 'past_due')
                                ->whereNotNull('grace_period_ends_at')
                                ->where('grace_period_ends_at', '<=', Carbon::now());
                        });
                })
                ->update(['status' => 'expired']);

            $this->info("✓ Expired {$expiredCount} subscription(s).");

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Error expiring subscriptions: ' . $e->getMessage());

            return Command::FAILURE;
        }
    }
}
