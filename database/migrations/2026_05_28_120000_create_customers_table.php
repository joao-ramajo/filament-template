<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('legal_name');
            $table->string('cnpj', 18)->unique();
            $table->string('site_url');
            $table->string('email');
            $table->string('contract', 255);
            $table->string('phone', 15);
            $table->timestamps();
        });
    }
};
