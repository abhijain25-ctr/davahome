<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $templates = [
            [
                'code' => 'INVOICE_DELIVERY',
                'name' => 'Invoice Delivery',
                'category' => 'TRANSACTIONAL',
                'channel' => 'ALL',
                'body_template' => 'Dear {{customer_name}}, Your DavaHome invoice {{bill_no}} for ₹{{amount}} is available. Thank you for choosing DavaHome {{outlet_name}}.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'REFILL_REMINDER',
                'name' => 'Refill Reminder',
                'category' => 'TRANSACTIONAL',
                'channel' => 'ALL',
                'body_template' => 'Dear {{customer_name}}, Your refill reminder for {{product_name}} is due on {{refill_date}}. Please contact DavaHome {{outlet_name}} for assistance.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'PAYMENT_REMINDER',
                'name' => 'Payment Reminder',
                'category' => 'TRANSACTIONAL',
                'channel' => 'ALL',
                'body_template' => 'Dear {{customer_name}}, Your outstanding DavaHome balance is ₹{{amount}}. Please contact {{outlet_name}} for payment details.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'INCOMING_STOCK',
                'name' => 'Incoming Stock Notification',
                'category' => 'TRANSACTIONAL',
                'channel' => 'ALL',
                'body_template' => 'Dear {{customer_name}}, Your requested medicine {{product_name}} is now expected at {{outlet_name}}. Please confirm availability with the pharmacy.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'CUSTOMER_HOLD_READY',
                'name' => 'Customer Hold Ready Notification',
                'category' => 'TRANSACTIONAL',
                'channel' => 'ALL',
                'body_template' => 'Dear {{customer_name}}, Your reserved medicine {{product_name}} is now ready for pickup at DavaHome {{outlet_name}}.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'PROMOTIONAL_DEFAULT',
                'name' => 'Default Promotional Campaign',
                'category' => 'PROMOTIONAL',
                'channel' => 'ALL',
                'body_template' => 'Dear {{customer_name}}, Special offer from DavaHome {{outlet_name}}! {{promo_text}}. T&C apply.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($templates as $t) {
            DB::table('communication_templates')->updateOrInsert(['code' => $t['code']], $t);
        }
    }

    public function down(): void
    {
        DB::table('communication_templates')->whereIn('code', [
            'INVOICE_DELIVERY', 'REFILL_REMINDER', 'PAYMENT_REMINDER', 'INCOMING_STOCK', 'CUSTOMER_HOLD_READY', 'PROMOTIONAL_DEFAULT'
        ])->delete();
    }
};
