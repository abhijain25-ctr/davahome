<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /**
     * Display Store Settings.
     */
    public function index()
    {
        $settings = [
            'store_logo' => Setting::get('store_logo'),
            'store_name' => Setting::get('store_name', 'DAVAHOME Central Pharmacy'),
            'tagline' => Setting::get('tagline', 'The Generic Pharmacy'),
            'drug_license' => Setting::get('drug_license', 'DL-2026-98124'),
            'address' => Setting::get('address', '123 Health Avenue, Medical Zone'),
            'receipt_size' => Setting::get('receipt_size', '80mm'),
            'auto_print' => Setting::get('auto_print', '1'),
        ];

        $posControls = [
            'allow_pharmacist_discount_edit' => Setting::get('allow_pharmacist_discount_edit', '0'),
            'allow_pharmacist_custom_price' => Setting::get('allow_pharmacist_custom_price', '0'),
            'allow_pharmacist_delete_item' => Setting::get('allow_pharmacist_delete_item', '1'),
            'allow_pharmacist_credit_sale' => Setting::get('allow_pharmacist_credit_sale', '1'),
            'allow_pharmacist_hold_bill' => Setting::get('allow_pharmacist_hold_bill', '0'),
            'allow_pharmacist_bill_reprint' => Setting::get('allow_pharmacist_bill_reprint', '1'),
            'allow_pharmacist_whatsapp_send' => Setting::get('allow_pharmacist_whatsapp_send', '1'),
            'require_customer_phone' => Setting::get('require_customer_phone', '1'),
            'require_doctor_name' => Setting::get('require_doctor_name', '0'),
            'enable_smart_doctor_default' => Setting::get('enable_smart_doctor_default', '1'),
            'allow_negative_stock_sale' => Setting::get('allow_negative_stock_sale', '0'),
            'fefo_strict_enforcement' => Setting::get('fefo_strict_enforcement', '1'),
            'allow_expired_batch_sale' => Setting::get('allow_expired_batch_sale', '0'),
            'show_schedule_h_warning' => Setting::get('show_schedule_h_warning', '1'),
            'show_store_qr_code' => Setting::get('show_store_qr_code', '1'),
        ];

        return view('modules.settings.index', compact('settings', 'posControls'));
    }

    /**
     * Save/Update Store Settings and Logo Upload.
     */
    public function update(Request $request)
    {
        $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'tagline' => ['required', 'string', 'max:255'],
            'drug_license' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'store_logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg,webp', 'max:2048'],
        ]);

        // Handle Store Logo Upload
        if ($request->hasFile('store_logo')) {
            $file = $request->file('store_logo');
            $fileName = 'davahome_logo_' . time() . '.' . $file->getClientOriginalExtension();
            
            // Ensure public uploads directory exists
            $destinationPath = public_path('uploads');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            // Remove old logo if exists
            $oldLogo = Setting::get('store_logo');
            if ($oldLogo && file_exists(public_path($oldLogo))) {
                @unlink(public_path($oldLogo));
            }

            $file->move($destinationPath, $fileName);
            Setting::set('store_logo', 'uploads/' . $fileName);
        }

        Setting::set('store_name', $request->input('store_name'));
        Setting::set('tagline', $request->input('tagline'));
        Setting::set('drug_license', $request->input('drug_license'));
        Setting::set('address', $request->input('address'));
        Setting::set('receipt_size', $request->input('receipt_size', '80mm'));
        Setting::set('auto_print', $request->has('auto_print') ? '1' : '0');
        Setting::set('whatsapp_sender_number', $request->input('whatsapp_sender_number', '9876543210'));
        Setting::set('session_timeout_minutes', (string) max(1, (int) $request->input('session_timeout_minutes', '15')));

        // Save Pharmacist POS Controls
        $toggleKeys = [
            'allow_pharmacist_discount_edit',
            'allow_pharmacist_custom_price',
            'allow_pharmacist_delete_item',
            'allow_pharmacist_credit_sale',
            'allow_pharmacist_hold_bill',
            'allow_pharmacist_bill_reprint',
            'allow_pharmacist_whatsapp_send',
            'require_customer_phone',
            'require_doctor_name',
            'enable_smart_doctor_default',
            'allow_negative_stock_sale',
            'fefo_strict_enforcement',
            'allow_expired_batch_sale',
            'show_schedule_h_warning',
            'show_store_qr_code',
        ];

        foreach ($toggleKeys as $key) {
            Setting::set($key, $request->has($key) ? '1' : '0');
        }

        return redirect()->route('settings.index')
            ->with('success', 'Store settings and brand configuration updated successfully!');
    }

    /**
     * Remove official logo and revert to text-only brand mode.
     */
    public function removeLogo()
    {
        $logoFile = Setting::get('store_logo');

        if ($logoFile && file_exists(public_path($logoFile))) {
            @unlink(public_path($logoFile));
        }

        Setting::remove('store_logo');

        return redirect()->route('settings.index')
            ->with('success', 'Logo removed. Brand reverted to default text mode: DAVAHOME - The Generic Pharmacy');
    }
}
