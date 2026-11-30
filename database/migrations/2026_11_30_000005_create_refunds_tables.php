<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // amount = seller_portion + platform_portion
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('seller_portion');
            $table->unsignedBigInteger('platform_portion');

            $table->string('phase');
            $table->string('status')->index();
            $table->string('stripe_refund_id')->nullable()->unique();

            // Only used when the seller had already been paid.
            $table->string('reversal_status');
            $table->unsignedBigInteger('reversal_amount')->default(0);
            $table->string('stripe_reversal_id')->nullable();
            $table->unsignedBigInteger('debt_amount')->default(0);

            $table->string('reason')->nullable();
            $table->text('failure_message')->nullable();
            $table->timestamps();
        });

        Schema::create('refund_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('refund_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_items');
        Schema::dropIfExists('refunds');
    }
};
