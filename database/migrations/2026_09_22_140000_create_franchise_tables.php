<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend outlets table with Franchise Attributes safely
        Schema::table('outlets', function (Blueprint $table) {
            if (!Schema::hasColumn('outlets', 'store_type')) {
                $table->enum('store_type', ['Warehouse', 'Retail', 'Franchise'])->default('Retail');
            }
            if (!Schema::hasColumn('outlets', 'franchise_status')) {
                $table->enum('franchise_status', ['DRAFT', 'UNDER_REVIEW', 'APPROVED', 'ACTIVE', 'SUSPENDED', 'EXPIRED', 'TERMINATED'])->default('DRAFT');
            }
            if (!Schema::hasColumn('outlets', 'franchise_code')) {
                $table->string('franchise_code')->nullable();
            }
            if (!Schema::hasColumn('outlets', 'franchise_owner')) {
                $table->string('franchise_owner')->nullable();
            }
            if (!Schema::hasColumn('outlets', 'legal_entity')) {
                $table->string('legal_entity')->nullable();
            }
            if (!Schema::hasColumn('outlets', 'territory_area')) {
                $table->string('territory_area')->nullable();
            }
            if (!Schema::hasColumn('outlets', 'pincode')) {
                $table->string('pincode', 10)->nullable();
            }
            if (!Schema::hasColumn('outlets', 'agreement_start_date')) {
                $table->date('agreement_start_date')->nullable();
            }
            if (!Schema::hasColumn('outlets', 'agreement_end_date')) {
                $table->date('agreement_end_date')->nullable();
            }
            if (!Schema::hasColumn('outlets', 'renewal_date')) {
                $table->date('renewal_date')->nullable();
            }
            if (!Schema::hasColumn('outlets', 'one_time_fee')) {
                $table->decimal('one_time_fee', 12, 2)->default(0.00);
            }
            if (!Schema::hasColumn('outlets', 'mandatory_procurement')) {
                $table->boolean('mandatory_procurement')->default(true);
            }
            if (!Schema::hasColumn('outlets', 'credit_terms_days')) {
                $table->integer('credit_terms_days')->default(15);
            }
            if (!Schema::hasColumn('outlets', 'security_deposit')) {
                $table->decimal('security_deposit', 12, 2)->default(0.00);
            }
        });

        // 2. Franchise Royalty Rules
        if (!Schema::hasTable('franchise_royalty_rules')) {
            Schema::create('franchise_royalty_rules', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('outlet_id');
                $table->decimal('royalty_percentage', 5, 2)->default(3.00);
                $table->decimal('fixed_monthly_fee', 10, 2)->default(0.00);
                $table->enum('calculation_base', ['TAXABLE_SALES', 'NET_SALES_INCL_GST'])->default('TAXABLE_SALES');
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('outlet_id')->references('id')->on('outlets')->onDelete('cascade');
            });
        }

        // 3. Franchise Royalty Settlements
        if (!Schema::hasTable('franchise_settlements')) {
            Schema::create('franchise_settlements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('outlet_id');
                $table->string('period_name');
                $table->date('period_start');
                $table->date('period_end');
                $table->decimal('gross_sales', 14, 2)->default(0.00);
                $table->decimal('returns_amount', 14, 2)->default(0.00);
                $table->decimal('eligible_sales_base', 14, 2)->default(0.00);
                $table->decimal('royalty_rate_applied', 5, 2)->default(0.00);
                $table->decimal('royalty_amount_calculated', 14, 2)->default(0.00);
                $table->decimal('adjustments_amount', 14, 2)->default(0.00);
                $table->decimal('total_payable', 14, 2)->default(0.00);
                $table->decimal('paid_amount', 14, 2)->default(0.00);
                $table->decimal('outstanding_amount', 14, 2)->default(0.00);
                $table->enum('status', ['OPEN', 'CALCULATED', 'APPROVED', 'INVOICED', 'PARTIALLY_PAID', 'PAID', 'CLOSED'])->default('OPEN');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();

                $table->unique(['outlet_id', 'period_name']);
                $table->foreign('outlet_id')->references('id')->on('outlets')->onDelete('cascade');
            });
        }

        // 4. Franchise Append-Only Ledger
        if (!Schema::hasTable('franchise_ledgers')) {
            Schema::create('franchise_ledgers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('outlet_id');
                $table->enum('type', ['ROYALTY_DEBIT', 'FEE_INVOICE', 'PAYMENT_RECEIVED', 'ADJUSTMENT_CREDIT', 'ADJUSTMENT_DEBIT']);
                $table->decimal('amount', 14, 2);
                $table->decimal('balance_after', 14, 2);
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->text('reason')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('outlet_id')->references('id')->on('outlets')->onDelete('cascade');
            });
        }

        // 5. Franchise Audit Logs
        if (!Schema::hasTable('franchise_audit_logs')) {
            Schema::create('franchise_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('outlet_id')->nullable();
                $table->string('event_type');
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->unsignedBigInteger('performed_by');
                $table->text('reason')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('franchise_audit_logs');
        Schema::dropIfExists('franchise_ledgers');
        Schema::dropIfExists('franchise_settlements');
        Schema::dropIfExists('franchise_royalty_rules');
    }
};
