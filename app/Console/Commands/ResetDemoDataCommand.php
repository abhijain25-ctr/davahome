<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\CashbookEntry;
use App\Models\ShortbookHistory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetDemoDataCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'davahome:reset-demo-data {--force : Force execution without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Safely reset demo sales, invoices, returns, payments, and audit logs to a clean zero-data baseline while preserving product & batch masters.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // PRODUCTION SAFEGUARD CHECK: Hard-block command if running in production
        if (app()->environment('production') || config('app.env') === 'production' || env('APP_ENV') === 'production') {
            $this->error('CRITICAL PRODUCTION SAFEGUARD BLOCK: Cannot execute demo data reset in PRODUCTION environment (APP_ENV=production)!');
            return 1;
        }

        if (!$this->option('force') && !$this->confirm('Are you sure you want to reset all demo transactional data to a clean ZERO baseline?')) {
            $this->info('Operation cancelled.');
            return 0;
        }

        $this->info('Resetting DAVAHOME RX demo transactional data...');

        DB::transaction(function () {
            // Delete demo sales & bill items
            BillItem::query()->delete();
            Bill::query()->delete();

            // Delete demo cashbook entries
            CashbookEntry::query()->delete();

            // Delete demo shortbook history
            ShortbookHistory::query()->delete();

            // Delete demo activity logs
            ActivityLog::query()->delete();
        });

        $this->info('✅ DAVAHOME RX: Demo transactional data successfully reset to clean zero-baseline!');
        $this->info('Master data (Products, Batches, Racks, Suppliers, Doctors, Users, Settings) preserved intact.');

        return 0;
    }
}
