<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
    Schema::create('users',function(Blueprint $t){$t->id();$t->string('name',100);$t->string('email',150)->unique();$t->string('phone',30)->nullable()->unique();$t->string('password');$t->string('role')->default('customer');$t->string('google_id')->nullable()->unique();$t->string('facebook_id')->nullable()->unique();$t->rememberToken();$t->timestamps();});
    Schema::create('products',function(Blueprint $t){$t->id();$t->string('name',150);$t->string('slug',180)->unique();$t->string('category')->index();$t->unsignedInteger('price');$t->unsignedInteger('old_price')->nullable();$t->string('image');$t->text('description')->nullable();$t->string('sizes')->default('S,M,L,XL');$t->unsignedInteger('stock')->default(0);$t->string('badge',40)->nullable();$t->boolean('is_active')->default(true);$t->timestamps();});
    Schema::create('vouchers',function(Blueprint $t){$t->id();$t->string('code',40)->unique();$t->string('discount_type');$t->unsignedInteger('discount_value');$t->unsignedInteger('min_order')->default(0);$t->unsignedInteger('max_uses')->default(0);$t->unsignedInteger('used_count')->default(0);$t->dateTime('expires_at')->nullable();$t->boolean('is_active')->default(true);$t->timestamps();});
    Schema::create('orders',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->string('order_code',40)->unique();$t->string('customer_name',120);$t->string('email',150);$t->string('phone',30);$t->text('address');$t->string('city',100);$t->string('postal_code',15);$t->string('courier')->default('Regular');$t->unsignedInteger('shipping_cost');$t->string('voucher_code')->nullable();$t->unsignedInteger('discount')->default(0);$t->unsignedInteger('subtotal');$t->unsignedInteger('total');$t->string('payment_method');$t->string('payment_status')->default('Unpaid');$t->string('status')->default('Pending');$t->string('tracking_number')->nullable();$t->timestamps();});
    Schema::create('order_items',function(Blueprint $t){$t->id();$t->foreignId('order_id')->constrained()->cascadeOnDelete();$t->foreignId('product_id')->constrained()->restrictOnDelete();$t->string('product_name',150);$t->string('size',20);$t->unsignedInteger('qty');$t->unsignedInteger('price');$t->timestamps();});
    Schema::create('wishlists',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->foreignId('product_id')->constrained()->cascadeOnDelete();$t->unique(['user_id','product_id']);$t->timestamps();});
    Schema::create('reviews',function(Blueprint $t){$t->id();$t->foreignId('product_id')->constrained()->cascadeOnDelete();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->unsignedTinyInteger('rating');$t->text('comment');$t->unique(['product_id','user_id']);$t->timestamps();});
    }
    public function down(): void {foreach(['reviews','wishlists','order_items','orders','vouchers','products','users'] as $table) Schema::dropIfExists($table);}
};
