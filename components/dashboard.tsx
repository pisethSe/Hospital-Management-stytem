import { useState } from 'react'
import Link from 'next/link'
import { ArrowUpRight, CalendarDays, ChevronDown, Plus, UserPlus, ChevronRight } from 'lucide-react'
import { useWorkspace, useResource, fullName, dateText, display, money, type Row } from '@/lib/api'
import { Avatar, Status, More, Heading, Pending, Empty } from './shared'
import { RecordsTable } from './records'

export function Dashboard() {
  const { session, t } = useWorkspace()
  const [days, setDays] = useState(7)
  const { data: d, error } = useResource('dashboard?days=' + days)
  if (!d) return <Pending error={error} />
  const can = (key: string) => session.modules.includes(key)
  const stats = [
    ['Appointments today', d.appointmentsToday, d.confirmed + ' ' + t('confirmed'), 'appointments'],
    ['Total patients', d.totalPatients, d.totalDoctors + ' ' + t('active doctors'), 'patients'],
    ['Waiting now', d.waiting, d.inService + ' ' + t('in consultation'), 'queue'],
    ['Admitted patients', d.admittedPatients, d.availableBeds + ' ' + t('available beds'), 'admissions'],
  ]
  const billing = d.totalRevenueToday !== null
  return (
    <>
      <Heading label="Hospital overview" sub={dateText(session.today, true)}>
        {can('patients') && (
          <Link className="btn" href="/patients/create">
            <UserPlus />
            {t('Add patient')}
          </Link>
        )}
        {can('appointments') && (
          <Link className="btn primary" href="/appointments/create">
            <Plus />
            {t('New appointment')}
          </Link>
        )}
      </Heading>
      <section aria-label="Daily summary" className="panel summary">
        {stats.map(([name, val, sub, to]) => {
          const body = (
            <>
              <div className="flex items-center justify-between">
                {t(name)}
                {can(to) && <ArrowUpRight size={16} />}
              </div>
              <div className="stat">{val.toLocaleString()}</div>
              <small>{sub}</small>
            </>
          )
          return can(to) ? (
            <Link key={name} href={'/' + to}>
              {body}
            </Link>
          ) : (
            <div key={name}>{body}</div>
          )
        })}
      </section>
      <div className="dashgrid">
        <section className="panel chart-panel">
          <div className="panel-head">
            <h2>{t('Appointment volume')}</h2>
            <div className="period">
              <CalendarDays size={16} />
              <select
                aria-label="Chart period"
                value={days}
                onChange={(e) => setDays(Number(e.target.value))}
              >
                <option value={7}>{t('Last 7 days')}</option>
                <option value={14}>{t('Last 14 days')}</option>
              </select>
              <ChevronDown size={14} />
            </div>
          </div>
          <Volume series={d.series} />
        </section>
        {can('queue') ? (
          <section className="panel queue-box">
            <div className="panel-head">
              <h2>{t('Patient queue')}</h2>
              <More href="/queue" />
            </div>
            {d.queue.length ? (
              d.queue.map((r: Row) => (
                <Link href="/queue" key={r.id} className="queue-line">
                  <span className={'ticket ' + r.status}>{display('queue_number', r.queue_number)}</span>
                  <div className="truncate">
                    {fullName(r.patient)}
                    <small className="truncate">{fullName(r.doctor)}</small>
                  </div>
                  <Status value={r.status} />
                </Link>
              ))
            ) : (
              <Empty text="No patients waiting" />
            )}
          </section>
        ) : (
          <Summary data={d} />
        )}
      </div>
      {can('appointments') && (
        <section className="panel mt-5">
          <div className="panel-head">
            <h2>
              {t("Today's appointments")} <span className="count">{d.recentAppointments.length}</span>
            </h2>
            <More href="/appointments" />
          </div>
          <RecordsTable rows={d.recentAppointments.slice(0, 6)} resource="appointments" />
        </section>
      )}
      <div className="dashgrid">
        {can('patients') && (
          <section className="panel">
            <div className="panel-head">
              <h2>{t('Recent patients')}</h2>
              <More href="/patients" />
            </div>
            {d.recentPatients.length ? (
              d.recentPatients.map((r: Row) => (
                <Link className="queue-line" href={'/patients/' + r.id} key={r.id}>
                  <Avatar name={fullName(r)} />
                  <span>{fullName(r)}</span>
                  <small className="ml-auto">{r.patient_code}</small>
                  <ChevronRight />
                </Link>
              ))
            ) : (
              <Empty />
            )}
          </section>
        )}
        {can('queue') && (billing || can('medicines')) && <Summary data={d} />}
      </div>
    </>
  )
}
function Summary({ data: d }: { data: Row }) {
  const { session, t } = useWorkspace()
  const entries: [string, string, string][] = [
    ['Revenue today', money(d.totalRevenueToday), 'invoices'],
    ['Monthly revenue', money(d.monthlyRevenue), 'invoices'],
    ['Unpaid invoices', d.unpaidInvoices, 'invoices'],
    ['Low stock', d.lowStockMedicines, 'medicines?low_stock=1'],
    ['Lab orders', t('View all'), 'lab-orders'],
    ['Reports', t('View all'), 'reports'],
    ['Attendance', t('View all'), 'attendances'],
  ]
  return (
    <section className="panel">
      <div className="panel-head">
        <h2>{t('Operations')}</h2>
      </div>
      {entries
        .filter(([, , m]) => session.modules.includes(m.split('?')[0]))
        .map(([name, value, m]) => (
          <Link className="queue-line" key={name} href={'/' + m}>
            {t(name)}
            <span className="ml-auto">{value}</span>
            <ChevronRight size={15} />
          </Link>
        ))}
    </section>
  )
}
function Volume({ series }: { series: { date: string; total: number }[] }) {
  const { t } = useWorkspace()
  const [hover, setHover] = useState<number | null>(null)
  const total = series.reduce((n, p) => n + p.total, 0)
  const step = Math.max(1, Math.ceil(Math.max(...series.map((p) => p.total)) / 4))
  const points = series.map((p, i) => ({
    x: (600 * i) / (series.length - 1),
    y: 160 - (40 * p.total) / step,
  }))
  const path = points.reduce((d, p, i) => {
    if (!i) return 'M0 ' + p.y
    const prev = points[i - 1],
      dx = (p.x - prev.x) * 0.4
    return d + ' C' + (prev.x + dx) + ' ' + prev.y + ' ' + (p.x - dx) + ' ' + p.y + ' ' + p.x + ' ' + p.y
  }, '')
  const label = (i: number) =>
    new Date(series[i].date + 'T12:00:00').toLocaleDateString('en-US', {
      month: 'short',
      day: 'numeric',
    })
  const active = hover ?? points.length - 1
  return (
    <div className="volume">
      <div className="flex gap-2 items-baseline">
        <span className="stat">{total}</span>
        <small>{t('appointments')}</small>
      </div>
      <div className={'plot days-' + points.length} onMouseLeave={() => setHover(null)}>
        {[0, 1, 2, 3, 4].map((n) => (
          <div key={n} className="gridline" style={{ bottom: n * 25 + '%' }}>
            <small>{step * n}</small>
          </div>
        ))}
        <svg viewBox="0 0 600 160" preserveAspectRatio="none" aria-hidden>
          <defs>
            <linearGradient id="fill" x1="0" x2="0" y1="0" y2="1">
              <stop stopColor="currentColor" stopOpacity=".19" />
              <stop offset="1" stopColor="currentColor" stopOpacity=".015" />
            </linearGradient>
          </defs>
          <path d={path + ' V160 H0 Z'} fill="url(#fill)" />
          <path
            d={path}
            fill="none"
            stroke="currentColor"
            strokeWidth="2.5"
            vectorEffect="non-scaling-stroke"
          />
        </svg>
        {points.map((p, i) => (
          <button
            key={i}
            className={'point ' + (active === i ? 'chosen' : '')}
            style={{ left: p.x / 6 + '%', width: 90 / points.length + '%' }}
            onFocus={() => setHover(i)}
            onBlur={() => setHover(null)}
            onMouseEnter={() => setHover(i)}
            onClick={() => setHover(i)}
            aria-label={label(i) + ' · ' + series[i].total + ' appointments'}
          >
            <i style={{ top: p.y / 1.6 + '%' }} />
            {(series.length === 7 || i % 2 === 0 || i === 13) && <small>{label(i)}</small>}
            {hover === i && (
              <span className="tip" style={{ top: p.y / 1.6 + '%' }}>
                {series[i].total}
              </span>
            )}
          </button>
        ))}
      </div>
    </div>
  )
}
