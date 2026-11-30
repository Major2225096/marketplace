<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One customer payment.
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('number')->unique();
            $table->string('status')->index();
            $table->string('currency', 3);
            $table->unsignedBigInteger('total');
            $table->unsignedBigInteger('amount_refunded')->default(0);
            $table->string('transfer_group')->unique();
            $table->string('stripe_payment_intent_id')->nullable()->unique();
            $table->string('stripe_charge_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        // One seller's share of that payment.
        Schema::create('seller_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->string('status')->index();
            $table->unsignedInteger('commission_bps');

            // Fixed at checkout: subtotal = platform_fee + seller_amount.
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('platform_fee');
            $table->unsignedBigInteger('seller_amount');

            // Running totals: refunded_amount = seller_refunded_amount + platform_fee_refunded.
            $table->unsignedBigInteger('refunded_amount')->default(0);
            $table->unsignedBigInteger('seller_refunded_amount')->default(0);
            $table->unsignedBigInteger('platform_fee_refunded')->default(0);

            // Transfer to the seller's connected account.
            $table->string('transfer_status')->index();
            $table->string('stripe_transfer_id')->nullable();
            $table->unsignedBigInteger('transferred_amount')->default(0);
            $table->unsignedBigInteger('reversed_amount')->default(0);
            $table->unsignedBigInteger('debt_recovered')->default(0);

            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamp('transfer_eligible_at')->nullable();
            $table->timestamp('transferred_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'seller_id']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('refunded_quantity')->default(0);
            $table->unsignedBigInteger('line_total');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('seller_orders');
        Schema::dropIfExists('orders');
    }
};
