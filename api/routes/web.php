<?php

use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BedController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DischargeSummaryController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\InsuranceClaimController;
use App\Http\Controllers\InsurancePolicyController;
use App\Http\Controllers\InsuranceProviderController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LabOrderController;
use App\Http\Controllers\LabTestController;
use App\Http\Controllers\MedicalRecordController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientAllergyController;
use App\Http\Controllers\PatientChronicDiseaseController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgressNoteController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UxSettingsController;
use App\Http\Controllers\VisitController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['service' => 'HMS']));
Route::get('/session', SessionController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // UX Settings
    Route::get('/ux-settings', [UxSettingsController::class, 'edit'])->name('ux-settings.edit');
    Route::patch('/ux-settings', [UxSettingsController::class, 'update'])->name('ux-settings.update');
    Route::post('/ux-settings/reset', [UxSettingsController::class, 'reset'])->name('ux-settings.reset');

    // Patient routes - Receptionist, Doctor, Admin
    Route::middleware('role:admin,receptionist,doctor')->group(function () {
        Route::get('/patients/{patient}/history', [PatientController::class, 'history'])->name('patients.history');
        Route::resource('patients', PatientController::class);
    });

    // Doctor routes
    Route::middleware('role:admin,receptionist')->group(function () {
        Route::resource('doctors', DoctorController::class);
        Route::resource('departments', DepartmentController::class);
    });

    // Appointment routes
    Route::middleware('role:admin,receptionist,doctor')->group(function () {
        Route::resource('appointments', AppointmentController::class);
    });

    // Visit routes
    Route::middleware('role:admin,doctor,nurse')->group(function () {
        Route::resource('visits', VisitController::class);
    });

    // Medical records - Doctor, Admin
    Route::middleware('role:admin,doctor')->group(function () {
        Route::resource('medical-records', MedicalRecordController::class);
    });

    // Room and Bed routes
    Route::middleware('role:admin,nurse')->group(function () {
        Route::resource('rooms', RoomController::class);
        Route::resource('beds', BedController::class);
    });

    // Admission routes
    Route::middleware('role:admin,nurse,receptionist')->group(function () {
        Route::get('admissions/{admission}/discharge', [AdmissionController::class, 'discharge'])->name('admissions.discharge');
        Route::patch('admissions/{admission}/process-discharge', [AdmissionController::class, 'processDischarge'])->name('admissions.process-discharge');
        Route::resource('admissions', AdmissionController::class)->except(['edit', 'update']);
    });

    // Clinical Data routes
    Route::middleware('role:admin,doctor,nurse')->group(function () {
        Route::resource('discharge-summaries', DischargeSummaryController::class);
        Route::resource('patient-allergies', PatientAllergyController::class)->except(['show']);
        Route::resource('patient-chronic-diseases', PatientChronicDiseaseController::class)->except(['show']);
        Route::resource('progress-notes', ProgressNoteController::class);
    });

    // Medicine routes
    Route::middleware('role:admin,pharmacist,doctor')->group(function () {
        Route::resource('medicines', MedicineController::class);
    });

    // Stock Management routes
    Route::middleware('role:admin,pharmacist')->group(function () {
        Route::get('stock/report', [StockController::class, 'showStockReport'])->name('stock.report');
        Route::resource('stock', StockController::class)->except(['show', 'edit', 'update', 'destroy']);
    });

    // Prescription routes
    Route::middleware('role:admin,doctor,pharmacist')->group(function () {
        Route::post('prescriptions/{prescription}/dispense', [PrescriptionController::class, 'dispense'])->name('prescriptions.dispense');
        Route::resource('prescriptions', PrescriptionController::class)->except(['edit', 'update']);
    });

    // Lab test routes
    Route::middleware('role:admin,lab_staff')->group(function () {
        Route::resource('lab-tests', LabTestController::class);
    });

    // Lab order routes
    Route::middleware('role:admin,doctor,lab_staff')->group(function () {
        Route::get('lab-orders/{labOrder}/result', [LabOrderController::class, 'result'])->name('lab-orders.result');
        Route::post('lab-orders/{labOrder}/store-result', [LabOrderController::class, 'storeResult'])->name('lab-orders.store-result');
        Route::get('lab-orders/{labOrder}/print', [LabOrderController::class, 'printResult'])->name('lab-orders.print');
        Route::resource('lab-orders', LabOrderController::class)->except(['edit', 'update']);
    });

    // Invoice routes
    Route::middleware('role:admin,cashier,receptionist')->group(function () {
        Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
        Route::resource('invoices', InvoiceController::class)->except(['edit', 'update']);
    });

    // Payment routes
    Route::middleware('role:admin,cashier')->group(function () {
        Route::resource('payments', PaymentController::class)->except(['edit', 'update']);
    });

    // Insurance routes
    Route::middleware('role:admin,cashier,receptionist')->group(function () {
        Route::patch('insurance-claims/{insuranceClaim}/approve', [InsuranceClaimController::class, 'approve'])->name('insurance-claims.approve');
        Route::patch('insurance-claims/{insuranceClaim}/reject', [InsuranceClaimController::class, 'reject'])->name('insurance-claims.reject');
        Route::resource('insurance-claims', InsuranceClaimController::class)->except(['edit', 'update']);
        Route::resource('insurance-providers', InsuranceProviderController::class);
        Route::resource('insurance-policies', InsurancePolicyController::class);
    });

    // User management - Admin only
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class);
    });

    // Reports
    Route::middleware('role:admin,receptionist,cashier,doctor')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/patients', [ReportController::class, 'patientReport'])->name('reports.patients');
        Route::get('/reports/appointments', [ReportController::class, 'appointmentReport'])->name('reports.appointments');
        Route::get('/reports/revenue', [ReportController::class, 'revenueReport'])->name('reports.revenue');
        Route::get('/reports/medicines', [ReportController::class, 'medicineReport'])->name('reports.medicines');
        Route::get('/reports/lab', [ReportController::class, 'labReport'])->name('reports.lab');
        Route::get('/reports/insurance', [ReportController::class, 'insuranceReport'])->name('reports.insurance');
    });

    // Queue Management
    Route::middleware('role:admin,receptionist,doctor,nurse')->group(function () {
        Route::get('queue/dashboard', [QueueController::class, 'dashboard'])->name('queue.dashboard');
        Route::post('queue/call-next', [QueueController::class, 'callNext'])->name('queue.call-next');
        Route::post('queue/{ticket}/start-consultation', [QueueController::class, 'startConsultation'])->name('queue.start-consultation');
        Route::post('queue/{ticket}/complete', [QueueController::class, 'complete'])->name('queue.complete');
        Route::post('queue/{ticket}/skip', [QueueController::class, 'skip'])->name('queue.skip');
        Route::resource('queue', QueueController::class)->except(['show', 'edit', 'update', 'destroy']);
    });

    // Staff Schedules
    Route::middleware('role:admin,nurse')->group(function () {
        Route::get('schedules/calendar', [ScheduleController::class, 'calendar'])->name('schedules.calendar');
        Route::resource('schedules', ScheduleController::class)->except(['show']);
    });

    // Notifications
    Route::middleware('auth')->group(function () {
        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.mark-read');
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    });

    // Audit Logs - Admin only
    Route::middleware('role:admin')->group(function () {
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show');
    });

    // Suppliers - Admin only
    Route::middleware('role:admin')->group(function () {
        Route::resource('suppliers', SupplierController::class);
    });

    // Purchase Orders - Admin, Pharmacist
    Route::middleware('role:admin,pharmacist')->group(function () {
        Route::post('purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');
        Route::post('purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
        Route::resource('purchase-orders', PurchaseOrderController::class);
    });

    // Attendance - All staff (admin, doctor, nurse, pharmacist, lab_staff, cashier, receptionist)
    Route::middleware('role:admin,doctor,nurse,pharmacist,lab_staff,cashier,receptionist')->group(function () {
        Route::post('attendances/clock-in', [AttendanceController::class, 'clockIn'])->name('attendances.clock-in');
        Route::post('attendances/clock-out', [AttendanceController::class, 'clockOut'])->name('attendances.clock-out');
        Route::get('attendances', [AttendanceController::class, 'index'])->name('attendances.index');
        Route::middleware('role:admin')->group(function () {
            Route::resource('attendances', AttendanceController::class)->except(['index', 'show']);
        });
    });
});

require __DIR__.'/auth.php';
