import Link from 'next/link'
import { useState } from 'react'
import { ArrowLeft, Printer, Pencil, Trash2, Plus } from 'lucide-react'
import { display, fullName, useWorkspace, useResource, type Row } from '@/lib/api'
import { title, singular } from '@/lib/modules'
import { forms } from '@/lib/forms'
import { Brand, Heading, Pending, Status, Avatar, Empty } from './shared'
import { RecordsTable } from './records'

const related: Record<string, string> = {
  visits: 'visits',
  appointments: 'appointments',
  medical_records: 'medical-records',
  prescriptions: 'prescriptions',
  lab_orders: 'lab-orders',
  payments: 'payments',
  beds: 'beds',
  doctors: 'doctors',
  claims: 'insurance-claims',
  policies: 'insurance-policies',
  stock_movements: 'stock',
}
function Facts({ record }: { record: Row }) {
  const { t } = useWorkspace()
  const facts = Object.entries(record).filter(
    ([k, v]) =>
      !['id', 'updated_at', 'deleted_at', 'ux_settings', 'email_verified_at'].includes(k) &&
      !k.endsWith('_id') &&
      v !== null &&
      !Array.isArray(v),
  )
  return (
    <dl className="facts">
      {facts.map(([k, v]) => (
        <div key={k}>
          <dt>{t(title(k))}</dt>
          <dd>
            {k === 'status' ? (
              <Status value={v} />
            ) : typeof v === 'object' && !v.id ? (
              <pre>{JSON.stringify(v, null, 2)}</pre>
            ) : k === 'patient' ? (
              <span>
                {fullName(v)} · {v.patient_code}
              </span>
            ) : (
              display(k, v)
            )}
          </dd>
        </div>
      ))}
    </dl>
  )
}
export function Details({ route }: { route: string }) {
  const { data, error } = useResource(route),
    { session, t, save, busy } = useWorkspace()
  const [resource, id, mode] = route.split('/')
  const [alert, setAlert] = useState(''),
    [task, setTask] = useState('')
  if (!data) return <Pending error={error} />
  const row: Row = Object.values(data)[0],
    base = resource + '/' + id
  const patient = resource === 'patients',
    order = resource === 'purchase-orders',
    history = mode === 'history',
    printing = mode === 'print'
  const name =
    patient || resource === 'doctors' || row.name || row.medicine_name || row.test_name
      ? fullName(row)
      : row.invoice_code ||
        row.order_code ||
        row.visit_code ||
        row.prescription_code ||
        row.claim_code ||
        row.admission_code ||
        title(singular[resource] || resource) + ' #' + id
  const canEdit = forms[resource]?.update && (!order || row.status === 'ordered')
  const command = async (action: string, values: Row = {}, method = 'POST') => {
    if (!task && !confirm(t(title(action || 'delete')) + ' · ' + name + '?')) return
    try {
      await save(
        base + (action ? '/' + action : ''),
        values,
        method,
        !action ? '/' + resource : undefined,
      )
      setTask('')
    } catch (e) {
      setAlert((e as Error).message)
    }
  }
  const relations = Object.entries(row).filter(
    ([k, v]) => Array.isArray(v) && !['old_values', 'new_values'].includes(k),
  )
  return (
    <>
      <div className="print-only">
        <Brand />
      </div>
      <Link className="more mb-4 no-print" href={'/' + (mode ? base : resource)}>
        <ArrowLeft />
        {t(title(resource))}
      </Link>
      <Heading
        label={name}
        sub={
          row.patient_code || row.doctor_code || (row.patient ? fullName(row.patient) : title(resource))
        }
      >
        {canEdit && !mode && (
          <Link className="btn" href={'/' + base + '/edit'}>
            <Pencil />
            {t('Edit')}
          </Link>
        )}
        {!printing && ['lab-orders', 'invoices'].includes(resource) ? (
          <Link className="btn" href={'/' + base + '/print'}>
            <Printer />
            {t('Print preview')}
          </Link>
        ) : (
          <button onClick={() => window.print()} className="btn">
            <Printer />
            {t('Print')}
          </button>
        )}
        {patient && !history && (
          <Link className="btn primary" href={'/appointments/create?patient_id=' + id}>
            <Plus />
            {t('New appointment')}
          </Link>
        )}
        {resource === 'appointments' &&
          session.modules.includes('visits') &&
          !['completed', 'cancelled'].includes(row.status) &&
          !row.visit && (
            <Link
              className="btn primary"
              href={
                '/visits/create?appointment_id=' +
                id +
                '&patient_id=' +
                row.patient_id +
                '&doctor_id=' +
                row.doctor_id
              }
            >
              {t('Start visit')}
            </Link>
          )}
        {resource === 'visits' &&
          ['medical-records', 'prescriptions', 'lab-orders']
            .filter(
              (k) => session.modules.includes(k) && (k !== 'medical-records' || !row.medical_record),
            )
            .map((k) => (
              <Link key={k} className="btn" href={'/' + k + '/create?visit_id=' + id}>
                {t('New ' + singular[k])}
              </Link>
            ))}
        {resource === 'prescriptions' && row.status !== 'dispensed' && (
          <button className="btn primary" disabled={busy} onClick={() => command('dispense')}>
            {t('Dispense')}
          </button>
        )}
        {resource === 'invoices' &&
          !printing &&
          row.due_amount > 0 &&
          session.modules.includes('payments') && (
            <Link
              className="btn primary"
              href={'/payments/create?invoice_id=' + id + '&amount=' + row.due_amount}
            >
              {t('Record payment')}
            </Link>
          )}
        {resource === 'admissions' && row.status !== 'discharged' && (
          <Link className="btn primary" href={'/' + base + '/discharge'}>
            {t('Discharge')}
          </Link>
        )}
        {resource === 'lab-orders' && !printing && (
          <Link className="btn primary" href={'/' + base + '/result'}>
            {t('Record results')}
          </Link>
        )}
        {resource === 'insurance-claims' && row.status === 'pending_claim' && (
          <>
            <button className="btn" onClick={() => setTask('reject')}>
              {t('Reject')}
            </button>
            <button className="btn primary" onClick={() => setTask('approve')}>
              {t('Approve')}
            </button>
          </>
        )}
        {order && ['partial', 'ordered'].includes(row.status) && (
          <>
            {row.status === 'ordered' && (
              <button className="btn" onClick={() => command('cancel')}>
                {t('Cancel order')}
              </button>
            )}
            <button className="btn primary" onClick={() => setTask('receive')}>
              {t('Receive stock')}
            </button>
          </>
        )}
      </Heading>
      {alert && (
        <div className="error" role="alert">
          {alert}
        </div>
      )}
      {task && (
        <form
          className="panel form-panel mb-5"
          onSubmit={(e) => {
            e.preventDefault()
            const fields = Object.fromEntries(new FormData(e.currentTarget))
            if (task === 'receive')
              command(task, {
                items: Object.fromEntries(
                  Object.entries(fields).map(([k, v]) => [k, { received_qty: v }]),
                ),
              })
            else command(task, fields, 'PATCH')
          }}
        >
          <div className="form-grid">
            {task === 'receive' ? (
              row.items.map((item: Row) => (
                <label key={item.id}>
                  {fullName(item.medicine)} · {item.quantity - item.received_qty} remaining
                  <input
                    name={String(item.id)}
                    type="number"
                    min="0"
                    max={item.quantity - item.received_qty}
                    defaultValue={item.quantity - item.received_qty}
                    required
                  />
                </label>
              ))
            ) : task === 'approve' ? (
              <>
                <label>
                  Approved amount
                  <input
                    name="approved_amount"
                    type="number"
                    min="0"
                    max={row.claimed_amount}
                    step=".01"
                    required
                  />
                </label>
                <label>
                  Co-payment
                  <input name="co_payment_amount" type="number" min="0" step=".01" required />
                </label>
              </>
            ) : (
              <label>
                Rejection reason
                <textarea name="rejection_reason" required />
              </label>
            )}
          </div>
          <div className="form-actions">
            <button type="button" className="btn" onClick={() => setTask('')}>
              Cancel
            </button>
            <button className="btn primary" disabled={busy}>
              {t(title(task))}
            </button>
          </div>
        </form>
      )}
      {patient && (
        <div className="tabs no-print">
          <Link className={history ? '' : 'active'} href={'/' + base}>
            {t('Patient details')}
          </Link>
          <Link className={history ? 'active' : ''} href={'/' + base + '/history'}>
            {t('Medical history')}
          </Link>
        </div>
      )}
      <section className="panel mb-5">
        <div className="panel-head">
          <h2>{t(patient ? 'Patient details' : title(singular[resource] || resource))}</h2>
          {patient && <Avatar name={name} />}
        </div>
        <Facts record={row} />
      </section>
      {relations.map(([k, items]) => (
        <section key={k} className="panel mb-5">
          <div className="panel-head">
            <h2>{t(title(k))}</h2>
          </div>
          {!items.length ? (
            <Empty />
          ) : related[k] ? (
            <RecordsTable
              rows={items.map((item: Row) => (patient ? { ...item, patient: row } : item))}
              resource={related[k]}
            />
          ) : (
            items.map((r: Row) => <Facts key={r.id} record={r} />)
          )}
        </section>
      ))}
      {row.medical_record && (
        <section className="panel mb-5">
          <div className="panel-head">
            <h2>{t('Medical record')}</h2>
          </div>
          <Facts record={row.medical_record} />
        </section>
      )}
      {forms[resource] && !mode && (!order || row.status === 'cancelled') && (
        <button
          className="more danger no-print"
          disabled={busy}
          onClick={() => command('', {}, 'DELETE')}
        >
          <Trash2 size={16} />
          {t('Delete')} {t(singular[resource])}
        </button>
      )}
    </>
  )
}
