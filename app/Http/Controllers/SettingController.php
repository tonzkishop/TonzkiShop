<?php

namespace App\Http\Controllers;

use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function index()
    {
        $settings = StoreSetting::getSettings();

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'store_name' => 'required|string|max:255',
            'business_email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            // Entered as a percentage (8 = 8%), stored as a fraction like sales.tax_rate
            'tax_rate' => 'required|numeric|min:0|max:100',
            'timezone' => 'required|string|max:50',
            'low_stock_alerts' => 'boolean',
            'weekly_sales_summary' => 'boolean',
            'auto_archive_orders' => 'boolean',
            // Appearance is per user, saved alongside the store settings
            'theme' => ['sometimes', 'string', Rule::in(User::THEMES)],
            'accent' => ['sometimes', 'string', Rule::in(User::ACCENTS)],
        ]);

        $request->user()->fill(Arr::only($validated, ['theme', 'accent']))->save();
        $validated = Arr::except($validated, ['theme', 'accent']);

        $validated['tax_rate'] = round($validated['tax_rate'] / 100, 4);

        // Set un-checked booleans to false
        $validated['low_stock_alerts'] = $request->has('low_stock_alerts');
        $validated['weekly_sales_summary'] = $request->has('weekly_sales_summary');
        $validated['auto_archive_orders'] = $request->has('auto_archive_orders');

        $settings = StoreSetting::getSettings();
        $settings->update($validated);

        return redirect()->route('settings.index')->with('success', 'Settings updated successfully.');
    }
}
