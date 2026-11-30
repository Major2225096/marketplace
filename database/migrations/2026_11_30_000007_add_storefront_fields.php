<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('blurb')->nullable();
            $table->timestamps();
        });

        Schema::table('sellers', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('store_name');
            $table->string('tagline')->nullable();
            $table->text('bio')->nullable();
            $table->string('location')->nullable();
            $table->unsignedSmallInteger('founded_year')->nullable();
            $table->string('banner_path')->nullable();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('seller_id')->constrained()->nullOnDelete();
            $table->string('slug')->nullable()->unique()->after('name');
            $table->string('image_path')->nullable();
            $table->decimal('rating', 2, 1)->default(0);
            $table->unsignedInteger('reviews_count')->default(0);
            $table->boolean('is_featured')->default(false);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name');
            $table->unsignedTinyInteger('rating');
            $table->string('title');
            $table->text('body');
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            // Seeded history runs through the real services with a simulated gateway.
            $table->boolean('is_demo')->default(false)->index();
            $table->string('shipping_name')->nullable();
            $table->string('shipping_line1')->nullable();
            $table->string('shipping_city')->nullable();
            $table->string('shipping_postcode')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['is_demo', 'shipping_name', 'shipping_line1', 'shipping_city', 'shipping_postcode']));
        Schema::dropIfExists('reviews');
        Schema::table('products', function (Blueprint $t) {
            $t->dropConstrainedForeignId('category_id');
            $t->dropColumn(['slug', 'image_path', 'rating', 'reviews_count', 'is_featured']);
        });
        Schema::table('sellers', fn (Blueprint $t) => $t->dropColumn(['slug', 'tagline', 'bio', 'location', 'founded_year', 'banner_path']));
        Schema::dropIfExists('categories');
    }
};
