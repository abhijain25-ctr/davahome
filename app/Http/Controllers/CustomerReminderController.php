<?php

namespace App\Http\Controllers;

use App\Models\CustomerReminder;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CustomerReminderController extends Controller
{
    /**
     * Display Customer Reminders Management Page.
     */
    public function index(Request $request)
    {
        $tab = $request->input('tab', 'due'); // due (today+overdue), today, upcoming, overdue, completed, all
        $search = trim($request->input('search', ''));

        $query = CustomerReminder::with(['bill', 'customer']);

        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('customer_name', 'LIKE', "%{$search}%")
                  ->orWhere('customer_mobile', 'LIKE', "%{$search}%");
            });
        }

        $todayStr = Carbon::today()->format('Y-m-d');

        if ($tab === 'today') {
            $query->whereIn('status', ['pending', 'due'])
                  ->whereDate('reminder_date', '=', $todayStr);
        } elseif ($tab === 'overdue') {
            $query->whereIn('status', ['pending', 'due'])
                  ->whereDate('reminder_date', '<', $todayStr);
        } elseif ($tab === 'upcoming') {
            $query->whereIn('status', ['pending', 'due'])
                  ->whereDate('reminder_date', '>', $todayStr);
        } elseif ($tab === 'completed') {
            $query->where('status', 'completed');
        } elseif ($tab === 'all') {
            // No status filter
        } else {
            // Default 'due' = pending/due with reminder_date <= today
            $query->whereIn('status', ['pending', 'due'])
                  ->whereDate('reminder_date', '<=', $todayStr);
        }

        $reminders = $query->orderBy('reminder_date', 'asc')->paginate(20);

        // Stats counters for tabs
        $todayCount = CustomerReminder::whereIn('status', ['pending', 'due'])->whereDate('reminder_date', '=', $todayStr)->count();
        $overdueCount = CustomerReminder::whereIn('status', ['pending', 'due'])->whereDate('reminder_date', '<', $todayStr)->count();
        $dueTotalCount = $todayCount + $overdueCount;
        $upcomingCount = CustomerReminder::whereIn('status', ['pending', 'due'])->whereDate('reminder_date', '>', $todayStr)->count();
        $completedCount = CustomerReminder::where('status', 'completed')->count();
        $allCount = CustomerReminder::count();

        return view('modules.reminders.index', compact(
            'reminders',
            'tab',
            'search',
            'dueTotalCount',
            'todayCount',
            'overdueCount',
            'upcomingCount',
            'completedCount',
            'allCount'
        ));
    }

    /**
     * API endpoint to get due reminders count & dropdown preview for Pharmacist Header.
     */
    public function getDueCountApi()
    {
        $todayStr = Carbon::today()->format('Y-m-d');
        
        $dueReminders = CustomerReminder::whereIn('status', ['pending', 'due'])
            ->whereDate('reminder_date', '<=', $todayStr)
            ->orderBy('reminder_date', 'asc')
            ->limit(10)
            ->get();

        $count = CustomerReminder::whereIn('status', ['pending', 'due'])
            ->whereDate('reminder_date', '<=', $todayStr)
            ->count();

        $todayCount = CustomerReminder::whereIn('status', ['pending', 'due'])
            ->whereDate('reminder_date', '=', $todayStr)
            ->count();

        $overdueCount = CustomerReminder::whereIn('status', ['pending', 'due'])
            ->whereDate('reminder_date', '<', $todayStr)
            ->count();

        $items = $dueReminders->map(function($r) {
            return [
                'id' => $r->id,
                'customer_name' => $r->customer_name,
                'customer_mobile' => $r->customer_mobile,
                'reminder_days' => $r->reminder_days,
                'reminder_date' => indian_date($r->reminder_date, false),
                'due_text' => $r->getDueStatusText(),
                'is_overdue' => $r->isOverdue(),
                'bill_id' => $r->bill_id,
                'bill_no' => $r->bill ? $r->bill->bill_no : 'N/A',
                'view_bill_url' => $r->bill_id ? route('billing.show', $r->bill_id) : '#',
                'whatsapp_url' => $r->getWhatsAppUrl(),
            ];
        });

        return response()->json([
            'success' => true,
            'count' => $count,
            'today_count' => $todayCount,
            'overdue_count' => $overdueCount,
            'items' => $items,
        ]);
    }

    /**
     * Mark a customer reminder as completed.
     */
    public function markComplete($id)
    {
        $reminder = CustomerReminder::findOrFail($id);
        $reminder->update([
            'status' => 'completed',
            'completed_at' => Carbon::now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "✓ Follow-up reminder for {$reminder->customer_name} marked as completed.",
        ]);
    }

    /**
     * Cancel a customer reminder.
     */
    public function cancel($id)
    {
        $reminder = CustomerReminder::findOrFail($id);
        $reminder->update([
            'status' => 'cancelled',
        ]);

        return response()->json([
            'success' => true,
            'message' => "✓ Follow-up reminder for {$reminder->customer_name} cancelled.",
        ]);
    }
}
