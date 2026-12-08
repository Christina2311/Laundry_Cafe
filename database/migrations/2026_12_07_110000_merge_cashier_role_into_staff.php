<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The system has two kinds of accounts: Owner and Staff (the all-around worker).
 * Existing Cashier accounts become Staff, then the Cashier role is removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        $cashier = DB::table('roles')->where('role_name', 'Cashier')->first();

        if (!$cashier) {
            return;
        }

        $staff = DB::table('roles')->where('role_name', 'Staff')->first();

        if (!$staff) {
            $staffId = DB::table('roles')->insertGetId(['role_name' => 'Staff'], 'role_id');
        } else {
            $staffId = $staff->role_id;
        }

        DB::table('users')
            ->where('role_id', $cashier->role_id)
            ->update(['role_id' => $staffId]);

        DB::table('roles')->where('role_id', $cashier->role_id)->delete();
    }

    public function down(): void
    {
        // Accounts that were Cashiers cannot be told apart from Staff now.
        DB::table('roles')->insertOrIgnore(['role_name' => 'Cashier']);
    }
};
