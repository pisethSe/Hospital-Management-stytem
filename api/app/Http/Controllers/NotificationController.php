<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = NotificationLog::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate($this->perPage(request()));

        $unreadCount = NotificationLog::where('user_id', auth()->id())
            ->where('is_read', false)
            ->count();

        return response()->json(compact('notifications', 'unreadCount'));
    }

    public function markRead(NotificationLog $notification)
    {
        if ($notification->user_id === auth()->id()) {
            $notification->markAsRead();
        }

        return response()->json(['message' => __('Notification marked as read.')]);
    }

    public function markAllRead(): JsonResponse
    {
        NotificationLog::where('user_id', auth()->id())
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json(['message' => 'All notifications marked as read.']);
    }

    public function unreadCount(): JsonResponse
    {
        $count = NotificationLog::where('user_id', auth()->id())
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }

    public static function createAppointmentReminder(int $userId, int $appointmentId, string $doctorName, string $appointmentDate): NotificationLog
    {
        return NotificationLog::create([
            'user_id' => $userId,
            'type' => 'appointment_reminder',
            'title' => 'Appointment Reminder',
            'message' => "You have an appointment with Dr. {$doctorName} on {$appointmentDate}.",
            'url' => "/appointments/{$appointmentId}",
            'is_read' => false,
        ]);
    }

    public static function createUnpaidInvoiceAlert(int $userId, int $invoiceId, string $patientName, float $amount): NotificationLog
    {
        return NotificationLog::create([
            'user_id' => $userId,
            'type' => 'unpaid_invoice',
            'title' => 'Unpaid Invoice Alert',
            'message' => "Patient {$patientName} has an unpaid invoice of $".number_format($amount, 2).'.',
            'url' => "/invoices/{$invoiceId}",
            'is_read' => false,
        ]);
    }

    public static function createLowStockAlert(int $userId, int $medicineId, string $medicineName, int $currentStock): NotificationLog
    {
        return NotificationLog::create([
            'user_id' => $userId,
            'type' => 'low_stock',
            'title' => 'Low Stock Alert',
            'message' => "{$medicineName} is running low on stock. Current stock: {$currentStock} units.",
            'url' => "/medicines/{$medicineId}",
            'is_read' => false,
        ]);
    }

    public static function createDischargeNotice(int $userId, int $admissionId, string $patientName): NotificationLog
    {
        return NotificationLog::create([
            'user_id' => $userId,
            'type' => 'discharge_notice',
            'title' => 'Discharge Notice',
            'message' => "Patient {$patientName} has been discharged. Please review the discharge summary.",
            'url' => "/admissions/{$admissionId}",
            'is_read' => false,
        ]);
    }
}
