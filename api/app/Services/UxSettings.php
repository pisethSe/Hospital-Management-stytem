<?php

namespace App\Services;

use Illuminate\Support\Arr;

class UxSettings
{
    const DEFAULTS = [
        // 1) General (6)
        'language' => 'en',
        'theme' => 'light',
        'font_size' => 'medium',
        'color_style' => 'blue',
        'sidebar_mode' => 'expanded',
        'layout_mode' => 'default',

        // 2) Dashboard (8)
        'landing_page' => 'dashboard',
        'card_patients' => 'on',
        'card_appointments' => 'on',
        'card_admitted' => 'on',
        'card_revenue' => 'on',
        'card_unpaid' => 'off',
        'card_low_stock' => 'off',
        'chart_view' => 'daily',
        'quick_summary' => 'on',

        // 3) Navigation (7)
        'menu_style' => 'sidebar',
        'menu_behavior' => 'auto_collapse',
        'quick_access_add_patient' => 'off',
        'quick_access_new_appointment' => 'off',
        'quick_access_new_invoice' => 'off',
        'quick_access_dispense' => 'off',
        'recent_pages' => 'show',
        'favorite_items' => [],

        // 4) Form (7)
        'form_layout' => 'two_columns',
        'auto_save_draft' => 'off',
        'required_indicator' => 'asterisk',
        'inline_validation' => 'enable',
        'confirm_before_submit' => 'on',
        'auto_focus_next' => 'on',
        'smart_defaults' => 'on',

        // 5) Table (6)
        'rows_per_page' => 25,
        'default_sort' => 'latest_first',
        'sticky_header' => 'on',
        'search_bar_position' => 'top_right',
        'column_visibility' => 'all',
        'table_mode' => 'normal',

        // 6) Status (5 groups)
        'status_display' => 'color_badge',
        'priority_colors' => ['low' => 'green', 'normal' => 'blue', 'urgent' => 'orange', 'critical' => 'red'],
        'appointment_status_colors' => ['pending' => 'gray', 'confirmed' => 'blue', 'completed' => 'green', 'cancelled' => 'red'],
        'admission_status_colors' => ['active' => 'green', 'discharged' => 'gray'],
        'payment_status_colors' => ['paid' => 'green', 'unpaid' => 'red', 'partial' => 'orange', 'refunded' => 'blue'],
        'prescription_status_colors' => ['pending' => 'orange', 'dispensed' => 'green', 'cancelled' => 'red'],

        // 7) Notifications (6)
        'notification_type' => 'toast',
        'reminder_appointments' => 'on',
        'reminder_payments' => 'on',
        'reminder_low_stock' => 'on',
        'reminder_lab_results' => 'on',
        'sound_alert' => 'off',
        'auto_dismiss' => '5',

        // 8) Role-based
        'role_views' => [],

        // 9) Mobile (5)
        'responsive_mode' => 'enable',
        'large_touch_buttons' => 'off',
        'compact_cards' => 'off',
        'bottom_action_bar' => 'off',
        'tablet_forms' => 'off',

        // 10) Accessibility (6)
        'high_contrast' => 'off',
        'large_text' => 'off',
        'keyboard_nav' => 'enable',
        'clear_labels' => 'on',
        'error_summary' => 'show',
        'readable_spacing' => 'off',

        // 11) Safety (6)
        'confirm_delete' => 'on',
        'confirm_payment' => 'on',
        'confirm_discharge' => 'on',
        'confirm_cancel_invoice' => 'on',
        'warn_duplicate_patient' => 'on',
        'warn_low_stock_dispense' => 'on',

        // 12) Advanced (6)
        'keyboard_shortcuts' => 'disable',
        'recent_activity_panel' => 'show',
        'saved_filters' => 'enable',
        'pinned_actions_bar' => 'hide',
        'print_preview' => 'system',
        'compact_mode' => 'off',
    ];

    public static function defaults(): array
    {
        return self::DEFAULTS;
    }

    public static function get(?array $settings, string $key, mixed $default = null): mixed
    {
        return Arr::get($settings ?? [], $key, $default ?? Arr::get(self::DEFAULTS, $key));
    }

    public static function merge(?array $saved): array
    {
        return array_merge(self::DEFAULTS, $saved ?? []);
    }

    // ---- General helpers ----

    public static function themeClass(?array $settings): string
    {
        return match (self::get($settings, 'theme')) {
            'dark' => 'dark-mode',
            'system' => 'system-mode',
            default => '',
        };
    }

    public static function fontSizeClass(?array $settings): string
    {
        return match (self::get($settings, 'font_size')) {
            'small' => 'font-small',
            'large' => 'font-large',
            default => '',
        };
    }

    public static function colorStyleClass(?array $settings): string
    {
        return match (self::get($settings, 'color_style')) {
            'green' => 'color-green',
            'red' => 'color-red',
            'neutral' => 'color-neutral',
            default => '',
        };
    }

    public static function sidebarCollapsed(?array $settings): bool
    {
        return self::get($settings, 'sidebar_mode') === 'collapsed';
    }

    public static function sidebarAutoHide(?array $settings): bool
    {
        return self::get($settings, 'sidebar_mode') === 'auto_hide';
    }

    public static function layoutMode(?array $settings): string
    {
        return self::get($settings, 'layout_mode');
    }

    // ---- Dashboard helpers ----

    public static function landingPage(?array $settings): string
    {
        return self::get($settings, 'landing_page');
    }

    public static function showDashboardCard(?array $settings, string $card): bool
    {
        return self::get($settings, 'card_'.$card) === 'on';
    }

    // ---- Table helpers ----

    public static function rowsPerPage(?array $settings): int
    {
        return (int) self::get($settings, 'rows_per_page', 25);
    }

    public static function stickyHeader(?array $settings): bool
    {
        return self::get($settings, 'sticky_header') === 'on';
    }

    public static function tableMode(?array $settings): string
    {
        return self::get($settings, 'table_mode');
    }

    // ---- Navigation helpers ----

    public static function menuStyle(?array $settings): string
    {
        return self::get($settings, 'menu_style');
    }

    public static function recentPages(?array $settings): bool
    {
        return self::get($settings, 'recent_pages') === 'show';
    }

    // ---- Notifications helpers ----

    public static function soundEnabled(?array $settings): bool
    {
        return self::get($settings, 'sound_alert') === 'on';
    }

    public static function autoDismiss(?array $settings): int
    {
        $val = self::get($settings, 'auto_dismiss', '5');

        return $val === 'manual' ? 0 : (int) $val;
    }

    // ---- Safety helpers ----

    public static function confirmOnDelete(?array $settings): bool
    {
        return self::get($settings, 'confirm_delete') === 'on';
    }

    public static function confirmOnPayment(?array $settings): bool
    {
        return self::get($settings, 'confirm_payment') === 'on';
    }

    public static function confirmOnDischarge(?array $settings): bool
    {
        return self::get($settings, 'confirm_discharge') === 'on';
    }

    public static function confirmOnCancelInvoice(?array $settings): bool
    {
        return self::get($settings, 'confirm_cancel_invoice') === 'on';
    }

    public static function warnDuplicatePatient(?array $settings): bool
    {
        return self::get($settings, 'warn_duplicate_patient') === 'on';
    }

    public static function warnLowStockDispense(?array $settings): bool
    {
        return self::get($settings, 'warn_low_stock_dispense') === 'on';
    }

    // ---- Accessibility helpers ----

    public static function highContrast(?array $settings): bool
    {
        return self::get($settings, 'high_contrast') === 'on';
    }

    public static function largeText(?array $settings): bool
    {
        return self::get($settings, 'large_text') === 'on';
    }

    public static function errorSummary(?array $settings): bool
    {
        return self::get($settings, 'error_summary') === 'show';
    }

    // ---- Mobile helpers ----

    public static function touchButtons(?array $settings): bool
    {
        return self::get($settings, 'large_touch_buttons') === 'on';
    }

    public static function bottomActionBar(?array $settings): bool
    {
        return self::get($settings, 'bottom_action_bar') === 'on';
    }

    // ---- Advanced helpers ----

    public static function compactMode(?array $settings): bool
    {
        return self::get($settings, 'compact_mode') === 'on';
    }

    public static function pinnedActionsBar(?array $settings): bool
    {
        return self::get($settings, 'pinned_actions_bar') === 'show';
    }

    public static function keyboardShortcuts(?array $settings): bool
    {
        return self::get($settings, 'keyboard_shortcuts') === 'enable';
    }

    public static function savedFilters(?array $settings): bool
    {
        return self::get($settings, 'saved_filters') === 'enable';
    }

    // ---- Role defaults ----

    public static function roleDefaults(string $role): array
    {
        $map = [
            'admin' => [
                'theme' => 'system',
                'sidebar_mode' => 'expanded',
                'layout_mode' => 'compact',
                'rows_per_page' => 50,
                'table_mode' => 'compact',
                'card_unpaid' => 'on',
                'card_low_stock' => 'on',
                'compact_mode' => 'on',
                'keyboard_shortcuts' => 'enable',
                'saved_filters' => 'enable',
                'quick_access_add_patient' => 'on',
                'quick_access_new_appointment' => 'on',
                'quick_access_new_invoice' => 'on',
                'quick_access_dispense' => 'on',
            ],
            'receptionist' => [
                'font_size' => 'large',
                'landing_page' => 'queue',
                'sidebar_mode' => 'expanded',
                'form_layout' => 'single_column',
                'auto_focus_next' => 'on',
                'smart_defaults' => 'on',
                'rows_per_page' => 25,
                'sticky_header' => 'on',
                'large_touch_buttons' => 'on',
                'sound_alert' => 'on',
                'card_appointments' => 'on',
                'card_patients' => 'on',
                'card_admitted' => 'off',
                'card_revenue' => 'off',
                'quick_access_add_patient' => 'on',
                'quick_access_new_appointment' => 'on',
            ],
            'doctor' => [
                'theme' => 'light',
                'landing_page' => 'appointments',
                'form_layout' => 'two_columns',
                'inline_validation' => 'enable',
                'rows_per_page' => 25,
                'default_sort' => 'oldest_first',
                'card_appointments' => 'on',
                'card_admitted' => 'on',
                'card_patients' => 'off',
                'card_revenue' => 'off',
                'reminder_appointments' => 'on',
                'reminder_lab_results' => 'on',
                'quick_access_dispense' => 'on',
            ],
            'nurse' => [
                'theme' => 'light',
                'landing_page' => 'admissions',
                'card_admitted' => 'on',
                'card_appointments' => 'on',
                'sticky_header' => 'on',
                'reminder_appointments' => 'on',
                'sound_alert' => 'on',
                'confirm_discharge' => 'on',
            ],
            'pharmacist' => [
                'theme' => 'light',
                'landing_page' => 'medicines',
                'rows_per_page' => 50,
                'default_sort' => 'alphabetical',
                'card_low_stock' => 'on',
                'reminder_low_stock' => 'on',
                'sound_alert' => 'on',
                'warn_low_stock_dispense' => 'on',
                'compact_mode' => 'on',
                'quick_access_dispense' => 'on',
            ],
            'lab_staff' => [
                'theme' => 'light',
                'landing_page' => 'lab-orders',
                'form_layout' => 'single_column',
                'default_sort' => 'oldest_first',
                'reminder_lab_results' => 'on',
                'sound_alert' => 'off',
            ],
            'cashier' => [
                'theme' => 'light',
                'landing_page' => 'invoices',
                'sticky_header' => 'on',
                'card_revenue' => 'on',
                'card_unpaid' => 'on',
                'reminder_payments' => 'on',
                'confirm_payment' => 'on',
                'confirm_cancel_invoice' => 'on',
                'quick_access_new_invoice' => 'on',
            ],
            'manager' => [
                'theme' => 'system',
                'sidebar_mode' => 'collapsed',
                'landing_page' => 'reports',
                'chart_view' => 'monthly',
                'rows_per_page' => 50,
                'table_mode' => 'compact',
                'card_unpaid' => 'on',
                'compact_mode' => 'on',
                'keyboard_shortcuts' => 'enable',
                'saved_filters' => 'enable',
                'recent_activity_panel' => 'show',
            ],
        ];

        return $map[$role] ?? [];
    }
}
