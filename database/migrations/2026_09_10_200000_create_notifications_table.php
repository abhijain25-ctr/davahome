<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('outlet_id')->nullable()->index();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('type')->index();
                $table->string('title');
                $table->text('message');
                $table->string('reference_no')->nullable()->index();
                $table->foreignId('transaction_id')->nullable()->index();
                $table->decimal('amount', 12, 2)->nullable();
                $table->text('rejection_reason')->nullable();
                $table->boolean('is_read')->default(false)->index();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
