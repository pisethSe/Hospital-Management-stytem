import Link from 'next/link'
import { useSearchParams } from 'next/navigation'
import { useState } from 'react'
import { ArrowLeft, Plus, Trash2 } from 'lucide-react'
import { useResource, useWorkspace, fullName, money, ApiError, type Row } from '@/lib/api'
import { forms, type Field, type Fields } from '@/lib/forms'
import { optionsKey, singular, title } from '@/lib/modules'
import { Pending, Heading } from './shared'

const lineItems: Record<string, Fields> = {
  prescriptions: {
    medicine_id: {},
    dosage: {},
    frequency: {},
    duration: {},
    quantity: { type: 'number', min: 1, step: 1 },
  },
  invoices: {
    item_type: { choices: ['Consultation', 'Laboratory', 'Medication', 'Room', 'Procedure', 'Other'] },
    description: {},
    quantity: { type: 'number', min: 1, step: 1 },
    amount: { type: 'number', min: 0, step: 0.01 },
  },
  'purchase-orders': {
    medicine_id: {},
    quantity: { type: 'number', min: 1, step: 1 },
    unit_price: { type: 'number', min: 0, step: 0.01 },
  },
}
const discharge: Fields = {
  discharge_date: { required: true, type: 'date' },
  discharge_time: { type: 'time' },
  discharge_notes: { type: 'textarea' },
}
const extra: Record<string, string> = {
  weight: 'Weight (kg)',
  height: 'Height (cm)',
  temperature: 'Temperature (°C)',
  pulse_rate: 'Pulse (bpm)',
  blood_pressure_systolic: 'Systolic (mmHg)',
  blood_pressure_diastolic: 'Diastolic (mmHg)',
  password_confirmation: 'Confirm password',
  priority: 'Priority (1–5)',
  amount: 'Amount ($)',
  unit_price: 'Unit price ($)',
  consultation_fee: 'Consultation fee ($)',
}
export function Editor({ route }: { route: string }) {
  const { data, error } = useResource(route)
  if (!data) return <Pending error={error} />
  return <Form data={data} route={route} />
}
function Form({ data, route }: { data: Row; route: string }) {
  const [resource, id, mode] = route.split('/'),
    edit = mode === 'edit',
    results = mode === 'result'
  const { session, t, save, busy } = useWorkspace(),
    params = useSearchParams()
  const record: Row = mode ? Object.values(data)[0] : {}
  const [error, setError] = useState<ApiError>()
  const [lines, setLines] = useState<Row[]>(record.items || [{ quantity: 1 }])
  const [room, setRoom] = useState(''),
    [patient, setPatient] = useState(params.get('patient_id') || ''),
    [invoice, setInvoice] = useState('')
  const fields = results
    ? {}
    : mode === 'discharge'
      ? discharge
      : edit
        ? forms[resource].update!
        : forms[resource].store
  const rowFields = lineItems[resource]
  const back = '/' + resource
  const label = results
    ? 'Record results'
    : mode === 'discharge'
      ? 'Discharge patient'
      : (edit ? 'Edit ' : resource === 'patients' ? 'Add ' : 'New ') + singular[resource]
  function fail(e: ApiError) {
    setError(e)
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }
  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget),
      values: Row = {}
    for (const [key, field] of Object.entries(fields))
      values[key] = field.type === 'checkbox' ? form.has(key) : form.get(key)
    if (rowFields)
      values.items = lines.map((_, i) =>
        Object.fromEntries(Object.keys(rowFields).map((k) => [k, form.get(i + '.' + k)])),
      )
    if (resource === 'lab-orders' && !results) values.tests = form.getAll('tests')
    if (results)
      values.items = lines.map((item, i) => ({
        id: item.id,
        result_value: form.get(i + '.result_value'),
        result_note: form.get(i + '.result_note'),
      }))
    if (
      [
        'medical-records',
        'prescriptions',
        'lab-orders',
        'progress-notes',
        'discharge-summaries',
      ].includes(resource)
    ) {
      const visit = (values.visit_id ? data.visits : data.admissions)?.find(
        (v: Row) => String(v.id) === String(values.visit_id || values.admission_id),
      )
      if (visit) {
        values.doctor_id = visit.doctor_id
        values.patient_id = visit.patient_id
      }
    }
    const url = mode
      ? resource +
        '/' +
        id +
        (results ? '/store-result' : mode === 'discharge' ? '/process-discharge' : '')
      : resource
    if (
      (mode === 'discharge' ||
        resource === 'payments' ||
        session.preferences.confirm_before_submit === 'on') &&
      !confirm(t('Confirm') + ' · ' + t(label) + '?')
    )
      return
    try {
      await save(
        url,
        values,
        edit || mode === 'discharge' ? 'PATCH' : 'POST',
        back + (resource === 'appointments' ? '?date=' + values.appointment_date : ''),
      )
    } catch (e) {
      fail(e as ApiError)
    }
  }
  function field(k: string, f: Field, line?: number) {
    const name = line === undefined ? k : line + '.' + k
    const source = line === undefined ? record : lines[line]
    const auto = k.replace(/_([a-z])/g, (_, letter) => letter.toUpperCase())
    let val =
      source[k] ??
      (resource === 'doctors' ? source.user?.[k] : undefined) ??
      params.get(k) ??
      data[auto] ??
      (k === 'order_code' ? data.nextCode : undefined)
    if (k === 'is_active') val = val ?? true
    if (f.type === 'date') {
      if (
        [
          'appointment_date',
          'visit_date',
          'admit_date',
          'invoice_date',
          'payment_date',
          'order_date',
          'date',
          'schedule_date',
          'claim_date',
          'discharge_date',
        ].includes(k)
      )
        val = val || session.today
      val = val?.slice(0, 10)
    }
    if (f.type === 'time') val = val?.slice(0, 5)
    if (k === 'priority') val = val || 1
    let options: Row[] | undefined = data[optionsKey[k]] || (k === 'user_id' ? data.staff : undefined)
    if (k === 'appointment_id') options = options?.filter((r) => String(r.patient_id) === patient)
    if (k === 'bed_id') options = options?.filter((r) => String(r.room_id) === room)
    if (resource === 'invoices' && ['visit_id', 'admission_id'].includes(k))
      options = options?.filter((r) => String(r.patient_id) === patient)
    if (k === 'insurance_policy_id')
      options = data.policies.filter(
        (p: Row) =>
          p.patient_id === data.invoices.find((i: Row) => String(i.id) === invoice)?.patient_id,
      )
    const required = !!f.required || line !== undefined
    const issue = error?.errors?.[line === undefined ? k : 'items.' + name]?.[0]
    const props = { name, required, defaultValue: val ?? '', 'aria-invalid': !!issue }
    const text = t(extra[k] || title(k))
    if (f.type === 'checkbox')
      return (
        <label className="inline-check" key={name}>
          <input type="checkbox" name={name} defaultChecked={!!val} />
          {text}
        </label>
      )
    return (
      <label key={name} className={f.type === 'textarea' ? 'span' : ''}>
        <span>
          {text} {required && <b className="required">*</b>}
        </span>
        {options || f.choices ? (
          <select
            {...props}
            onChange={(e) => {
              if (k === 'room_id') setRoom(e.target.value)
              if (k === 'patient_id') setPatient(e.target.value)
              if (k === 'invoice_id') setInvoice(e.target.value)
            }}
          >
            <option value="">
              {t('Select')} {text.toLowerCase()}
            </option>
            {f.choices?.map((v) => (
              <option key={v} value={v}>
                {t(title(v))}
              </option>
            ))}
            {options?.map((r) => (
              <option key={r.id} value={r.id}>
                {[
                  k === 'appointment_id'
                    ? r.appointment_date.slice(0, 10) + ' ' + r.appointment_time.slice(0, 5)
                    : fullName(r),
                  r.patient_code,
                  r.patient && fullName(r.patient),
                  r.department?.name,
                  r.due_amount && money(r.due_amount),
                  r.visit_date?.slice(0, 10),
                ]
                  .filter(Boolean)
                  .join(' · ')}
              </option>
            ))}
          </select>
        ) : f.type === 'textarea' ? (
          <textarea {...props} rows={3} />
        ) : (
          <input
            {...props}
            min={f.min}
            max={f.max}
            step={f.step}
            type={f.type || 'text'}
            autoComplete={f.type === 'password' ? 'new-password' : 'off'}
          />
        )}
        {issue && <small className="warn">{issue}</small>}
      </label>
    )
  }
  const remove = async () => {
    if (confirm(t('Delete this record permanently?')))
      try {
        await save(resource + '/' + id, {}, 'DELETE', back)
      } catch (e) {
        fail(e as ApiError)
      }
  }
  return (
    <div className="editor">
      <Link className="more mb-4" href={back}>
        <ArrowLeft />
        {t(title(resource))}
      </Link>
      <Heading label={label} sub={record?.patient ? fullName(record.patient) : undefined} />
      <form onSubmit={submit} className="panel form-panel">
        {error && (
          <p className="error" role="alert">
            {error.message}
          </p>
        )}
        <div
          className={
            'form-grid ' + (session.preferences.form_layout === 'single_column' ? 'single' : '')
          }
        >
          {Object.entries(fields).map(([k, f]) => field(k, f))}
        </div>
        {rowFields && (
          <section className="lines">
            <h2>{t(resource === 'prescriptions' ? 'Medicines' : 'Line items')}</h2>
            {lines.map((r, i) => (
              <div key={r.key || r.id || 'first'} className="line-editor">
                <div className="form-grid">
                  {Object.entries(rowFields).map(([k, f]) => field(k, f, i))}
                </div>
                {lines.length > 1 && (
                  <button
                    aria-label="Remove item"
                    type="button"
                    className="icon"
                    onClick={() => setLines(lines.filter((_, n) => n !== i))}
                  >
                    <Trash2 />
                  </button>
                )}
              </div>
            ))}
            <button
              className="btn small"
              type="button"
              onClick={() => setLines([...lines, { key: Date.now(), quantity: 1 }])}
            >
              <Plus />
              {t('Add item')}
            </button>
          </section>
        )}
        {resource === 'lab-orders' && !results && (
          <section className="lines">
            <h2>{t('Lab tests')}</h2>
            <div className="form-grid mt-4">
              {data.labTests.map((r: Row) => (
                <label key={r.id} className="inline-check">
                  <input type="checkbox" name="tests" value={r.id} />
                  {r.test_name} · {money(r.price)}
                </label>
              ))}
            </div>
          </section>
        )}
        {results &&
          lines.map((r, i) => (
            <section key={r.id} className="lines">
              <h2>{r.lab_test?.test_name}</h2>
              <p>
                {r.lab_test?.normal_range} {r.lab_test?.unit}
              </p>
              <div className="form-grid mt-4">
                <label>
                  Result
                  <input name={i + '.result_value'} required defaultValue={r.result_value} />
                </label>
                <label>
                  Notes
                  <input name={i + '.result_note'} defaultValue={r.result_note} />
                </label>
              </div>
            </section>
          ))}
        <div className="form-actions">
          {edit && (
            <button type="button" className="more danger mr-auto" onClick={remove}>
              {t('Delete')}
            </button>
          )}
          <Link className="btn" href={back}>
            {t('Cancel')}
          </Link>
          <button className="btn primary" disabled={busy}>
            {t(
              edit
                ? 'Save changes'
                : results
                  ? 'Save results'
                  : resource === 'appointments'
                    ? 'Book appointment'
                    : resource === 'payments'
                      ? 'Record payment'
                      : resource === 'queue'
                        ? 'Add to queue'
                        : label,
            )}
          </button>
        </div>
      </form>
    </div>
  )
}
