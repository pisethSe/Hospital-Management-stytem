import Link from 'next/link'
import { ChevronRight, LoaderCircle, Inbox } from 'lucide-react'
import { display, useWorkspace } from '@/lib/api'
export function Brand() {
  return (
    <div className="brand">
      <img alt="" src="/hms.svg" width="36" height="36" />
      <div>
        HMS<small>Hospital Management</small>
      </div>
    </div>
  )
}
export function Avatar({ name }: { name: string }) {
  return (
    <span aria-hidden className={'avatar tint' + (name.charCodeAt(0) % 5)}>
      {name
        .replace(/^Dr\. /, '')
        .split(/\s+/)
        .slice(0, 2)
        .map((n) => n[0])
        .join('')
        .toUpperCase()}
    </span>
  )
}
export function Status({ value }: { value: string }) {
  const { t } = useWorkspace()
  return <span className={'status ' + value}>{t(display('status', value))}</span>
}
export function More({ href, label = 'View all' }: { href: string; label?: string }) {
  const { t } = useWorkspace()
  return (
    <Link className="more" href={href}>
      {t(label)}
      <ChevronRight size={15} />
    </Link>
  )
}
export function Pending({ error }: { error?: string }) {
  return error ? (
    <div role="alert" className="empty">
      <p>{error}</p>
      <button className="btn" onClick={() => location.reload()}>
        Retry
      </button>
    </div>
  ) : (
    <div role="status" className="empty">
      <LoaderCircle className="animate-spin" aria-label="Loading" />
    </div>
  )
}
export function Empty({ text = 'No records found' }: { text?: string }) {
  const { t } = useWorkspace()
  return (
    <div className="empty">
      <Inbox size={28} />
      {t(text)}
    </div>
  )
}
export function Heading({
  label,
  sub,
  children,
}: {
  label: string
  sub?: string
  children?: React.ReactNode
}) {
  const { t } = useWorkspace()
  return (
    <div className="page-heading">
      <div>
        <h1>{t(label)}</h1>
        {sub && <p>{t(sub)}</p>}
      </div>
      <div className="actions">{children}</div>
    </div>
  )
}
