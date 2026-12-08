<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\Customer;
use App\Models\Outlet;
use App\Models\Bill;
use App\Models\Product;
use App\Models\CustomerReminder;
use App\Models\CustomerCommunicationPreference;
use App\Models\CommunicationTemplate;
use App\Models\CommunicationLog;
use App\Models\PromotionalCampaign;
use App\Services\Communication\CommunicationProviderInterface;
use App\Services\Communication\MockCommunicationProvider;

class CommunicationService
{
    protected CommunicationProviderInterface $provider;

    public function __construct(?CommunicationProviderInterface $provider = null)
    {
        $this->provider = $provider ?: new MockCommunicationProvider();
    }

    public function setProvider(CommunicationProviderInterface $provider): self
    {
        $this->provider = $provider;
        return $this;
    }

    public function getProvider(): CommunicationProviderInterface
    {
        return $this->provider;
    }

    /**
     * Mask Phone Number for Privacy (e.g., +91 98****3210)
     */
    public static function maskPhoneNumber(?string $phone): string
    {
        if (empty($phone)) return 'N/A';
        $cleaned = preg_replace('/[^\d+]/', '', $phone);
        $length = strlen($cleaned);

        if ($length <= 5) return '****';

        $prefix = substr($cleaned, 0, 3);
        $suffix = substr($cleaned, -4);
        return $prefix . '****' . $suffix;
    }

    /**
     * Validate Phone Number Format
     */
    public static function validatePhoneNumber(?string $phone): bool
    {
        if (empty($phone)) return false;
        $digits = preg_replace('/[^\d]/', '', $phone);
        return (strlen($digits) >= 10 && strlen($digits) <= 13);
    }

    /**
     * Get or Create Customer Preferences
     */
    public function getOrCreatePreferences(int $customerId): CustomerCommunicationPreference
    {
        return CustomerCommunicationPreference::firstOrCreate(
            ['customer_id' => $customerId],
            [
                'whatsapp_enabled' => true,
                'sms_enabled' => true,
                'promotional_enabled' => false,
                'preferred_language' => 'en',
            ]
        );
    }

    /**
     * Render Template Safely (Server-Controlled Variable Substitution)
     */
    public function renderTemplate(string $templateBody, array $variables): string
    {
        $rendered = $templateBody;
        foreach ($variables as $key => $val) {
            $escapedVal = htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
            $rendered = str_replace('{{' . $key . '}}', $escapedVal, $rendered);
        }
        return $rendered;
    }

    /**
     * Main Dispatch Message Method
     */
    public function dispatchMessage(array $payload): CommunicationLog
    {
        $idempotencyKey = $payload['idempotency_key'] ?? ('COMM-' . Str::random(16));
        $customerId = $payload['customer_id'] ?? null;
        $outletId = $payload['outlet_id'] ?? null;
        $messageType = $payload['message_type'] ?? 'TRANSACTIONAL';
        $category = strtoupper($payload['category'] ?? 'TRANSACTIONAL');
        $channel = strtoupper($payload['channel'] ?? 'WHATSAPP');
        $templateCode = $payload['template_code'] ?? null;
        $phone = $payload['destination_phone'] ?? null;
        $variables = $payload['variables'] ?? [];
        $createdBy = $payload['created_by'] ?? (Auth::id() ?: 1);

        // Check Idempotency: Return existing log if key present
        $existingLog = CommunicationLog::where('idempotency_key', $idempotencyKey)->first();
        if ($existingLog) {
            return $existingLog;
        }

        // Validate Phone
        if (!self::validatePhoneNumber($phone)) {
            return CommunicationLog::create([
                'idempotency_key' => $idempotencyKey,
                'customer_id' => $customerId,
                'outlet_id' => $outletId,
                'message_type' => $messageType,
                'category' => $category,
                'channel' => $channel,
                'template_code' => $templateCode,
                'provider_name' => $this->provider->getProviderName(),
                'destination_phone' => $phone ?: 'INVALID',
                'destination_phone_masked' => self::maskPhoneNumber($phone),
                'message_body' => 'Validation error: Invalid destination phone number',
                'status' => 'FAILED',
                'failed_at' => Carbon::now(),
                'failure_reason' => 'Invalid destination phone number format',
                'created_by' => $createdBy,
            ]);
        }

        // Customer Opt-out & Preferences Check
        if ($customerId) {
            $prefs = $this->getOrCreatePreferences($customerId);

            if ($category === 'PROMOTIONAL' && !$prefs->promotional_enabled) {
                return CommunicationLog::create([
                    'idempotency_key' => $idempotencyKey,
                    'customer_id' => $customerId,
                    'outlet_id' => $outletId,
                    'message_type' => $messageType,
                    'category' => 'PROMOTIONAL',
                    'channel' => $channel,
                    'template_code' => $templateCode,
                    'provider_name' => $this->provider->getProviderName(),
                    'destination_phone' => $phone,
                    'destination_phone_masked' => self::maskPhoneNumber($phone),
                    'message_body' => 'Promotional message blocked by customer opt-out preference',
                    'status' => 'CANCELLED',
                    'failed_at' => Carbon::now(),
                    'failure_reason' => 'Customer opted out of promotional communications',
                    'created_by' => $createdBy,
                ]);
            }

            if ($channel === 'WHATSAPP' && !$prefs->whatsapp_enabled) {
                return CommunicationLog::create([
                    'idempotency_key' => $idempotencyKey,
                    'customer_id' => $customerId,
                    'outlet_id' => $outletId,
                    'message_type' => $messageType,
                    'category' => $category,
                    'channel' => 'WHATSAPP',
                    'template_code' => $templateCode,
                    'provider_name' => $this->provider->getProviderName(),
                    'destination_phone' => $phone,
                    'destination_phone_masked' => self::maskPhoneNumber($phone),
                    'message_body' => 'WhatsApp message blocked by customer channel preference',
                    'status' => 'CANCELLED',
                    'failed_at' => Carbon::now(),
                    'failure_reason' => 'Customer disabled WhatsApp channel',
                    'created_by' => $createdBy,
                ]);
            }

            if ($channel === 'SMS' && !$prefs->sms_enabled) {
                return CommunicationLog::create([
                    'idempotency_key' => $idempotencyKey,
                    'customer_id' => $customerId,
                    'outlet_id' => $outletId,
                    'message_type' => $messageType,
                    'category' => $category,
                    'channel' => 'SMS',
                    'template_code' => $templateCode,
                    'provider_name' => $this->provider->getProviderName(),
                    'destination_phone' => $phone,
                    'destination_phone_masked' => self::maskPhoneNumber($phone),
                    'message_body' => 'SMS message blocked by customer channel preference',
                    'status' => 'CANCELLED',
                    'failed_at' => Carbon::now(),
                    'failure_reason' => 'Customer disabled SMS channel',
                    'created_by' => $createdBy,
                ]);
            }
        }

        // Fetch Template & Render Body
        $template = $templateCode ? CommunicationTemplate::where('code', $templateCode)->first() : null;
        $bodyTemplate = $template ? $template->body_template : ($payload['body'] ?? 'Default DavaHome Notification');
        $finalBody = $this->renderTemplate($bodyTemplate, $variables);

        // Execute Provider Send
        $res = $this->provider->sendMessage($phone, $finalBody, $payload['options'] ?? []);

        $status = $res['status'] ?? ($res['success'] ? 'SENT' : 'FAILED');
        $providerMsgId = $res['provider_message_id'] ?? null;
        $failureReason = $res['error'] ?? null;

        return CommunicationLog::create([
            'idempotency_key' => $idempotencyKey,
            'customer_id' => $customerId,
            'outlet_id' => $outletId,
            'message_type' => $messageType,
            'category' => $category,
            'channel' => $channel,
            'template_code' => $templateCode,
            'provider_name' => $this->provider->getProviderName(),
            'provider_message_id' => $providerMsgId,
            'destination_phone' => $phone,
            'destination_phone_masked' => self::maskPhoneNumber($phone),
            'message_body' => $finalBody,
            'status' => $status,
            'attempt_count' => 1,
            'queued_at' => Carbon::now(),
            'sent_at' => ($status === 'SENT' || $status === 'DELIVERED') ? Carbon::now() : null,
            'delivered_at' => ($status === 'DELIVERED') ? Carbon::now() : null,
            'failed_at' => ($status === 'FAILED') ? Carbon::now() : null,
            'failure_reason' => $failureReason,
            'related_bill_id' => $payload['related_bill_id'] ?? null,
            'related_reminder_id' => $payload['related_reminder_id'] ?? null,
            'related_transfer_id' => $payload['related_transfer_id'] ?? null,
            'parent_log_id' => $payload['parent_log_id'] ?? null,
            'created_by' => $createdBy,
        ]);
    }

    /**
     * Trigger Helper: Send Invoice Message
     */
    public function sendInvoiceMessage(Bill $bill, string $channel = 'WHATSAPP'): CommunicationLog
    {
        $cust = $bill->customer;
        $phone = $bill->customer_phone ?: ($cust ? $cust->phone : null);
        $outlet = Outlet::find($bill->store_id);

        $idempotencyKey = "BILL-{$bill->id}-INVOICE-{$channel}";

        return $this->dispatchMessage([
            'idempotency_key' => $idempotencyKey,
            'customer_id' => $bill->customer_id,
            'outlet_id' => $bill->store_id,
            'message_type' => 'INVOICE',
            'category' => 'TRANSACTIONAL',
            'channel' => $channel,
            'template_code' => 'INVOICE_DELIVERY',
            'destination_phone' => $phone,
            'variables' => [
                'customer_name' => $bill->customer_name ?: 'Valued Customer',
                'bill_no' => $bill->bill_no,
                'amount' => number_format($bill->net_amount ?? $bill->total_amount, 2),
                'outlet_name' => $outlet ? $outlet->store_name : 'Pharmacy Store',
            ],
            'related_bill_id' => $bill->id,
        ]);
    }

    /**
     * Trigger Helper: Send Refill Reminder Message
     */
    public function sendRefillReminderMessage(CustomerReminder $reminder, string $channel = 'WHATSAPP'): CommunicationLog
    {
        $cust = $reminder->customer;
        $phone = $reminder->customer_phone ?: ($cust ? $cust->phone : null);
        $outlet = Outlet::find($reminder->store_id);

        $idempotencyKey = "REFILL-{$reminder->id}-{$channel}";

        return $this->dispatchMessage([
            'idempotency_key' => $idempotencyKey,
            'customer_id' => $reminder->customer_id,
            'outlet_id' => $reminder->store_id,
            'message_type' => 'REFILL_REMINDER',
            'category' => 'TRANSACTIONAL',
            'channel' => $channel,
            'template_code' => 'REFILL_REMINDER',
            'destination_phone' => $phone,
            'variables' => [
                'customer_name' => $reminder->customer_name ?: 'Valued Customer',
                'product_name' => $reminder->product_name ?: 'Medicine',
                'refill_date' => $reminder->refill_date ?: date('Y-m-d'),
                'outlet_name' => $outlet ? $outlet->store_name : 'Pharmacy Store',
            ],
            'related_reminder_id' => $reminder->id,
        ]);
    }

    /**
     * Trigger Helper: Send Payment Credit Reminder
     */
    public function sendPaymentReminderMessage(Customer $customer, float $outstandingAmount, int $outletId, string $channel = 'SMS'): CommunicationLog
    {
        if ($outstandingAmount <= 0) {
            throw new \Exception("PAYMENT REMINDER BLOCKED: Customer {$customer->name} has zero or negative outstanding balance.");
        }

        $outlet = Outlet::find($outletId);
        $idempotencyKey = "PAYMENT-REMINDER-{$customer->id}-" . date('Ymd') . "-{$channel}";

        return $this->dispatchMessage([
            'idempotency_key' => $idempotencyKey,
            'customer_id' => $customer->id,
            'outlet_id' => $outletId,
            'message_type' => 'PAYMENT_REMINDER',
            'category' => 'TRANSACTIONAL',
            'channel' => $channel,
            'template_code' => 'PAYMENT_REMINDER',
            'destination_phone' => $customer->phone,
            'variables' => [
                'customer_name' => $customer->name,
                'amount' => number_format($outstandingAmount, 2),
                'outlet_name' => $outlet ? $outlet->store_name : 'Pharmacy Store',
            ],
        ]);
    }

    /**
     * Trigger Helper: Resend Communication Event
     */
    public function resendMessage(int $originalLogId, $user = null): CommunicationLog
    {
        $user = $user ?: Auth::user();
        if ($user && method_exists($user, 'isAdmin') && !$user->isAdmin()) {
            throw new \Exception("UNAUTHORIZED ACCESS: Only authorized users can resend communications.");
        }

        $oldLog = CommunicationLog::findOrFail($originalLogId);
        $newKey = "RESEND-{$oldLog->id}-" . Str::random(8);

        return $this->dispatchMessage([
            'idempotency_key' => $newKey,
            'customer_id' => $oldLog->customer_id,
            'outlet_id' => $oldLog->outlet_id,
            'message_type' => $oldLog->message_type,
            'category' => $oldLog->category,
            'channel' => $oldLog->channel,
            'template_code' => $oldLog->template_code,
            'destination_phone' => $oldLog->destination_phone,
            'body' => $oldLog->message_body,
            'related_bill_id' => $oldLog->related_bill_id,
            'related_reminder_id' => $oldLog->related_reminder_id,
            'related_transfer_id' => $oldLog->related_transfer_id,
            'parent_log_id' => $oldLog->id,
            'created_by' => $user ? $user->id : 1,
        ]);
    }
}
