<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Attendance;
use App\Models\Bed;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\LabTest;
use App\Models\MedicalRecord;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\QueueTicket;
use App\Models\Room;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || User::exists()) {
            throw new \RuntimeException('Demo seeding requires an empty local or test installation.');
        }
        $admin = User::create([
            'name' => 'Piseth Se',
            'email' => 'admin@hms.test',
            'password' => Hash::make('Hms-demo-2026'),
            'role' => 'admin',
            'phone' => '01700000001',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Sarah Reception',
            'email' => 'receptionist@hms.test',
            'password' => Hash::make('Hms-demo-2026'),
            'role' => 'receptionist',
            'phone' => '01700000002',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Lisa Front Desk',
            'email' => 'receptionist2@hms.test',
            'password' => Hash::make('Hms-demo-2026'),
            'role' => 'receptionist',
            'phone' => '01700000003',
            'is_active' => true,
        ]);

        $doctorUser1 = User::create([
            'name' => 'Dr. Ahmed Rahman',
            'email' => 'doctor1@hms.test',
            'password' => Hash::make('Hms-demo-2026'),
            'role' => 'doctor',
            'phone' => '01700000010',
            'is_active' => true,
        ]);

        $doctorUser2 = User::create([
            'name' => 'Dr. Fatima Khan',
            'email' => 'doctor2@hms.test',
            'password' => Hash::make('Hms-demo-2026'),
            'role' => 'doctor',
            'phone' => '01700000011',
            'is_active' => true,
        ]);

        $doctorUser3 = User::create([
            'name' => 'Dr. Mohammad Ali',
            'email' => 'doctor3@hms.test',
            'password' => Hash::make('Hms-demo-2026'),
            'role' => 'doctor',
            'phone' => '01700000012',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Nurse Jahan',
            'email' => 'nurse@hms.test',
            'password' => Hash::make('Hms-demo-2026'),
            'role' => 'nurse',
            'phone' => '01700000020',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Pharmacist Rahim',
            'email' => 'pharmacist@hms.test',
            'password' => Hash::make('Hms-demo-2026'),
            'role' => 'pharmacist',
            'phone' => '01700000030',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Pharmacist Karim',
            'email' => 'pharmacist2@hms.test',
            'password' => Hash::make('Hms-demo-2026'),
            'role' => 'pharmacist',
            'phone' => '01700000031',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Lab Tech Salam',
            'email' => 'labstaff@hms.test',
            'password' => Hash::make('Hms-demo-2026'),
            'role' => 'lab_staff',
            'phone' => '01700000040',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Lab Tech Nasir',
            'email' => 'labstaff2@hms.test',
            'password' => Hash::make('Hms-demo-2026'),
            'role' => 'lab_staff',
            'phone' => '01700000041',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Cashier Monir',
            'email' => 'cashier@hms.test',
            'password' => Hash::make('Hms-demo-2026'),
            'role' => 'cashier',
            'phone' => '01700000050',
            'is_active' => true,
        ]);

        // Departments
        $departments = [];
        $deptData = [
            ['name' => 'Cardiology', 'description' => 'Heart and cardiovascular system', 'head' => 'Dr. Ahmed Rahman', 'phone' => '017-1001'],
            ['name' => 'Neurology', 'description' => 'Brain and nervous system', 'head' => 'Dr. Fatima Khan', 'phone' => '017-1002'],
            ['name' => 'Orthopedics', 'description' => 'Bones, joints, and muscles', 'head' => 'Dr. Mohammad Ali', 'phone' => '017-1003'],
            ['name' => 'Pediatrics', 'description' => 'Medical care for infants and children', 'head' => 'Dr. Amina Begum', 'phone' => '017-1004'],
            ['name' => 'General Medicine', 'description' => 'General health care and treatment', 'head' => 'Dr. Rashid Hassan', 'phone' => '017-1005'],
            ['name' => 'Surgery', 'description' => 'Surgical procedures and operations', 'head' => 'Dr. Kamal Hossain', 'phone' => '017-1006'],
            ['name' => 'Emergency', 'description' => 'Emergency and critical care', 'head' => 'Dr. Nabil Shah', 'phone' => '017-1007'],
            ['name' => 'Dermatology', 'description' => 'Skin, hair, and nail conditions', 'head' => 'Dr. Sadia Islam', 'phone' => '017-1008'],
        ];

        foreach ($deptData as $d) {
            $departments[] = Department::create($d);
        }

        // Doctors
        $doc1 = Doctor::create([
            'user_id' => $doctorUser1->id,
            'department_id' => $departments[0]->id,
            'doctor_code' => 'DOC0001',
            'specialization' => 'Interventional Cardiology',
            'qualification' => 'MBBS, MD (Cardiology)',
            'consultation_fee' => 1500,
            'schedule' => 'Sun-Wed: 9AM-2PM',
        ]);

        $doc2 = Doctor::create([
            'user_id' => $doctorUser2->id,
            'department_id' => $departments[1]->id,
            'doctor_code' => 'DOC0002',
            'specialization' => 'Clinical Neurology',
            'qualification' => 'MBBS, MD (Neurology)',
            'consultation_fee' => 2000,
            'schedule' => 'Sun-Thu: 10AM-3PM',
        ]);

        $doc3 = Doctor::create([
            'user_id' => $doctorUser3->id,
            'department_id' => $departments[4]->id,
            'doctor_code' => 'DOC0003',
            'specialization' => 'Internal Medicine',
            'qualification' => 'MBBS, FCPS (Medicine)',
            'consultation_fee' => 1000,
            'schedule' => 'Sat-Wed: 8AM-1PM',
        ]);

        // Patients
        $patients = [];
        $firstNames = ['John', 'Maria', 'Ahmed', 'Fatima', 'Karim', 'Amina', 'Rashid', 'Salma', 'Omar', 'Nadia',
            'Hassan', 'Rina', 'Tariq', 'Maliha', 'Jamal', 'Farah', 'Imran', 'Taslima', 'Babul', 'Nargis',
            'Sohel', 'Shirin', 'Anis', 'Mona', 'Rafiq'];
        $lastNames = ['Smith', 'Ahmed', 'Khan', 'Begum', 'Hossain', 'Islam', 'Rahman', 'Chowdhury', 'Haque', 'Uddin',
            'Miah', 'Sheikh', 'Das', 'Akter', 'Biswas', 'Paul', 'Rana', 'Sarkar', 'Mondol', 'Ghosh',
            'Ali', 'Mirza', 'Hoque', 'Patel', 'Chowdhury'];
        $bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        $cities = ['Dhaka', 'Chittagong', 'Sylhet', 'Rajshahi', 'Khulna', 'Barishal', 'Rangpur', 'Mymensingh'];

        for ($i = 0; $i < 25; $i++) {
            $patients[] = Patient::create([
                'patient_code' => 'PT-'.str_pad($i + 1, 5, '0', STR_PAD_LEFT),
                'first_name' => $firstNames[$i % count($firstNames)],
                'last_name' => $lastNames[$i % count($lastNames)],
                'date_of_birth' => Carbon::now()->subYears(rand(5, 70))->subDays(rand(0, 365)),
                'gender' => $i % 2 === 0 ? 'male' : 'female',
                'blood_group' => $bloodGroups[array_rand($bloodGroups)],
                'phone' => '017'.str_pad((string) rand(10000000, 99999999), 8, '0', STR_PAD_LEFT),
                'email' => strtolower($firstNames[$i % count($firstNames)]).($i + 1).'@example.test',
                'address' => rand(1, 200).' '.['Road', 'Street', 'Lane'][array_rand([0, 1, 2])].' '.rand(1, 50),
                'city' => $cities[array_rand($cities)],
                'emergency_contact_name' => 'Emergency Contact '.($i + 1),
                'emergency_contact_phone' => '018'.str_pad((string) rand(10000000, 99999999), 8, '0', STR_PAD_LEFT),
                'insurance_provider' => $i % 3 === 0 ? 'Health Insurance Ltd.' : null,
                'insurance_number' => $i % 3 === 0 ? 'INS-'.rand(10000, 99999) : null,
            ]);
        }

        // Medicines
        $medicines = [];
        $medicineData = [
            ['medicine_name' => 'Paracetamol 500mg', 'category' => 'Analgesic', 'unit_price' => 5, 'stock_qty' => 500, 'dosage_form' => 'Tablet', 'strength' => '500mg'],
            ['medicine_name' => 'Amoxicillin 250mg', 'category' => 'Antibiotic', 'unit_price' => 15, 'stock_qty' => 300, 'dosage_form' => 'Capsule', 'strength' => '250mg'],
            ['medicine_name' => 'Metformin 500mg', 'category' => 'Antidiabetic', 'unit_price' => 10, 'stock_qty' => 250, 'dosage_form' => 'Tablet', 'strength' => '500mg'],
            ['medicine_name' => 'Amlodipine 5mg', 'category' => 'Antihypertensive', 'unit_price' => 12, 'stock_qty' => 200, 'dosage_form' => 'Tablet', 'strength' => '5mg'],
            ['medicine_name' => 'Omeprazole 20mg', 'category' => 'Antacid', 'unit_price' => 8, 'stock_qty' => 180, 'dosage_form' => 'Capsule', 'strength' => '20mg'],
            ['medicine_name' => 'Cetirizine 10mg', 'category' => 'Antiallergic', 'unit_price' => 6, 'stock_qty' => 150, 'dosage_form' => 'Tablet', 'strength' => '10mg'],
            ['medicine_name' => 'Ibuprofen 400mg', 'category' => 'Analgesic', 'unit_price' => 7, 'stock_qty' => 400, 'dosage_form' => 'Tablet', 'strength' => '400mg'],
            ['medicine_name' => 'Azithromycin 500mg', 'category' => 'Antibiotic', 'unit_price' => 25, 'stock_qty' => 5, 'dosage_form' => 'Tablet', 'strength' => '500mg'],
            ['medicine_name' => 'Losartan 50mg', 'category' => 'Antihypertensive', 'unit_price' => 18, 'stock_qty' => 120, 'dosage_form' => 'Tablet', 'strength' => '50mg'],
            ['medicine_name' => 'Pantoprazole 40mg', 'category' => 'Antacid', 'unit_price' => 14, 'stock_qty' => 8, 'dosage_form' => 'Tablet', 'strength' => '40mg'],
            ['medicine_name' => 'Doxycycline 100mg', 'category' => 'Antibiotic', 'unit_price' => 20, 'stock_qty' => 160, 'dosage_form' => 'Capsule', 'strength' => '100mg'],
            ['medicine_name' => 'Ciprofloxacin 500mg', 'category' => 'Antibiotic', 'unit_price' => 22, 'stock_qty' => 90, 'dosage_form' => 'Tablet', 'strength' => '500mg'],
            ['medicine_name' => 'Salbutamol Inhaler', 'category' => 'Respiratory', 'unit_price' => 150, 'stock_qty' => 30, 'dosage_form' => 'Inhaler', 'strength' => '100mcg'],
            ['medicine_name' => 'Prednisolone 5mg', 'category' => 'Steroid', 'unit_price' => 8, 'stock_qty' => 200, 'dosage_form' => 'Tablet', 'strength' => '5mg'],
            ['medicine_name' => 'Metoprolol 50mg', 'category' => 'Antihypertensive', 'unit_price' => 11, 'stock_qty' => 140, 'dosage_form' => 'Tablet', 'strength' => '50mg'],
        ];

        foreach ($medicineData as $i => $m) {
            $medicines[] = Medicine::create(array_merge($m, [
                'medicine_code' => 'MED'.str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                'manufacturer' => ['Square Pharma', 'Beximco', 'Incepta', 'Renata', 'Opsonin'][array_rand([0, 1, 2, 3, 4])],
                'reorder_level' => 20,
                'expiry_date' => Carbon::now()->addMonths(rand(6, 36)),
            ]));
        }

        // Lab Tests
        $labTests = [];
        $labTestData = [
            ['test_name' => 'Complete Blood Count (CBC)', 'category' => 'Hematology', 'price' => 500, 'normal_range' => 'WBC: 4.5-11k/uL', 'unit' => 'k/uL'],
            ['test_name' => 'Blood Glucose Fasting', 'category' => 'Biochemistry', 'price' => 200, 'normal_range' => '70-100 mg/dL', 'unit' => 'mg/dL'],
            ['test_name' => 'HbA1c', 'category' => 'Biochemistry', 'price' => 800, 'normal_range' => '< 5.7%', 'unit' => '%'],
            ['test_name' => 'Lipid Profile', 'category' => 'Biochemistry', 'price' => 600, 'normal_range' => 'TC: <200 mg/dL', 'unit' => 'mg/dL'],
            ['test_name' => 'Thyroid Profile (TSH, T3, T4)', 'category' => 'Endocrinology', 'price' => 900, 'normal_range' => 'TSH: 0.4-4.0 mIU/L', 'unit' => 'mIU/L'],
            ['test_name' => 'Liver Function Test (LFT)', 'category' => 'Biochemistry', 'price' => 700, 'normal_range' => 'ALT: 7-56 U/L', 'unit' => 'U/L'],
            ['test_name' => 'Kidney Function Test (KFT)', 'category' => 'Biochemistry', 'price' => 650, 'normal_range' => 'Creatinine: 0.7-1.3 mg/dL', 'unit' => 'mg/dL'],
            ['test_name' => 'Urinalysis', 'category' => 'Pathology', 'price' => 150, 'normal_range' => 'Normal', 'unit' => '-'],
            ['test_name' => 'ECG', 'category' => 'Cardiology', 'price' => 400, 'normal_range' => 'Normal Sinus Rhythm', 'unit' => '-'],
            ['test_name' => 'X-Ray Chest', 'category' => 'Radiology', 'price' => 800, 'normal_range' => 'No abnormality', 'unit' => '-'],
            ['test_name' => 'Blood Group & Rh', 'category' => 'Hematology', 'price' => 200, 'normal_range' => 'A/B/AB/O', 'unit' => '-'],
            ['test_name' => 'PS for Malaria Parasite', 'category' => 'Parasitology', 'price' => 300, 'normal_range' => 'Negative', 'unit' => '-'],
        ];

        foreach ($labTestData as $i => $lt) {
            $labTests[] = LabTest::create(array_merge($lt, [
                'test_code' => 'LT-'.str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                'description' => 'Standard '.$lt['test_name'].' test',
            ]));
        }

        // Rooms & Beds
        $rooms = [];
        $roomTypes = ['general', 'semi_private', 'private', 'icu', 'emergency'];
        $charges = [1000, 2500, 5000, 8000, 3000];

        for ($i = 1; $i <= 10; $i++) {
            $room = Room::create([
                'room_no' => sprintf('%d%02d', $i, 1),
                'room_type' => $roomTypes[($i - 1) % 5],
                'daily_charge' => $charges[($i - 1) % 5],
                'floor' => ceil($i / 3).'F',
                'status' => 'available',
                'is_active' => true,
            ]);
            for ($j = 1; $j <= 4; $j++) {
                Bed::create(['room_id' => $room->id, 'bed_no' => 'B'.$j, 'status' => 'available', 'is_active' => true]);
            }
            $rooms[] = $room;
        }

        // Appointments
        $appointments = [];
        $reasons = ['Regular checkup', 'Fever and cold', 'Chest pain', 'Headache', 'Follow-up visit', 'Blood test required', 'Chronic condition management'];

        $doctors = [$doc1, $doc2, $doc3];
        foreach ([8, 12, 10, 16, 12, 19, 14, 22, 17, 24, 16, 20, 15, 18, 9, 6] as $day => $count) {
            $date = today()->addDays($day - 13);
            for ($i = 0; $i < $count; $i++) {
                $patient = $patients[$i];
                $doctor = $doctors[$i % 3];
                $status = $day < 13 ? 'completed' : ($day === 13 && $i < 2 ? 'completed' : ($i % 4 === 3 ? 'pending' : 'confirmed'));
                $appointments[] = Appointment::create([
                    'patient_id' => $patient->id, 'doctor_id' => $doctor->id,
                    'appointment_date' => $date, 'appointment_time' => $date->copy()->setTime(8, 0)->addMinutes($i * 20)->format('H:i'),
                    'status' => $status, 'reason' => $reasons[$i % count($reasons)],
                ]);
                if ($day === 13 && $i >= 2 && $i < 9) {
                    QueueTicket::create([
                        'queue_date' => today(), 'queue_number' => QueueTicket::generateQueueNumber(),
                        'patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'category' => 'general', 'priority' => 1,
                        'status' => $i === 2 ? 'in_service' : 'waiting',
                    ]);
                }
            }
        }

        // Visits & Medical Records
        $visits = [];
        $diagnoses = ['Common Cold', 'Type 2 Diabetes', 'Hypertension', 'Migraine', 'Gastritis', 'Upper Respiratory Infection', 'Back Pain', 'Allergic Rhinitis', 'Anemia', 'Hyperlipidemia'];
        $treatments = ['Rest and hydration', 'Metformin 500mg twice daily', 'Amlodipine 5mg daily', 'Sumatriptan as needed', 'Omeprazole 20mg before meals', 'Antibiotics course', 'Physical therapy', 'Antihistamines', 'Iron supplementation', 'Dietary modifications'];
        $symptoms = ['Fever, cough, body ache', 'Frequent urination, thirst', 'Elevated blood pressure', 'Severe headache, light sensitivity', 'Stomach pain, nausea', 'Runny nose, sore throat', 'Lower back stiffness', 'Sneezing, itchy eyes', 'Fatigue, pallor', 'Weight gain, fatigue'];
        $doctors = [$doc1, $doc2, $doc3];

        for ($i = 0; $i < 10; $i++) {
            $apt = $appointments[8 + $i];
            $doctor = $doctors[$i % 3];
            $visit = Visit::create([
                'patient_id' => $patients[$i]->id,
                'doctor_id' => $doctor->id,
                'appointment_id' => $apt?->id,
                'visit_code' => 'VS-'.str_pad($i + 1, 5, '0', STR_PAD_LEFT),
                'visit_date' => $apt->appointment_date,
                'status' => 'completed',
                'symptoms' => $symptoms[$i % count($symptoms)],
                'notes' => 'Patient visit for consultation',
            ]);

            MedicalRecord::create([
                'visit_id' => $visit->id,
                'patient_id' => $visit->patient_id,
                'doctor_id' => $visit->doctor_id,
                'diagnosis' => $diagnoses[$i % count($diagnoses)],
                'treatment_plan' => $treatments[$i % count($treatments)],
                'findings' => 'Routine examination findings',
                'recommendations' => 'Follow up in 2 weeks',
                'temperature' => rand(970, 1020) / 10,
                'blood_pressure_systolic' => rand(110, 150),
                'blood_pressure_diastolic' => rand(70, 95),
                'pulse_rate' => rand(60, 100),
                'weight' => rand(50, 95),
                'height' => rand(150, 185),
            ]);

            $visits[] = $visit;
        }

        // Prescriptions
        $prescriptions = [];
        for ($i = 0; $i < 5; $i++) {
            $prescription = Prescription::create([
                'visit_id' => $visits[$i]->id,
                'patient_id' => $visits[$i]->patient_id,
                'doctor_id' => $visits[$i]->doctor_id,
                'prescription_code' => 'RX-'.str_pad($i + 1, 5, '0', STR_PAD_LEFT),
                'status' => $i < 3 ? 'dispensed' : 'pending',
                'notes' => 'Take after meals',
            ]);

            for ($j = 0; $j < rand(1, 3); $j++) {
                $med = $medicines[array_rand($medicines)];
                PrescriptionItem::create([
                    'prescription_id' => $prescription->id,
                    'medicine_id' => $med->id,
                    'dosage' => ['1 tablet', '2 tablets', '1 spoonful'][array_rand([0, 1, 2])],
                    'frequency' => ['Once daily', 'Twice daily', 'Three times daily'][array_rand([0, 1, 2])],
                    'duration' => ['5 days', '7 days', '10 days', '14 days'][array_rand([0, 1, 2, 3])],
                    'quantity' => rand(10, 30),
                    'unit_price' => $med->unit_price,
                    'is_dispensed' => $i < 3,
                ]);
            }
            $prescriptions[] = $prescription;
        }

        // Lab Orders
        $labOrders = [];
        for ($i = 0; $i < 4; $i++) {
            $labOrder = LabOrder::create([
                'visit_id' => $visits[$i]->id,
                'patient_id' => $visits[$i]->patient_id,
                'doctor_id' => $visits[$i]->doctor_id,
                'order_code' => 'LO-'.str_pad($i + 1, 5, '0', STR_PAD_LEFT),
                'status' => $i < 2 ? 'completed' : 'pending',
                'order_date' => Carbon::today()->subDays(rand(0, 5)),
                'result_date' => $i < 2 ? Carbon::today()->subDays(1) : null,
            ]);

            for ($j = 0; $j < rand(1, 3); $j++) {
                $test = $labTests[array_rand($labTests)];
                $labOrder->items()->create([
                    'lab_test_id' => $test->id,
                    'price' => $test->price,
                    'result_value' => $i < 2 ? 'Normal: '.$test->normal_range : null,
                    'result_note' => $i < 2 ? 'Within normal limits' : null,
                    'status' => $i < 2 ? 'completed' : 'pending',
                ]);
            }
            $labOrders[] = $labOrder;
        }

        // Invoices & Payments
        for ($i = 0; $i < 5; $i++) {
            $totalAmount = 0;
            $items = [];

            $consultFee = $doctors[$i % 3]->consultation_fee;
            $items[] = ['item_type' => 'consultation', 'description' => 'Doctor Consultation Fee', 'amount' => $consultFee, 'quantity' => 1, 'total' => $consultFee];
            $totalAmount += $consultFee;

            if (isset($prescriptions[$i])) {
                $medTotal = $prescriptions[$i]->items->sum(fn ($item) => $item->unit_price * $item->quantity);
                if ($medTotal > 0) {
                    $items[] = ['item_type' => 'medicine', 'description' => 'Medicine Charges', 'amount' => $medTotal, 'quantity' => 1, 'total' => $medTotal];
                    $totalAmount += $medTotal;
                }
            }

            if (isset($labOrders[$i])) {
                $labTotal = $labOrders[$i]->items->sum('price');
                if ($labTotal > 0) {
                    $items[] = ['item_type' => 'lab', 'description' => 'Laboratory Test Charges', 'amount' => $labTotal, 'quantity' => 1, 'total' => $labTotal];
                    $totalAmount += $labTotal;
                }
            }

            $discount = $i === 0 ? 100 : 0;
            $netAmount = $totalAmount - $discount;
            $paidAmount = $i < 3 ? $netAmount : ($i === 3 ? (int) ($netAmount / 2) : 0);
            $status = $paidAmount >= $netAmount ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid');

            $invoice = Invoice::create([
                'patient_id' => $patients[$i]->id,
                'visit_id' => $visits[$i]->id ?? null,
                'invoice_code' => 'INV'.str_pad($i + 1, 5, '0', STR_PAD_LEFT),
                'invoice_date' => Carbon::today()->subDays(rand(0, 5)),
                'total_amount' => $totalAmount,
                'discount' => $discount,
                'net_amount' => $netAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => $netAmount - $paidAmount,
                'status' => $status,
            ]);

            foreach ($items as $item) {
                $invoice->items()->create($item);
            }

            if ($paidAmount > 0) {
                Payment::create([
                    'invoice_id' => $invoice->id,
                    'amount' => $paidAmount,
                    'payment_method' => ['cash', 'card', 'transfer'][array_rand([0, 1, 2])],
                    'payment_date' => Carbon::today()->subDays(rand(0, 3)),
                    'reference_no' => 'PAY-'.str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                ]);
            }
        }

        // Suppliers
        $suppliers = [];
        $supplierData = [
            ['name' => 'Square Pharmaceuticals Ltd.', 'contact_person' => 'Mr. Rahman', 'phone' => '017-1111111', 'email' => 'square@pharma.com'],
            ['name' => 'Beximco Pharmaceuticals', 'contact_person' => 'Mr. Hossain', 'phone' => '017-2222222', 'email' => 'beximco@pharma.com'],
            ['name' => 'Incepta Pharmaceuticals', 'contact_person' => 'Ms. Akter', 'phone' => '017-3333333', 'email' => 'incepta@pharma.com'],
            ['name' => 'Renata Limited', 'contact_person' => 'Mr. Islam', 'phone' => '017-4444444', 'email' => 'renata@pharma.com'],
            ['name' => 'Opsonin Pharma', 'contact_person' => 'Mr. Khan', 'phone' => '017-5555555', 'email' => 'opsonin@pharma.com'],
        ];
        foreach ($supplierData as $i => $s) {
            $suppliers[] = Supplier::create([
                'supplier_code' => 'SUP-'.str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                'name' => $s['name'],
                'contact_person' => $s['contact_person'],
                'email' => $s['email'],
                'phone' => $s['phone'],
                'is_active' => true,
            ]);
        }

        // Attendance
        $staffUsers = User::whereIn('role', ['doctor', 'nurse', 'receptionist', 'pharmacist', 'lab_staff', 'cashier'])->get();
        foreach ($staffUsers as $staff) {
            for ($d = 0; $d < 5; $d++) {
                $date = Carbon::today()->subDays($d);
                $clockIn = sprintf('08:%02d', rand(0, 45));
                $clockOut = sprintf('17:%02d', rand(0, 30));
                $status = rand(0, 10) > 2 ? 'present' : (rand(0, 1) ? 'late' : 'absent');
                Attendance::create([
                    'user_id' => $staff->id,
                    'date' => $date,
                    'clock_in' => $clockIn,
                    'clock_out' => $clockOut,
                    'status' => $status,
                ]);
            }
        }

        if (app()->environment('testing')) {
            return;
        }
        echo "Seed completed!\n";
        echo "Admin: admin@hms.test / Hms-demo-2026\n";
        echo "Receptionist: receptionist@hms.test / Hms-demo-2026\n";
        echo "Doctor: doctor1@hms.test / Hms-demo-2026\n";
        echo "Nurse: nurse@hms.test / Hms-demo-2026\n";
        echo "Pharmacist: pharmacist@hms.test / Hms-demo-2026\n";
        echo "Lab Staff: labstaff@hms.test / Hms-demo-2026\n";
        echo "Cashier: cashier@hms.test / Hms-demo-2026\n";
    }
}
