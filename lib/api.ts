import { createContext, useContext, useEffect, useState } from 'react'
import { title } from './modules'
import khmer from '../api/lang/km.json'

// Resources vary by module. Scalar rendering is centralized in display().
export type Row = Record<string, any>
export type Session = {
  user: { id: number; name: string; email: string; role: string } | null
  preferences: Record<string, string>
  modules: string[]
  csrf: string
  today: string
  unread: number
  demo: boolean
  setup: boolean
}
export type Context = {
  session: Session
  t: (label: string) => string
  refresh: () => void
  revision: number
  save: (url: string, values?: Row, method?: string, next?: string) => Promise<void>
  busy: boolean
}
export const WorkspaceContext = createContext<Context>(null!)
export const useWorkspace = () => useContext(WorkspaceContext)
export class ApiError extends Error {
  constructor(
    message: string,
    public errors: Record<string, string[]>,
    public status: number,
  ) {
    super(message)
  }
}
export async function request<T = Row>(path: string, init?: RequestInit): Promise<T> {
  const response = await fetch('/api/' + path, {
    cache: 'no-store',
    ...init,
    headers: { Accept: 'application/json', ...init?.headers },
  })
  const data = await response.json().catch(() => null)
  if (!response.ok || !data)
    throw new ApiError(
      data?.message || 'Unable to load hospital data',
      data?.errors || {},
      response.status,
    )
  return data
}
export function useResource(path: string) {
  const { revision, refresh } = useWorkspace()
  const [state, setState] = useState<{ path: string; data?: Row; error?: string }>({ path: '' })
  useEffect(() => {
    const cancel = new AbortController()
    request(path, { signal: cancel.signal })
      .then((data) => setState({ path, data }))
      .catch((e) => {
        if (cancel.signal.aborted) return
        if (e.status === 401) refresh()
        setState({ path, error: e.message })
      })
    return () => cancel.abort()
  }, [path, revision, refresh])
  return state.path === path ? state : { path }
}
const dictionary: Record<string, string> = {
  ...khmer,
  Overview: 'ទិដ្ឋភាពទូទៅ',
  'Hospital overview': 'ទិដ្ឋភាពទូទៅនៃមន្ទីរពេទ្យ',
  'Patient queue': 'ជួររង់ចាំ',
  'Appointments today': 'ការណាត់ជួបថ្ងៃនេះ',
  'Appointment volume': 'ចំនួនការណាត់ជួប',
  'Patient care': 'ការថែទាំអ្នកជំងឺ',
  'Clinical records': 'កំណត់ត្រាគ្លីនិក',
  'Inpatient care': 'ការសម្រាកព្យាបាល',
  Staff: 'បុគ្គលិក',
  'Add patient': 'បន្ថែមអ្នកជំងឺ',
  'New appointment': 'ការណាត់ជួបថ្មី',
  'In consultation': 'កំពុងពិគ្រោះ',
  'Waiting now': 'កំពុងរង់ចាំ',
  'Hospital Management': 'ការគ្រប់គ្រងមន្ទីរពេទ្យ',
  'Search patients or pages': 'ស្វែងរកអ្នកជំងឺ ឬទំព័រ',
  'Last 7 days': '៧ ថ្ងៃចុងក្រោយ',
  'Last 14 days': '១៤ ថ្ងៃចុងក្រោយ',
}
const lookup = new Map(Object.entries(dictionary).map(([k, v]) => [k.toLowerCase(), v]))
export function translator(language: string) {
  return (key: string) => (language === 'km' ? lookup.get(key.toLowerCase()) || key : key)
}
export const money = (n: number | string) =>
  Number(n).toLocaleString('en-US', { style: 'currency', currency: 'USD' })
export const dateText = (value: string, long = false) =>
  new Date(value.slice(0, 10) + 'T12:00:00').toLocaleDateString(
    'en-US',
    long
      ? { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }
      : { day: 'numeric', month: 'short', year: 'numeric' },
  )
export function fullName(row?: Row): string {
  if (!row) return '—'
  return row.first_name
    ? [row.first_name, row.last_name].join(' ')
    : row.name ||
        row.user?.name ||
        row.medicine_name ||
        row.test_name ||
        row.invoice_code ||
        row.order_code ||
        row.visit_code ||
        row.admission_code ||
        row.policy_number ||
        row.room_no ||
        row.bed_no ||
        row.description ||
        row.diagnosis ||
        row.patient_code ||
        '#' + row.id
}
export function display(key: string, v: any): string {
  if (v == null || v === '') return '—'
  if (typeof v === 'boolean') return v ? 'Yes' : 'No'
  if (Array.isArray(v)) return String(v.length)
  if (typeof v === 'object') return fullName(v)
  if (/^(appointment_time|start_time|end_time|clock_in|clock_out|admit_time|discharge_time)$/.test(key))
    return String(v).slice(0, 5)
  if (/^\d{4}-\d{2}-\d{2}/.test(v))
    return dateText(v) + (key.endsWith('_at') ? ' · ' + String(v).slice(11, 16) : '')
  if (
    /(_amount|_price|_fee|_charge|_cost|^amount|^price|^discount|^coverage_limit|^total$|^totalRevenue|^totalApproved|^totalClaimed|^totalCoPay)/.test(
      key,
    )
  )
    return money(v)
  if (key.includes('percentage')) return v + '%'
  if (
    [
      'role',
      'status',
      'gender',
      'type',
      'shift',
      'room_type',
      'payment_method',
      'action',
      'priority_level',
      'consultation_status',
      'visit_type',
    ].includes(key)
  )
    return title(v)
  if (key === 'auditable_type') return String(v).split('\\').pop()!
  if (key === 'queue_number') return 'Q' + String(v).split('-').pop()
  return String(v)
}
