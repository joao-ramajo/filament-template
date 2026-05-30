<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monthly_goal_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('original_amount');
            $table->unsignedInteger('negotiated_amount');
            $table->unsignedInteger('paid_amount')->default(0);
            $table->string('status');
            $table->date('due_date');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }
};
