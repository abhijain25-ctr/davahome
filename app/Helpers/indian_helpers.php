<?php

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

if (!function_exists('inr_format')) {
    /**
     * Format number as Indian Rupee (₹ 1,00,000.00).
     */
    function inr_format($amount, $showSymbol = true)
    {
        $amount = (float) $amount;
        $isNegative = $amount < 0;
        $amount = abs($amount);

        $exploded = explode('.', sprintf('%.2f', $amount));
        $num = $exploded[0];
        $dec = $exploded[1];

        if (strlen($num) > 3) {
            $lastThree = substr($num, -3);
            $rest = substr($num, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $formattedNum = $rest . ',' . $lastThree;
        } else {
            $formattedNum = $num;
        }

        $result = $formattedNum . '.' . $dec;
        if ($isNegative) {
            $result = '-' . $result;
        }

        return $showSymbol ? '₹ ' . $result : $result;
    }
}

if (!function_exists('indian_date')) {
    /**
     * Format date in DD-MM-YYYY format.
     */
    function indian_date($date, $withTime = false)
    {
        if (!$date) return '--';
        $timestamp = is_numeric($date) ? $date : strtotime($date);
        return $withTime ? date('d-m-Y h:i A', $timestamp) : date('d-m-Y', $timestamp);
    }
}

if (!function_exists('log_activity')) {
    /**
     * Log action to ActivityLog / Audit Trail.
     */
    function log_activity($module, $action, $description, $outletId = null)
    {
        try {
            $user = Auth::user();
            $resolvedOutletId = $outletId ?: ($user ? ($user->outlet_id ?: 1) : 1);
            ActivityLog::create([
                'user_id' => $user ? $user->id : null,
                'outlet_id' => $resolvedOutletId,
                'user_name' => $user ? $user->name : 'System',
                'user_role' => $user ? ($user->role_badge ?? $user->role ?? 'System') : 'System',
                'module' => $module,
                'action' => $action,
                'description' => $description,
                'ip_address' => request()->ip(),
            ]);
        } catch (\Exception $e) {
            // Silence logger errors to prevent blocking main transaction
        }
    }
}
