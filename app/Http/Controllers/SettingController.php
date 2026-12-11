<?php

namespace App\Http\Controllers;

use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(Request $request): View
    {
        $settings = $request->user()->can('manage-shop') ? StoreSetting::getSettings() : null;
        $notificationPreferences = $request->user()->notification_preferences ?? [];

        // User management list (admins only); the signed-in admin comes first
        $users = $request->user()->can('manage-shop')
            ? User::query()
                ->orderByRaw('id = ? desc', [$request->user()->id])
                ->orderByDesc('is_active')
                ->orderByRaw("role = 'admin' desc")
                ->orderBy('name')
                ->get()
            : collect();

        return view('settings.index', compact('settings', 'notificationPreferences', 'users'));
    }

    public function update(Request $request): RedirectResponse
    {
        if ($request->user()->cannot('manage-shop')) {
            return $this->updatePersonalPreferences($request);
        }

        $validated = $request->validate([
            'store_name' => 'required|string|max:255',
            'business_email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            // Entered as a percentage (8 = 8%), stored as a fraction like sales.tax_rate
            'tax_rate' => 'required|numeric|min:0|max:100',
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
        $validated['low_stock_alerts'] = $request->boolean('low_stock_alerts');
        $validated['weekly_sales_summary'] = $request->boolean('weekly_sales_summary');
        $validated['auto_archive_orders'] = $request->boolean('auto_archive_orders');

        $settings = StoreSetting::getSettings();
        $settings->update($validated);

        return redirect()->route('settings.index')->with('success', 'Settings updated successfully.');
    }

    private function updatePersonalPreferences(Request $request): RedirectResponse
    {
        abort_if($request->hasAny([
            'store_name', 'business_email', 'address', 'tax_rate', 'timezone',
            'weekly_sales_summary', 'auto_archive_orders', 'role', 'is_active',
        ]), 403);

        $validated = $request->validate([
            'low_stock_alerts' => ['sometimes', 'boolean'],
            'transaction_alerts' => ['sometimes', 'boolean'],
            'theme' => ['sometimes', 'string', Rule::in(User::THEMES)],
            'accent' => ['sometimes', 'string', Rule::in(User::ACCENTS)],
        ]);

        $request->user()->fill(Arr::only($validated, ['theme', 'accent']));
        $request->user()->notification_preferences = [
            'low_stock_alerts' => $request->boolean('low_stock_alerts'),
            'transaction_alerts' => $request->boolean('transaction_alerts'),
        ];
        $request->user()->save();

        return redirect()->route('settings.index')->with('success', 'Your preferences and appearance were saved.');
    }
}
