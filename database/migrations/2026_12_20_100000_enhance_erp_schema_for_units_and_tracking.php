<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'conversion_direction')) {
                $table->string('conversion_direction', 20)->default('base_to_sub')->after('conversion_rate');
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('orders', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('rejection_reason')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('orders', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'entered_unit')) {
                $table->string('entered_unit', 30)->nullable()->after('quantity');
            }
            if (!Schema::hasColumn('order_items', 'entered_quantity')) {
                $table->decimal('entered_quantity', 12, 3)->nullable()->after('entered_unit');
            }
        });

        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'ettn_uuid')) {
                $table->string('ettn_uuid', 36)->nullable()->after('invoice_no');
            }
            if (!Schema::hasColumn('invoices', 'general_discount_rate')) {
                $table->decimal('general_discount_rate', 5, 2)->default(0)->after('account_id');
            }
            if (!Schema::hasColumn('invoices', 'currency')) {
                $table->string('currency', 3)->default('TRY')->after('grand_total');
            }
            if (!Schema::hasColumn('invoices', 'exchange_rate')) {
                $table->decimal('exchange_rate', 10, 4)->default(1.0000)->after('currency');
            }
        });

        if (!Schema::hasTable('demo_requests')) {
            Schema::create('demo_requests', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('company');
                $table->string('phone', 40);
                $table->string('email');
                $table->string('plan')->nullable();
                $table->string('scale')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('api_tokens')) {
            Schema::create('api_tokens', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('token_hash', 64)->unique();
                $table->string('device_name', 100)->default('mobile');
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
        Schema::dropIfExists('demo_requests');

        Schema::table('invoices', function (Blueprint $table) {
            $cols = array_filter(['ettn_uuid', 'general_discount_rate', 'currency', 'exchange_rate'], fn ($c) => Schema::hasColumn('invoices', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $cols = array_filter(['entered_unit', 'entered_quantity'], fn ($c) => Schema::hasColumn('order_items', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'approved_by')) {
                $table->dropConstrainedForeignId('approved_by');
            }
            $cols = array_filter(['rejection_reason', 'approved_at'], fn ($c) => Schema::hasColumn('orders', $c));
            if ($cols) $table->dropColumn($cols);
        });

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'conversion_direction')) {
                $table->dropColumn('conversion_direction');
            }
        });
    }
};
