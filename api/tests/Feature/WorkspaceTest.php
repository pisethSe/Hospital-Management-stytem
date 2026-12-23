<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Bed;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PurchaseOrder;
use App\Models\QueueTicket;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::whereRole('admin')->firstOrFail());
    }

    public function test_every_admin_index_form_and_report_returns_json(): void
    {
        $this->withoutExceptionHandling();
        $this->getJson('/session')->assertOk()->assertJsonPath('user.role', 'admin');
        foreach (Route::getRoutes() as $route) {
            $url = $route->uri();
            if (! in_array('GET', $route->methods()) || ! in_array('auth', $route->middleware()) || str_contains($url, '{') || str_starts_with($url, 'verify-email')) {
                continue;
            }
            $this->getJson('/'.$url)->assertOk()->assertHeader('content-type', 'application/json');
        }
        foreach (['appointments', 'patients', 'visits', 'doctors', 'medicines', 'lab-tests', 'departments', 'rooms', 'beds', 'users', 'medical-records', 'suppliers', 'attendances', 'lab-orders', 'payments', 'invoices', 'prescriptions'] as $resource) {
            $items = collect($this->getJson('/'.$resource)->json())->first()['data'];
            $id = $items[0]['id'];
            if (Route::has($resource.'.show')) {
                $this->getJson("/$resource/$id")->assertOk();
            }
            if (Route::has($resource.'.edit')) {
                $this->getJson("/$resource/$id/edit")->assertOk();
            }
        }
        $this->getJson('/patients/1/history')->assertOk();
    }

    public function test_registration_booking_and_conflicting_slot(): void
    {
        $code = $this->getJson('/patients/create')->json('patientCode');
        $this->postJson('/patients', ['patient_code' => $code, 'first_name' => 'Dara', 'last_name' => 'Sok', 'gender' => 'other'])->assertOk();
        $p = Patient::wherePatientCode($code)->firstOrFail();
        $this->getJson('/patients?search=Dara')->assertJsonPath('patients.data.0.id', $p->id);
        $data = ['patient_id' => $p->id, 'doctor_id' => 1, 'appointment_date' => today()->addDays(6)->toDateString(), 'appointment_time' => '12:40'];
        $this->postJson('/appointments', $data)->assertOk();
        $this->postJson('/appointments', $data)->assertUnprocessable()->assertJsonValidationErrors(['appointment_time']);
        $this->getJson('/appointments?date='.$data['appointment_date'])->assertJsonPath('appointments.total', 1);
        $this->patchJson('/appointments/'.Appointment::max('id'), $data + ['status' => 'confirmed'])->assertOk();
    }

    public function test_visit_queue_lifecycle(): void
    {
        $this->postJson('/queue', ['patient_id' => 1, 'doctor_id' => 1, 'priority' => 5, 'category' => 'emergency'])->assertOk();
        $id = QueueTicket::max('id');
        $this->postJson('/queue/call-next')->assertOk();
        $this->assertDatabaseHas('queue_tickets', ['id' => $id, 'status' => 'called']);
        $this->postJson("/queue/$id/start-consultation")->assertOk();
        $this->postJson("/queue/$id/complete")->assertOk();
        $this->assertDatabaseHas('queue_tickets', ['id' => $id, 'status' => 'done']);
    }

    public function test_admission_reserves_a_matching_bed_until_discharge(): void
    {
        $data = ['admission_code' => 'AD-00001', 'patient_id' => 1, 'doctor_id' => 1, 'room_id' => 1, 'bed_id' => 1, 'admit_date' => today()->toDateString()];
        $this->postJson('/admissions', ['room_id' => 2] + $data)->assertUnprocessable();
        $this->postJson('/admissions', $data)->assertOk();
        $this->assertSame('occupied', Bed::find(1)->status);
        $this->patchJson('/admissions/'.Admission::max('id').'/process-discharge', ['discharge_date' => today()->toDateString()])->assertOk();
        $this->assertSame('available', Bed::find(1)->status);
    }

    public function test_invoice_settlement_and_overpayment(): void
    {
        $this->postJson('/invoices', ['patient_id' => 1, 'invoice_code' => 'INV-TEST', 'invoice_date' => today()->toDateString(), 'items' => [['item_type' => 'consultation', 'description' => 'Checkup', 'quantity' => 2, 'amount' => 10]]])->assertOk();
        $invoice = Invoice::whereInvoiceCode('INV-TEST')->firstOrFail();
        $data = ['invoice_id' => $invoice->id, 'payment_method' => 'cash', 'payment_date' => today()->toDateString()];
        $this->postJson('/payments', $data + ['amount' => 21])->assertUnprocessable();
        $this->postJson('/payments', $data + ['amount' => 20])->assertOk();
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_sign_in_restrictions_and_role_boundaries(): void
    {
        $this->postJson('/logout')->assertOk();
        $this->getJson('/patients')->assertUnauthorized();
        $this->postJson('/register')->assertForbidden();
        $user = User::whereRole('cashier')->first();
        $this->postJson('/login', ['email' => $user->email, 'password' => 'Hms-demo-2026'])->assertOk();
        $this->getJson('/session')->assertJsonPath('user.role', 'cashier');
        $this->getJson('/patients')->assertForbidden();
        $this->getJson('/invoices')->assertOk();
        $this->getJson('/dashboard')->assertJsonPath('recentPatients', []);
    }

    public function test_order_receipts_increment_stock_once_and_block_excess(): void
    {
        $stock = Medicine::find(1)->stock_qty;
        $this->postJson('/purchase-orders', [
            'supplier_id' => 1, 'order_date' => today()->toDateString(), 'order_code' => 'PO-TEST',
            'items' => [['medicine_id' => 1, 'unit_price' => 4, 'quantity' => 5]],
        ])->assertOk();
        $order = PurchaseOrder::whereOrderCode('PO-TEST')->firstOrFail();
        $item = $order->items()->firstOrFail();
        $receive = fn ($qty) => $this->postJson("/purchase-orders/{$order->id}/receive", ['items' => [$item->id => ['received_qty' => $qty]]]);
        $receive(2)->assertOk();
        $this->assertSame('partial', $order->fresh()->status);
        $receive(4)->assertUnprocessable();
        $receive(3)->assertOk();
        $this->assertSame('received', $order->fresh()->status);
        $this->assertSame($stock + 5, Medicine::find(1)->stock_qty);
    }

    public function test_linked_clinical_records_and_dispensing(): void
    {
        $visit = Visit::findOrFail(1);
        $link = ['visit_id' => 1, 'patient_id' => $visit->patient_id, 'doctor_id' => $visit->doctor_id];
        $this->postJson('/progress-notes', ['patient_id' => 3, 'note' => 'Review', 'type' => 'progress'] + $link)->assertJsonValidationErrors('visit_id');
        $this->postJson('/progress-notes', ['note' => 'Review', 'type' => 'progress'] + $link)->assertOk();
        $this->postJson('/lab-orders', ['order_code' => 'LO-TEST', 'order_date' => today()->toDateString(), 'tests' => [1]] + $link)->assertOk();
        $order = LabOrder::whereOrderCode('LO-TEST')->firstOrFail();
        $item = $order->items()->firstOrFail();
        $this->postJson("/lab-orders/{$order->id}/store-result", ['items' => [['id' => 1, 'result_value' => 'Test']]])->assertUnprocessable();
        $this->postJson("/lab-orders/{$order->id}/store-result", ['items' => [['id' => $item->id, 'result_value' => 'Test']]])->assertOk();
        $this->assertSame('completed', $order->fresh()->status);
        $stock = Medicine::find(1)->stock_qty;
        $this->postJson('/prescriptions', ['prescription_code' => 'RX-TEST', 'items' => [
            ['medicine_id' => 1, 'dosage' => 'Test', 'frequency' => 'Test', 'duration' => 'Test', 'quantity' => 2],
        ]] + $link)->assertOk();
        $id = Prescription::wherePrescriptionCode('RX-TEST')->firstOrFail()->id;
        $this->postJson("/prescriptions/$id/dispense")->assertOk();
        $this->postJson("/prescriptions/$id/dispense")->assertOk();
        $this->assertSame($stock - 2, Medicine::find(1)->stock_qty);
        $this->assertDatabaseHas('stock_movements', ['reference_id' => $id, 'reference_type' => 'prescription', 'quantity' => 2]);
    }

    public function test_staff_can_clock_in_but_only_admin_can_edit_attendance(): void
    {
        $user = User::factory()->create(['role' => 'nurse']);
        $this->actingAs($user);
        $this->postJson('/attendances/clock-in')->assertOk();
        $this->postJson('/attendances/clock-in')->assertUnprocessable();
        $this->postJson('/attendances/clock-out')->assertOk();
        $this->getJson('/attendances')->assertJsonPath('attendances.total', 1);
        $this->getJson('/attendances/create')->assertForbidden();
    }
}
