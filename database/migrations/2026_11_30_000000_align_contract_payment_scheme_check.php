<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contracts') || ! Schema::hasColumn('contracts', 'payment_scheme')) {
            return;
        }

        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::table('contracts')
            ->whereNull('payment_scheme')
            ->update(['payment_scheme' => 'full_payment']);
        DB::table('contracts')
            ->whereNotIn('payment_scheme', ['full_payment', 'installment'])
            ->update(['payment_scheme' => 'full_payment']);

        DB::statement('ALTER TABLE contracts DROP CONSTRAINT IF EXISTS contracts_payment_scheme_check');
        DB::statement(
            "ALTER TABLE contracts ADD CONSTRAINT contracts_payment_scheme_check "
            ."CHECK (payment_scheme IN ('full_payment', 'installment'))",
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable('contracts') || ! Schema::hasColumn('contracts', 'payment_scheme')) {
            return;
        }

        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::table('contracts')
            ->where('payment_scheme', 'installment')
            ->update(['payment_scheme' => 'full_payment']);

        DB::statement('ALTER TABLE contracts DROP CONSTRAINT IF EXISTS contracts_payment_scheme_check');
        DB::statement(
            "ALTER TABLE contracts ADD CONSTRAINT contracts_payment_scheme_check "
            ."CHECK (payment_scheme = 'full_payment')",
        );
    }
};
