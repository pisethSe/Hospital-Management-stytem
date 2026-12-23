import Link from 'next/link'
import { useState } from 'react'
import { useRouter } from 'next/navigation'
import {
  ChevronRight,
  ChevronLeft,
  Plus,
  ArrowUpRight,
  Printer,
  CalendarDays,
  ArrowLeft,
  Search,
  Filter,
} from 'lucide-react'
import { useResource, useWorkspace, display, fullName, dateText, type Row } from '@/lib/api'
import { forms } from '@/lib/forms'
import { choices, columns, filters, optionsKey, reports, singular, title } from '@/lib/modules'
import { Empty, Pending, Avatar, Status, Heading } from './shared'

export function RowValue({ row, k }: { row: Row; k: string }) {
  const { t } = useWorkspace()
  const value = k === 'patient' && row.patient_code ? row : row[k]
  if (['patient', 'user'].includes(k) && value && typeof value === 'object')
    return (
      <div className="person">
        <Avatar name={fullName(value)} />
        <div>
          {fullName(value)}
          <small>{value.patient_code || t(title(value.role || ''))}</small>
        </div>
      </div>
    )
  if (k === 'doctor' && value)
    return (
      <div>
        {fullName(value)}
        {value.department && <small>{value.department.name}</small>}
      </div>
    )
  if (k === 'status' || k === 'severity') return <Status value={value || 'unknown'} />
  if (k === 'is_active' || k === 'is_read')
    return (
      <Status value={k === 'is_active' ? (value ? 'active' : 'inactive') : value ? 'read' : 'unread'} />
    )
  if (k === 'stock_qty' && value <= row.reorder_level)
    return (
      <span className="warn">
        {value} · {t('Low stock')}
      </span>
    )
  if (k === 'invoice' && value)
    return (
      <div>
        {value.invoice_code}
        <small>{fullName(value.patient)}</small>
      </div>
    )
  const formatted = display(k, value)
  return (
    <span title={formatted} className="block max-w-60 truncate">
      {['role', 'type', 'room_type', 'gender', 'shift', 'payment_method'].includes(k)
        ? t(formatted)
        : formatted}
    </span>
  )
}
const editOnly = ['schedules', 'attendances', 'patient-allergies', 'patient-chronic-diseases']
export function RecordsTable({
  rows,
  resource,
  report = false,
}: {
  rows: Row[]
  resource: string
  report?: boolean
}) {
  const { session, t, save, busy } = useWorkspace(),
    router = useRouter()
  const [error, setError] = useState('')
  if (!rows.length) return <Empty />
  const fields = columns[resource] || []
  const access =
    session.modules.includes(resource) && (resource !== 'attendances' || session.user?.role === 'admin')
  const command = (path: string) => save(path).catch((e) => setError(e.message))
  const href = (r: Row) =>
    access && !['queue', 'notifications', 'stock'].includes(resource)
      ? '/' + resource + '/' + r.id + (editOnly.includes(resource) ? '/edit' : '')
      : ''
  return (
    <>
      {error && (
        <p role="alert" className="error">
          {error}
        </p>
      )}
      <div className="scroll">
        <table className={'records ' + resource}>
          <thead>
            <tr>
              {fields.map((k) => (
                <th key={k}>{t(title(k))}</th>
              ))}
              <th className="no-print" aria-label="Actions" />
            </tr>
          </thead>
          <tbody>
            {rows.map((row) => {
              const to = href(row),
                path = resource + '/' + row.id + '/'
              return (
                <tr
                  key={row.id}
                  className={to ? 'clickable' : ''}
                  onClick={to ? () => router.push(to) : undefined}
                >
                  {fields.map((k, i) => (
                    <td key={k} data-label={t(title(k))}>
                      {i === 0 && to ? (
                        <Link prefetch={false} onClick={(e) => e.stopPropagation()} href={to}>
                          <RowValue row={row} k={k} />
                        </Link>
                      ) : (
                        <RowValue row={row} k={k} />
                      )}
                    </td>
                  ))}
                  <td className="no-print">
                    <div className="flex justify-end gap-2">
                      {to && <ChevronRight className="muted" size={16} />}
                      {resource === 'queue' && !report && (
                        <>
                          {row.status === 'called' && (
                            <button
                              disabled={busy}
                              className="btn small primary"
                              onClick={() => command(path + 'start-consultation')}
                            >
                              {t('Start')}
                            </button>
                          )}
                          {['waiting', 'called'].includes(row.status) && (
                            <button
                              disabled={busy}
                              className="btn small"
                              onClick={() => command(path + 'skip')}
                            >
                              {t('Skip')}
                            </button>
                          )}
                          {row.status === 'in_service' && (
                            <button
                              disabled={busy}
                              className="btn small primary"
                              onClick={() => command(path + 'complete')}
                            >
                              {t('Complete')}
                            </button>
                          )}
                        </>
                      )}
                      {resource === 'notifications' && !row.is_read && (
                        <button className="btn small" onClick={() => command(path + 'read')}>
                          {t('Mark as read')}
                        </button>
                      )}
                    </div>
                  </td>
                </tr>
              )
            })}
          </tbody>
        </table>
      </div>
    </>
  )
}
export function Listing({ route, query }: { route: string; query: string }) {
  const [base, view] = route.split('/'),
    report = !!view
  const resource = base === 'reports' ? reports[view] : route === 'stock/report' ? 'medicines' : base
  const router = useRouter(),
    { save, busy, t, session } = useWorkspace()
  const [error, setError] = useState(''),
    { data, error: failed } = useResource(route + '?' + query)
  const params = new URLSearchParams(query)
  if (!data) return <Pending error={failed} />
  const collection = Object.values(data)[0]
  const rows = Array.isArray(collection) ? collection : collection?.data || []
  const count = collection?.total ?? rows.length
  const filterKeys = report
    ? base !== 'reports'
      ? []
      : resource === 'medicines'
        ? ['search', 'low_stock']
        : [
            'from',
            'to',
            ...(filters[resource] || []).filter((k) => ['payment_method', 'status'].includes(k)),
          ]
    : filters[resource] || []
  const changePage = (page: number) => {
    params.set('page', String(page))
    return '/' + route + '?' + params
  }
  function command(path: string, body: Row = {}) {
    setError('')
    save(path, body).catch((e) => setError(e.message))
  }
  const stats = Object.entries(data).filter(
    ([k, v]) => /^(total|.*Count)/.test(k) && typeof v === 'number',
  )
  const label =
    route === 'stock/report'
      ? 'Stock report'
      : route === 'queue/dashboard'
        ? 'Queue overview'
        : report
          ? title(view) + ' report'
          : title(resource)
  return (
    <>
      {report && (
        <Link className="more mb-4 no-print" href={'/' + base}>
          <ArrowLeft />
          {t(title(base))}
        </Link>
      )}
      <Heading
        label={label}
        sub={
          resource === 'appointments'
            ? dateText(params.get('date') || session.today, true)
            : count + ' ' + t(count === 1 ? 'record' : 'records')
        }
      >
        {report ? (
          <button className="btn" onClick={() => window.print()}>
            <Printer />
            {t('Print')}
          </button>
        ) : (
          <>
            {resource === 'queue' && (
              <>
                <Link className="btn" href="/queue/dashboard">
                  {t('Overview')}
                </Link>
                <button
                  className="btn"
                  disabled={busy}
                  onClick={() => command('queue/call-next', { doctor_id: params.get('doctor_id') })}
                >
                  {t('Call next')}
                </button>
              </>
            )}
            {resource === 'schedules' && (
              <Link className="btn" href="/schedules/calendar">
                <CalendarDays />
                {t('Calendar')}
              </Link>
            )}
            {resource === 'notifications' && (
              <button className="btn" onClick={() => command('notifications/read-all')}>
                {t('Mark all as read')}
              </button>
            )}
            {resource === 'attendances' && (
              <>
                <button className="btn" disabled={busy} onClick={() => command('attendances/clock-in')}>
                  {t('Clock in')}
                </button>
                <button className="btn" disabled={busy} onClick={() => command('attendances/clock-out')}>
                  {t('Clock out')}
                </button>
              </>
            )}
            {resource === 'stock' && (
              <Link className="btn" href="/stock/report">
                {t('Stock report')}
              </Link>
            )}
            {forms[resource] && (resource !== 'attendances' || session.user?.role === 'admin') && (
              <Link
                className="btn primary"
                href={
                  '/' +
                  resource +
                  '/create' +
                  (resource === 'appointments' && params.has('date')
                    ? '?appointment_date=' + params.get('date')
                    : '')
                }
              >
                <Plus />
                {t((resource === 'patients' ? 'Add ' : 'New ') + singular[resource])}
              </Link>
            )}
          </>
        )}
      </Heading>
      {error && (
        <div className="error" role="alert">
          {error}
        </div>
      )}
      {report && stats.length > 0 && (
        <div className="panel report-stats">
          {stats.map(([key, v]) => (
            <div key={key}>
              {t(title(key))}
              <strong>{display(key, v)}</strong>
            </div>
          ))}
        </div>
      )}
      <section className="panel">
        {!!filterKeys.length && (
          <form
            key={query}
            className="filters no-print"
            onSubmit={(e) => {
              e.preventDefault()
              const next = new URLSearchParams()
              new FormData(e.currentTarget).forEach((v, k) => {
                if (v) next.set(k, String(v))
              })
              router.push('/' + route + '?' + next)
            }}
          >
            {filterKeys.map((k) => {
              const value =
                params.get(k) || (resource === 'appointments' && k === 'date' ? session.today : '')
              const options =
                k === 'category'
                  ? data.categories
                  : k === 'action'
                    ? ['created', 'updated', 'deleted']
                    : k === 'status' && choices[resource]
                      ? choices[resource]
                      : forms[resource]?.store[k]?.choices ||
                        forms[resource]?.update?.[k]?.choices ||
                        data[optionsKey[k]] ||
                        (k === 'user_id' ? data.staff : null)
              if (k === 'low_stock')
                return (
                  <label key={k} className="inline-check">
                    <input type="checkbox" name={k} value="1" defaultChecked={!!value} />
                    {t('Low stock')}
                  </label>
                )
              if (k === 'search')
                return (
                  <label className="filter-search" key={k}>
                    <Search />
                    <input
                      type="search"
                      name={k}
                      aria-label="Search records"
                      defaultValue={value}
                      placeholder={t('Search') + ' ' + title(resource).toLowerCase()}
                    />
                  </label>
                )
              if (Array.isArray(options))
                return (
                  <select name={k} key={k} defaultValue={value} aria-label={title(k)}>
                    <option value="">
                      {t('All')} · {t(title(k))}
                    </option>
                    {options.filter(Boolean).map((option: any) => (
                      <option value={option.id ?? option} key={option.id ?? option}>
                        {typeof option === 'string' ? t(title(option)) : fullName(option)}
                      </option>
                    ))}
                  </select>
                )
              return (
                <label key={k} className="date-filter">
                  {t(title(k))}
                  <input name={k} type="date" defaultValue={value} />
                </label>
              )
            })}
            <button className="btn">
              <Filter size={16} />
              {t('Apply')}
            </button>
            {query && (
              <Link className="more" href={'/' + route}>
                {t('Clear')}
              </Link>
            )}
          </form>
        )}
        <RecordsTable rows={rows} resource={resource} report={report} />
        {collection?.last_page > 1 && (
          <div className="pages">
            <span>
              {collection.from}–{collection.to} / {count}
            </span>
            {collection.current_page > 1 && (
              <Link href={changePage(collection.current_page - 1)} className="btn small">
                <ChevronLeft />
                {t('Previous')}
              </Link>
            )}
            {collection.current_page < collection.last_page && (
              <Link href={changePage(collection.current_page + 1)} className="btn small">
                {t('Next')}
                <ChevronRight />
              </Link>
            )}
          </div>
        )}
      </section>
    </>
  )
}
export function Reports() {
  const { t } = useWorkspace()
  return (
    <>
      <Heading label="Reports" />
      <div className="panel">
        {Object.entries(reports).map(([key, m]) => (
          <Link className="queue-line" key={key} href={'/reports/' + key}>
            {t(title(key))}
            <small className="ml-auto">{t(title(m))}</small>
            <ArrowUpRight />
          </Link>
        ))}
      </div>
    </>
  )
}
export function Calendar({ query }: { query: string }) {
  const { data, error } = useResource('schedules/calendar?' + query),
    { t } = useWorkspace()
  if (!data) return <Pending error={error} />
  const start = new Date(data.month + '-01T12:00:00')
  const days = new Date(start.getFullYear(), start.getMonth() + 1, 0).getDate()
  return (
    <>
      <Link className="more mb-4" href="/schedules">
        <ArrowLeft />
        {t('Schedules')}
      </Link>
      <Heading label={start.toLocaleDateString('en-US', { month: 'long', year: 'numeric' })}>
        <Link className="btn" aria-label="Previous month" href={'?month=' + data.prevMonth}>
          <ChevronLeft />
        </Link>
        <Link aria-label="Next month" className="btn" href={'?month=' + data.nextMonth}>
          <ChevronRight />
        </Link>
      </Heading>
      <div className="panel scroll">
        <div className="calendar">
          {['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].map((day) => (
            <strong key={day}>{day}</strong>
          ))}
          {Array.from({ length: start.getDay() + days }, (_, i) => {
            const n = i - start.getDay() + 1,
              date = data.month + '-' + String(n).padStart(2, '0')
            return n < 1 ? (
              <div key={i} />
            ) : (
              <Link href={'/schedules?date=' + date} key={i}>
                {n}
                {data.schedules[date]?.map((r: Row) => (
                  <small key={r.id}>
                    {r.start_time.slice(0, 5)} {r.user.name}
                  </small>
                ))}
              </Link>
            )
          })}
        </div>
      </div>
    </>
  )
}
