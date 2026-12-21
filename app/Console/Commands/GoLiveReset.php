<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Clears the TEST activity before the cafe starts using the system.
 *
 * Deleted: sales, payments, refunds, laundry orders, purchases, expenses,
 * stock movements, Staff accounts, sample suppliers. Stock is set to 0.
 * Kept: Owner accounts, roles, menu, discounts, units, categories, inventory
 * items, conversions, recipes, ingredients, consumables, area budgets.
 */
class GoLiveReset extends Command
{
    protected $signature = 'go-live:reset
        {--dry-run : Only show what would be deleted}
        {--i-have-a-backup : Required to actually delete: confirms a backup was made}
        {--keep-staff : Keep Staff accounts}
        {--all-suppliers : Delete every supplier, not only those named "Sample..."}
        {--allow-production : Allow running when APP_ENV=production}';

    protected $description = 'Delete test activity before go-live and reset stock to 0 (keeps setup data and Owner accounts)';

    /** Child tables first, so foreign keys never block a delete. */
    private const ACTIVITY_TABLES = [
        'order_detail_modifiers',
        'stock_movements',
        'refunds',
        'payments',
        'laundry_status_histories',
        'laundry_orders',
        'order_details',
        'orders',
        'expenses',
        'purchase_details',
        'purchases',
    ];

    /** Logins that were published in the public repo and must not survive go-live. */
    private const KNOWN_EMAILS = ['admin@laundry.com'];

    private const KNOWN_PASSWORDS = ['password123', 'password'];

    /**
     * Accounts that will still exist after the reset and use a published email
     * or a known default password.
     *
     * @return list<string>
     */
    private function weakAccounts(): array
    {
        $users = DB::table('users')->select('id', 'name', 'email', 'password', 'role_id');

        if (! $this->option('keep-staff')) {
            $users->whereIn(
                'role_id',
                DB::table('roles')->where('role_name', 'Owner')->select('role_id')
            );
        }

        $problems = [];

        foreach ($users->get() as $user) {
            if (in_array(strtolower($user->email), self::KNOWN_EMAILS, true)) {
                $problems[] = "WARNING: the account {$user->email} uses an email that was published in the public code.";
            }

            foreach (self::KNOWN_PASSWORDS as $known) {
                if (Hash::check($known, $user->password)) {
                    $problems[] = "WARNING: the account {$user->email} still uses a default password.";
                    break;
                }
            }
        }

        return $problems;
    }

    public function handle(): int
    {
        if (app()->environment('production') && ! $this->option('allow-production')) {
            $this->error('This is a production environment. Run it on your own copy of the database, then send that copy.');
            $this->line('If you really mean to run it here, add --allow-production.');

            return self::FAILURE;
        }

        $supplierQuery = DB::table('suppliers');

        if (! $this->option('all-suppliers')) {
            $supplierQuery->where('supplier_name', 'like', 'Sample%');
        }

        $staffQuery = DB::table('users')->whereIn(
            'role_id',
            DB::table('roles')->where('role_name', '!=', 'Owner')->select('role_id')
        );

        $rows = [];

        foreach (self::ACTIVITY_TABLES as $table) {
            $rows[] = [$table, DB::table($table)->count(), 'deleted'];
        }

        $rows[] = ['suppliers', (clone $supplierQuery)->count(), 'deleted'];
        $rows[] = ['staff users', $this->option('keep-staff') ? 0 : (clone $staffQuery)->count(), $this->option('keep-staff') ? 'kept' : 'deleted'];
        $rows[] = ['inventory items with stock', DB::table('inventory_items')->where('current_stock', '!=', 0)->count(), 'stock set to 0'];

        $this->table(['Table', 'Rows', 'Action'], $rows);
        $this->line('Kept: Owner accounts, menu, discounts, units, categories, inventory items, conversions, recipes, consumables, budgets.');

        $weak = $this->weakAccounts();

        foreach ($weak as $problem) {
            $this->warn($problem);
        }

        if ($this->option('dry-run')) {
            $this->info('Dry run only. Nothing was changed.');

            return self::SUCCESS;
        }

        if ($weak) {
            $this->error('Fix the accounts above first (change the email or password, or archive them), then run again.');
            $this->line('This stops a known login from going out in the database you send to the host.');

            return self::FAILURE;
        }

        if (! $this->option('i-have-a-backup')) {
            $this->error('Make a backup first (export the database), then run again with --i-have-a-backup.');

            return self::FAILURE;
        }

        if ($this->ask('Type RESET to delete the test data') !== 'RESET') {
            $this->line('Cancelled. Nothing was changed.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($supplierQuery, $staffQuery) {
            foreach (self::ACTIVITY_TABLES as $table) {
                DB::table($table)->delete();
            }

            DB::table('inventory_items')->update(['current_stock' => 0]);

            $supplierQuery->delete();

            if (! $this->option('keep-staff')) {
                $staffIds = (clone $staffQuery)->pluck('id');

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->whereIn('user_id', $staffIds)->delete();
                }

                $staffQuery->delete();
            }

            foreach (['jobs', 'failed_jobs'] as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }
        });

        // Make the first real sale, purchase and so on start again at number 1.
        // (MySQL only; this cannot be rolled back, so it runs after the delete.)
        if (DB::getDriverName() === 'mysql') {
            foreach (array_merge(self::ACTIVITY_TABLES, ['suppliers']) as $table) {
                DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
            }
        }

        $this->call('cache:clear');

        $this->info('Done. Test data cleared and stock set to 0.');
        $this->line('Next: enter the real opening stock as a 0-peso "Opening Stock" purchase, add real suppliers, and set the budgets.');

        return self::SUCCESS;
    }
}
