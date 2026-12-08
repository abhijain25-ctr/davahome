<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class CustomerReminder extends Model
{
    use HasFactory;

    protected $fillable = [
        'bill_id',
        'customer_id',
        'customer_name',
        'customer_mobile',
        'reminder_days',
        'reminder_date',
        'status',
        'message',
        'created_by',
        'sent_at',
        'completed_at',
    ];

    protected $casts = [
        'reminder_date' => 'date',
        'sent_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function bill()
    {
        return $this->belongsTo(Bill::class, 'bill_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope for pending or due reminders up to a specific date.
     */
    public function scopeDue($query, $date = null)
    {
        $targetDate = $date ? Carbon::parse($date)->format('Y-m-d') : Carbon::today()->format('Y-m-d');
        return $query->whereIn('status', ['pending', 'due'])
                     ->whereDate('reminder_date', '<=', $targetDate);
    }

    /**
     * Check if the reminder is overdue (reminder_date < today and not completed).
     */
    public function isOverdue()
    {
        if (in_array($this->status, ['completed', 'cancelled'])) {
            return false;
        }
        return Carbon::parse($this->reminder_date)->lt(Carbon::today());
    }

    /**
     * Get days overdue text e.g. "OVERDUE BY 2 DAYS" or "DUE TODAY".
     */
    public function getDueStatusText()
    {
        if ($this->status === 'completed') {
            return 'COMPLETED';
        }
        if ($this->status === 'cancelled') {
            return 'CANCELLED';
        }

        $remDate = Carbon::parse($this->reminder_date)->startOfDay();
        $today = Carbon::today()->startOfDay();

        if ($remDate->lt($today)) {
            $daysDiff = (int) $remDate->diffInDays($today);
            return $daysDiff === 1 ? 'OVERDUE BY 1 DAY' : "OVERDUE BY {$daysDiff} DAYS";
        } elseif ($remDate->eq($today)) {
            return 'DUE TODAY';
        } else {
            $daysLeft = (int) $today->diffInDays($remDate);
            return $daysLeft === 1 ? 'DUE IN 1 DAY' : "DUE IN {$daysLeft} DAYS";
        }
    }

    /**
     * WhatsApp deep link with pre-filled dynamic template message.
     */
    public function getWhatsAppUrl()
    {
        $cleanPhone = preg_replace('/\D/', '', $this->customer_mobile);
        if (strlen($cleanPhone) === 10) {
            $cleanPhone = '91' . $cleanPhone;
        }

        $storeName = Setting::get('store_name', 'DavaHome – The Generic Pharmacy');
        $storePhone = Setting::get('store_phone', '+91 98765 43210');
        
        $lastBillDateFormatted = $this->bill ? indian_date($this->bill->bill_date, false) : indian_date($this->created_at, false);

        if (!empty($this->message)) {
            $messageText = $this->message;
        } else {
            $messageText = "Hello {$this->customer_name} 😊\n\nThis is a friendly reminder from {$storeName}.\n\nIt has been around {$this->reminder_days} days since your last medicine purchase on {$lastBillDateFormatted}. If you need a refill or have been advised to continue your medication, please feel free to contact us or visit {$storeName}.\n\nWe’ll be happy to help you with your next refill.\n\nThank you for choosing {$storeName} 💚";
        }

        return 'https://wa.me/' . $cleanPhone . '?text=' . urlencode($messageText);
    }
}
