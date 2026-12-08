<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bill extends Model
{
    protected $fillable = [
        'bill_no', 'store_id', 'store_name', 'state', 'gstin', 'bill_date',
        'customer_id', 'customer_name', 'customer_phone',
        'doctor_id', 'doctor_name', 'total_amount', 'discount_percent',
        'discount_amount', 'gst_amount', 'cgst_amount', 'sgst_amount', 'igst_amount',
        'round_off', 'net_amount',
        'paid_amount', 'payment_mode', 'payment_details', 'status', 'hold_reason',
        'refill_reminder_days', 'refill_date', 'created_by', 'updated_by'
    ];

    protected $casts = [
        'payment_details' => 'array',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function items()
    {
        return $this->hasMany(BillItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function returns()
    {
        return $this->hasMany(BillReturn::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'store_id');
    }

    public function deliveryOrder()
    {
        return $this->hasOne(DeliveryOrder::class)->latestOfMany();
    }

    public function deliveryOrders()
    {
        return $this->hasMany(DeliveryOrder::class);
    }

    public function onlineOrder()
    {
        return $this->hasOne(OnlineOrder::class, 'bill_id');
    }

    /**
     * Generate Full Itemized Digital Tax Invoice Text for WhatsApp.
     */
    public function getWhatsAppTextMessage()
    {
        $outlet = $this->outlet ?? (Outlet::find($this->store_id) ?? null);
        $storeName = !empty($this->store_name) ? $this->store_name : ($outlet->store_name ?? Setting::get('store_name', 'DAVAHOME PHARMACY'));
        $storePhone = $outlet->mobile ?? Setting::get('whatsapp_sender_number', Setting::get('store_phone', '9876543210'));
        $storeAddress = $outlet ? implode(', ', array_filter([$outlet->address_line_1, $outlet->city, $outlet->state])) : Setting::get('address', 'Rajasthan');

        $msg = "🧾 *{$storeName}* 🧾\n";
        $msg .= "📍 {$storeAddress} | 📞 {$storePhone}\n";
        $msg .= "───────────────────────────────\n";
        $msg .= "*TAX INVOICE / CASH MEMO*\n";
        $msg .= "*Invoice No:* {$this->bill_no}\n";
        $msg .= "*Date:* " . indian_date($this->bill_date, true) . "\n";
        $msg .= "*Customer:* {$this->customer_name} ({$this->customer_phone})\n";
        if (!empty($this->doctor_name)) {
            $msg .= "*Doctor:* {$this->doctor_name}\n";
        }
        $msg .= "───────────────────────────────\n";
        $msg .= "*ITEMIZED BILL DETAILS:*\n\n";

        $idx = 1;
        foreach ($this->items as $item) {
            $prodName = $item->product ? $item->product->name : ($item->product_name ?? 'Medicine');
            $msg .= "{$idx}️⃣ *{$prodName}*\n";
            $msg .= "   Batch: {$item->batch_no} | Exp: {$item->expiry_date}\n";
            $msg .= "   Qty: {$item->quantity} | MRP: ₹" . number_format($item->mrp, 2) . "\n";
            $msg .= "   Rate: ₹" . number_format($item->unit_price, 2) . "/unit | Disc: " . number_format($item->discount_percent ?? 0, 1) . "% | GST: " . number_format($item->gst_rate ?? 12, 1) . "%\n";
            $msg .= "   *Amount: ₹" . number_format($item->total_amount, 2) . "*\n\n";
            $idx++;
        }

        $msg .= "───────────────────────────────\n";
        $msg .= "Subtotal Base: ₹" . number_format($this->total_amount, 2) . "\n";
        if ($this->discount_amount > 0) {
            $msg .= "Discount: -₹" . number_format($this->discount_amount, 2) . "\n";
        }
        $msg .= "GST Tax (CGST+SGST): ₹" . number_format($this->gst_amount, 2) . "\n";
        if ($this->round_off != 0) {
            $msg .= "Round Off: ₹" . number_format($this->round_off, 2) . "\n";
        }
        $msg .= "*NET PAYABLE AMOUNT: ₹" . number_format($this->net_amount, 2) . "*\n";
        $msg .= "───────────────────────────────\n";
        $msg .= "💳 *Payment Mode:* {$this->payment_mode} ({$this->status})\n";
        $msg .= "Thank you for choosing {$storeName}! 🙏\n";
        $msg .= "For queries/refills, call: {$storePhone}";
        return $msg;
    }

    /**
     * Normalize Indian mobile phone number for WhatsApp Web URL (91 + 10 digits).
     */
    public static function normalizeWhatsAppPhone(?string $phone): ?string
    {
        if (empty($phone)) return null;
        $digits = preg_replace('/[^\d]/', '', $phone);

        if (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) === 10) {
            return '91' . $digits;
        } elseif (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return $digits;
        }

        return null;
    }

    /**
     * Concise Pre-filled Message for Manual WhatsApp Web Sharing (Step 84A).
     */
    public function getWhatsAppPreFilledMessage(): string
    {
        $custName = !empty($this->customer_name) ? $this->customer_name : 'Valued Customer';
        $invNo = $this->bill_no;
        $amount = number_format($this->net_amount ?? $this->total_amount, 2);

        return "Hello {$custName},\nThank you for shopping with DavaHome.\n\nInvoice No: {$invNo}\nAmount: ₹{$amount}\n\nPlease find your invoice.\n\nThank you,\nDavaHome – The Generic Pharmacy";
    }
}
