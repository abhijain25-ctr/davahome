<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('customer_communication_preferences')) {
            Schema::create('customer_communication_preferences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->boolean('whatsapp_enabled')->default(true);
                $table->boolean('sms_enabled')->default(true);
                $table->boolean('promotional_enabled')->default(false);
                $table->string('preferred_language', 10)->default('en');
                $table->timestamp('opted_out_at')->nullable();
                $table->timestamps();

                $table->unique('customer_id');
            });
        }

        if (!Schema::hasTable('communication_templates')) {
            Schema::create('communication_templates', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 100);
                $table->enum('category', ['TRANSACTIONAL', 'PROMOTIONAL'])->default('TRANSACTIONAL');
                $table->string('channel', 20)->default('ALL');
                $table->text('body_template');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('communication_logs')) {
            Schema::create('communication_logs', function (Blueprint $table) {
                $table->id();
                $table->string('idempotency_key', 100)->unique();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->unsignedBigInteger('outlet_id')->nullable();
                $table->string('message_type', 50);
                $table->enum('category', ['TRANSACTIONAL', 'PROMOTIONAL'])->default('TRANSACTIONAL');
                $table->string('channel', 20)->default('WHATSAPP');
                $table->string('template_code', 50)->nullable();
                $table->string('provider_name', 50)->default('MOCK');
                $table->string('provider_message_id', 100)->nullable();
                $table->string('destination_phone', 30);
                $table->string('destination_phone_masked', 30);
                $table->text('message_body');
                $table->string('status', 30)->default('QUEUED');
                $table->integer('attempt_count')->default(0);
                $table->timestamp('queued_at')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamp('failed_at')->nullable();
                $table->text('failure_reason')->nullable();
                $table->unsignedBigInteger('related_bill_id')->nullable();
                $table->unsignedBigInteger('related_reminder_id')->nullable();
                $table->unsignedBigInteger('related_transfer_id')->nullable();
                $table->unsignedBigInteger('parent_log_id')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['outlet_id', 'status']);
                $table->index('customer_id');
            });
        }

        if (!Schema::hasTable('promotional_campaigns')) {
            Schema::create('promotional_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('title', 150);
                $table->unsignedBigInteger('outlet_id')->nullable();
                $table->unsignedBigInteger('template_id')->nullable();
                $table->string('channel', 20)->default('WHATSAPP');
                $table->integer('estimated_recipients')->default(0);
                $table->integer('actual_sent')->default(0);
                $table->string('status', 30)->default('DRAFT');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamp('scheduled_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('promotional_campaigns');
        Schema::dropIfExists('communication_logs');
        Schema::dropIfExists('communication_templates');
        Schema::dropIfExists('customer_communication_preferences');
    }
};
