'use client'
import { usePathname, useSearchParams } from 'next/navigation'
import { useWorkspace } from '@/lib/api'
import { Dashboard } from '@/components/dashboard'
import { Listing, Reports, Calendar } from '@/components/records'
import { Details } from '@/components/details'
import { Editor } from '@/components/editor'
import { Preferences } from '@/components/preferences'

export default function Page() {
  const path = usePathname(),
    query = useSearchParams().toString()
  const [resource, id, mode] = path.slice(1).split('/')
  const { session } = useWorkspace()
  if (
    !resource ||
    ['dashboard', 'login', 'register', 'forgot-password', 'reset-password'].includes(resource)
  )
    return <Dashboard />
  if (['ux-settings', 'profile'].includes(resource))
    return <Preferences key={resource} profile={resource === 'profile'} />
  if (!session.modules.includes(resource)) return <h1>Page unavailable</h1>
  if (resource === 'reports' && !id) return <Reports />
  if (resource === 'schedules' && id === 'calendar') return <Calendar query={query} />
  const route = path.slice(1)
  if (!id || resource === 'reports' || id === 'report' || id === 'dashboard')
    return <Listing key={path} route={route} query={query} />
  if (id === 'create' || mode === 'edit' || mode === 'discharge' || mode === 'result')
    return <Editor key={route} route={route} />
  return <Details key={route} route={route} />
}
