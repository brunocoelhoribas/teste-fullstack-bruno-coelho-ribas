<?php

declare(strict_types=1);


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', static function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('affiliate_id');
            $table->string('status');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('affiliate_id')
                ->references('id')
                ->on('affiliates')
                ->cascadeOnDelete();

            $table->index(['affiliate_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
