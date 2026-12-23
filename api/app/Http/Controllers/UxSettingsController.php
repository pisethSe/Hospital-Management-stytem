<?php

namespace App\Http\Controllers;

use App\Services\UxSettings;
use Illuminate\Http\Request;

class UxSettingsController extends Controller
{
    public function edit()
    {
        $user = auth()->user();
        $settings = $user->ux_settings ? json_decode($user->ux_settings, true) : [];
        $merged = UxSettings::merge($settings);

        return response()->json(compact('merged'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            // 1) General
            'language' => 'in:en,km',
            'theme' => 'in:light,dark,system',
            'font_size' => 'in:small,medium,large',
            'color_style' => 'in:blue,green,red,neutral',
            'sidebar_mode' => 'in:expanded,collapsed,auto_hide',
            'layout_mode' => 'in:default,compact,spacious',

            // 2) Dashboard
            'landing_page' => 'in:dashboard,patients,appointments,queue,billing,reports,admissions,medicines,lab-orders,invoices',
            'card_patients' => 'in:on,off',
            'card_appointments' => 'in:on,off',
            'card_admitted' => 'in:on,off',
            'card_revenue' => 'in:on,off',
            'card_unpaid' => 'in:on,off',
            'card_low_stock' => 'in:on,off',
            'chart_view' => 'in:daily,weekly,monthly',
            'quick_summary' => 'in:on,off',

            // 3) Navigation
            'menu_style' => 'in:sidebar,top_nav',
            'menu_behavior' => 'in:auto_collapse,always_expanded',
            'quick_access_add_patient' => 'in:on,off',
            'quick_access_new_appointment' => 'in:on,off',
            'quick_access_new_invoice' => 'in:on,off',
            'quick_access_dispense' => 'in:on,off',
            'recent_pages' => 'in:show,hide',
            'favorite_items' => 'nullable|array',

            // 4) Form
            'form_layout' => 'in:single_column,two_columns',
            'auto_save_draft' => 'in:on,off',
            'required_indicator' => 'in:asterisk,label',
            'inline_validation' => 'in:enable,disable',
            'confirm_before_submit' => 'in:on,off',
            'auto_focus_next' => 'in:on,off',
            'smart_defaults' => 'in:on,off',

            // 5) Table
            'rows_per_page' => 'integer|in:10,25,50,100',
            'default_sort' => 'in:latest_first,oldest_first,alphabetical',
            'sticky_header' => 'in:on,off',
            'search_bar_position' => 'in:top_left,top_right',
            'column_visibility' => 'in:all,custom',
            'table_mode' => 'in:normal,compact',

            // 6) Status
            'status_display' => 'in:color_badge,text_only,icon_text',
            'priority_colors' => 'nullable|array',
            'priority_colors.low' => 'in:green,blue,orange,red,gray',
            'priority_colors.normal' => 'in:green,blue,orange,red,gray',
            'priority_colors.urgent' => 'in:green,blue,orange,red,gray',
            'priority_colors.critical' => 'in:green,blue,orange,red,gray',
            'appointment_status_colors' => 'nullable|array',
            'appointment_status_colors.pending' => 'in:gray,blue,green,orange,red',
            'appointment_status_colors.confirmed' => 'in:gray,blue,green,orange,red',
            'appointment_status_colors.completed' => 'in:gray,blue,green,orange,red',
            'appointment_status_colors.cancelled' => 'in:gray,blue,green,orange,red',
            'admission_status_colors' => 'nullable|array',
            'admission_status_colors.active' => 'in:gray,blue,green,orange,red',
            'admission_status_colors.discharged' => 'in:gray,blue,green,orange,red',
            'payment_status_colors' => 'nullable|array',
            'payment_status_colors.paid' => 'in:gray,blue,green,orange,red',
            'payment_status_colors.unpaid' => 'in:gray,blue,green,orange,red',
            'payment_status_colors.partial' => 'in:gray,blue,green,orange,red',
            'payment_status_colors.refunded' => 'in:gray,blue,green,orange,red',
            'prescription_status_colors' => 'nullable|array',
            'prescription_status_colors.pending' => 'in:gray,blue,green,orange,red',
            'prescription_status_colors.dispensed' => 'in:gray,blue,green,orange,red',
            'prescription_status_colors.cancelled' => 'in:gray,blue,green,orange,red',

            // 7) Notifications
            'notification_type' => 'in:toast,modal,bell',
            'reminder_appointments' => 'in:on,off',
            'reminder_payments' => 'in:on,off',
            'reminder_low_stock' => 'in:on,off',
            'reminder_lab_results' => 'in:on,off',
            'sound_alert' => 'in:on,off',
            'auto_dismiss' => 'in:3,5,10,manual',

            // 9) Mobile
            'responsive_mode' => 'in:enable,disable',
            'large_touch_buttons' => 'in:on,off',
            'compact_cards' => 'in:on,off',
            'bottom_action_bar' => 'in:on,off',
            'tablet_forms' => 'in:on,off',

            // 10) Accessibility
            'high_contrast' => 'in:on,off',
            'large_text' => 'in:on,off',
            'keyboard_nav' => 'in:enable,disable',
            'clear_labels' => 'in:on,off',
            'error_summary' => 'in:show,hide',
            'readable_spacing' => 'in:on,off',

            // 11) Safety
            'confirm_delete' => 'in:on,off',
            'confirm_payment' => 'in:on,off',
            'confirm_discharge' => 'in:on,off',
            'confirm_cancel_invoice' => 'in:on,off',
            'warn_duplicate_patient' => 'in:on,off',
            'warn_low_stock_dispense' => 'in:on,off',

            // 12) Advanced
            'keyboard_shortcuts' => 'in:enable,disable',
            'recent_activity_panel' => 'in:show,hide',
            'saved_filters' => 'in:enable,disable',
            'pinned_actions_bar' => 'in:show,hide',
            'print_preview' => 'in:browser,system',
            'compact_mode' => 'in:on,off',
        ]);

        $user = auth()->user();
        $existing = $user->ux_settings ? json_decode($user->ux_settings, true) : [];
        $settings = array_merge($existing, $validated);

        if (isset($validated['language'])) {
            session(['locale' => $validated['language']]);
        }

        $user->ux_settings = json_encode($settings);
        $user->save();

        return response()->json(['message' => __('UX settings updated successfully.')]);
    }

    public function reset()
    {
        $user = auth()->user();
        $user->ux_settings = null;
        session()->forget('locale');
        $user->save();

        return response()->json(['message' => __('UX settings reset to defaults.')]);
    }
}
