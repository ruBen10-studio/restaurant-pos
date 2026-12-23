<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ShopSetting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        return view('admin.settings.index', [
            'settings' => [
                'shop_name' => ShopSetting::getValue('shop_name', 'Roast & Bean Coffee Co.'),
                'shop_tagline' => ShopSetting::getValue('shop_tagline', ''),
                'shop_address' => ShopSetting::getValue('shop_address', ''),
                'shop_phone' => ShopSetting::getValue('shop_phone', ''),
                'currency_symbol' => ShopSetting::getValue('currency_symbol', '₱'),
                'service_charge_percent' => ShopSetting::getValue('service_charge_percent', '0'),
                'receipt_footer' => ShopSetting::getValue('receipt_footer', ''),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'shop_tagline' => ['nullable', 'string', 'max:255'],
            'shop_address' => ['nullable', 'string', 'max:255'],
            'shop_phone' => ['nullable', 'string', 'max:60'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'service_charge_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'receipt_footer' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($validated as $key => $value) {
            ShopSetting::setValue($key, (string) ($value ?? ''), 'general');
        }

        ActivityLog::record('settings.updated', null, ['keys' => array_keys($validated)]);

        return back()->with('success', 'Shop settings updated.');
    }
}
