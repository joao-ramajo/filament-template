<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('charges', 'agreements');

        DB::table('agreements')
            ->where('status', 'pending')
            ->update(['status' => 'initial_contact']);

        DB::table('agreements')
            ->where('status', 'partial')
            ->update(['status' => 'agreement_reached']);

        DB::table('agreements')
            ->where('status', 'paid')
            ->update(['status' => 'finished']);

        DB::table('agreements')
            ->where('status', 'overdue')
            ->update(['status' => 'agreement_reached']);

        DB::table('agreements')
            ->where('status', 'cancelled')
            ->update(['status' => 'no_agreement']);
    }
};
