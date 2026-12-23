import assert from 'node:assert/strict'
import { test } from 'node:test'
import { dateText, display, fullName, translator } from '../../lib/api'

test('money from SQLite keeps two decimal places including a zero balance', () => {
  assert.equal(display('net_amount', '1050.5'), '$1,050.50')
  assert.equal(display('due_amount', 0), '$0.00')
  assert.equal(display('paid_amount', null), '—')
})

test('patient and doctor references resolve to names before record numbers', () => {
  assert.equal(fullName({ first_name: 'Dara', last_name: 'Sok', patient_code: 'PT-00012' }), 'Dara Sok')
  assert.equal(display('doctor', { user: { name: 'Dr. Kim' }, id: 2 }), 'Dr. Kim')
  assert.equal(fullName({ patient_code: 'PT-00012' }), 'PT-00012')
  assert.equal(fullName(undefined), '—')
})

test('calendar dates do not move when a timestamp has a timezone offset', () => {
  assert.equal(dateText('2024-02-29T23:30:00-08:00'), 'Feb 29, 2024')
  assert.equal(dateText('2025-01-01', true), 'Wednesday, January 1, 2025')
  assert.equal(display('appointment_time', '08:05:00'), '08:05')
})

test('queue labels keep leading zeros and make status codes readable', () => {
  assert.equal(display('queue_number', 'Q-1223-003'), 'Q003')
  assert.equal(display('status', 'in_consultation'), 'In consultation')
})

test('missing readings are distinct from zero and false', () => {
  assert.equal(display('stock_qty', 0), '0')
  assert.equal(display('is_active', false), 'No')
  assert.equal(display('result_value', ''), '—')
  assert.equal(display('result_value', undefined), '—')
})

test('Khmer labels are case-insensitive and unknown labels fall back to the original text', () => {
  const khmer = translator('km')
  assert.equal(khmer('hospital overview'), 'ទិដ្ឋភាពទូទៅនៃមន្ទីរពេទ្យ')
  assert.equal(khmer('PT-00012'), 'PT-00012')
  assert.equal(translator('en')('Patient queue'), 'Patient queue')
})
