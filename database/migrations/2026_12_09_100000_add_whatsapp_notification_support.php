<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('whatsapp_notifications_enabled')->default(false)->after('is_on_duty');
            $table->timestamp('whatsapp_opt_in_at')->nullable()->after('whatsapp_notifications_enabled');
            $table->string('whatsapp_opt_in_source', 50)->nullable()->after('whatsapp_opt_in_at');
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_warga_id')->constrained('laporan_warga')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_phone', 25);
            $table->string('provider_message_id')->nullable()->unique();
            $table->string('status', 30)->default('queued')->index();
            $table->string('error_code', 80)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['laporan_warga_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'whatsapp_notifications_enabled',
                'whatsapp_opt_in_at',
                'whatsapp_opt_in_source',
            ]);
        });
    }
};