<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Tabel OTP reset password (sebelumnya belum ada di migrasi awal).
        if (!Schema::hasTable('password_reset_otps')) {
            Schema::create('password_reset_otps', function (Blueprint $t) {
                $t->id();
                $t->string('email', 150)->unique();
                $t->string('otp_hash');
                $t->unsignedTinyInteger('attempts')->default(0);
                $t->dateTime('expires_at');
                $t->dateTime('verified_at')->nullable();
                $t->timestamps();
            });
        }

        if (!Schema::hasColumn('users', 'email_verified_at')) {
            Schema::table('users', function (Blueprint $t) {
                $t->timestamp('email_verified_at')->nullable();
            });
        }

        // Pembayaran Midtrans + pengiriman.
        Schema::table('orders', function (Blueprint $t) {
            // Periksa setiap kolom secara terpisah. Versi lama hanya memeriksa
            // courier_code sehingga kolom pembayaran lain bisa terlewat pada DB parsial.
            if (!Schema::hasColumn('orders', 'courier_code')) $t->string('courier_code', 30)->nullable();
            if (!Schema::hasColumn('orders', 'midtrans_order_id')) $t->string('midtrans_order_id', 60)->nullable()->unique();
            if (!Schema::hasColumn('orders', 'snap_token')) $t->string('snap_token', 100)->nullable();
            if (!Schema::hasColumn('orders', 'snap_redirect_url')) $t->text('snap_redirect_url')->nullable();
            if (!Schema::hasColumn('orders', 'snap_token_at')) $t->dateTime('snap_token_at')->nullable();
            if (!Schema::hasColumn('orders', 'payment_attempts')) $t->unsignedTinyInteger('payment_attempts')->default(0);
            if (!Schema::hasColumn('orders', 'payment_type')) $t->string('payment_type', 40)->nullable();
            if (!Schema::hasColumn('orders', 'paid_at')) $t->dateTime('paid_at')->nullable();
            if (!Schema::hasColumn('orders', 'shipped_at')) $t->dateTime('shipped_at')->nullable();
            if (!Schema::hasColumn('orders', 'delivered_at')) $t->dateTime('delivered_at')->nullable();
            if (!Schema::hasColumn('orders', 'status')) $t->index('status');
            if (!Schema::hasColumn('orders', 'tracking_number')) $t->index('tracking_number');
        });

        // Riwayat pelacakan paket.
        if (!Schema::hasTable('shipment_events')) {
            Schema::create('shipment_events', function (Blueprint $t) {
                $t->id();
                $t->foreignId('order_id')->constrained()->cascadeOnDelete();
                $t->string('code', 30);
                $t->string('title', 120);
                $t->text('description')->nullable();
                $t->string('location', 120)->nullable();
                $t->dateTime('occurred_at');
                $t->timestamps();
                $t->index(['order_id', 'occurred_at']);
            });
        }

        // Percepat katalog.
        Schema::table('products', function (Blueprint $t) {
            $t->index(['is_active', 'category'], 'products_active_category_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_events');
        Schema::dropIfExists('password_reset_otps');
    }
};
