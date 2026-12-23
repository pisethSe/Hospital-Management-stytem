'use client'
import Link from 'next/link'
import { usePathname, useRouter } from 'next/navigation'
import { useState, useEffect, useCallback, useRef } from 'react'
import {
  Bell,
  Search,
  PanelLeft,
  Menu,
  ChevronDown,
  ChevronRight,
  Settings,
  LogOut,
  X,
  CheckCircle2,
  ArrowUpRight,
  Eye,
  EyeOff,
  UserRound,
} from 'lucide-react'
import {
  request,
  WorkspaceContext,
  ApiError,
  translator,
  useWorkspace,
  fullName,
  type Session,
  type Row,
} from '@/lib/api'
import { groups, title } from '@/lib/modules'
import { Brand, Pending, Avatar } from './shared'

export function Workspace({ children }: { children: React.ReactNode }) {
  const [session, setSession] = useState<Session>(),
    [error, setError] = useState(''),
    [busy, setBusy] = useState(false),
    [revision, setRevision] = useState(0),
    [toast, setToast] = useState('')
  const router = useRouter(),
    path = usePathname()
  const refresh = useCallback(() => {
    request<Session>('session')
      .then(setSession)
      .catch((e) => setError(e.message))
  }, [])
  useEffect(refresh, [refresh])
  useEffect(() => {
    if (!toast) return
    const timer = setTimeout(() => setToast(''), 3500)
    return () => clearTimeout(timer)
  }, [toast])
  const locale = session?.preferences.language || 'en',
    theme = session?.preferences.theme
  useEffect(() => {
    document.documentElement.lang = locale
    const colors = window.matchMedia('(prefers-color-scheme: dark)')
    const apply = () => {
      document.documentElement.dataset.theme =
        theme === 'system' ? (colors.matches ? 'dark' : 'light') : theme || 'light'
    }
    apply()
    colors.addEventListener('change', apply)
    document.documentElement.dataset.size = session?.preferences.font_size || 'medium'
    return () => colors.removeEventListener('change', apply)
  }, [locale, theme, session])
  if (!session || error) return <Pending error={error} />
  async function save(url: string, values: Row = {}, method = 'POST', next?: string) {
    setBusy(true)
    try {
      const result = await request(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': session!.csrf },
        body: JSON.stringify(values),
      })
      if (
        [
          'login',
          'register',
          'logout',
          'ux-settings',
          'ux-settings/reset',
          'profile',
          'notifications/read-all',
        ].includes(url) ||
        url.endsWith('/read')
      ) {
        const updated = await request<Session>('session')
        setSession(updated)
        if (url === 'login' || url === 'register') {
          const landing = updated.preferences.landing_page || 'dashboard'
          next = updated.modules.includes(landing) ? '/' + landing : '/dashboard'
        }
      }
      if (next) router.push(next)
      if (result.message && !['login', 'logout', 'register'].includes(url))
        setToast(result.message.replace(/-/g, ' '))
      setRevision((n) => n + 1)
    } catch (e) {
      if (e instanceof ApiError && [401, 419].includes(e.status)) refresh()
      throw e
    } finally {
      setBusy(false)
    }
  }
  const authenticated = !!session.user
  return (
    <WorkspaceContext.Provider value={{ session, t: translator(locale), busy, save, revision, refresh }}>
      {authenticated ? <Shell>{children}</Shell> : <SignIn key={path} />}
      {toast && (
        <div role="status" className="toast">
          <CheckCircle2 />
          {toast}
          <button aria-label="Dismiss" onClick={() => setToast('')}>
            <X />
          </button>
        </div>
      )}
    </WorkspaceContext.Provider>
  )
}
function SignIn() {
  const { save, session, busy } = useWorkspace()
  const path = usePathname(),
    [err, setErr] = useState(''),
    [reveal, setReveal] = useState(false),
    [sent, setSent] = useState(false)
  const reset = path.startsWith('/reset-password/'),
    forgot = path === '/forgot-password',
    setup = session.setup
  const label = setup
    ? 'Create administrator'
    : forgot
      ? 'Reset password'
      : reset
        ? 'Set new password'
        : 'Staff sign in'
  const action = setup ? 'register' : forgot ? 'forgot-password' : reset ? 'reset-password' : 'login'
  async function submit(values: Row) {
    setErr('')
    if (reset) values.token = path.split('/')[2]
    try {
      await save(action, values, 'POST', reset ? '/login' : undefined)
      if (forgot) setSent(true)
    } catch (e) {
      setErr((e as Error).message)
    }
  }
  return (
    <main className="auth">
      <div className="flex flex-col auth-form">
        <Brand />
        <form
          className="my-auto grid gap-5 w-full max-w-[384px] self-center"
          onSubmit={(e) => {
            e.preventDefault()
            submit(Object.fromEntries(new FormData(e.currentTarget)))
          }}
        >
          <div>
            <h1>{label}</h1>
            <p className="mt-2">
              {setup
                ? 'Set up the first staff account for this hospital.'
                : forgot
                  ? 'Enter your staff email to receive a reset link.'
                  : reset
                    ? 'Choose a new password for your account.'
                    : 'Use your hospital email and password to continue.'}
            </p>
          </div>
          {setup && (
            <label>
              Full name
              <input required name="name" autoComplete="name" />
            </label>
          )}
          <label>
            Email address
            <input
              name="email"
              type="email"
              autoComplete="username"
              required
              defaultValue={reset ? new URLSearchParams(location.search).get('email') || '' : ''}
              placeholder="name@hospital.org"
            />
          </label>
          {!forgot && (
            <label>
              Password
              <div className="relative">
                <input
                  name="password"
                  type={reveal ? 'text' : 'password'}
                  required
                  autoComplete={reset || setup ? 'new-password' : 'current-password'}
                />
                <button
                  type="button"
                  className="absolute right-3 top-3"
                  aria-label={reveal ? 'Hide password' : 'Show password'}
                  onClick={() => setReveal(!reveal)}
                >
                  {reveal ? <EyeOff /> : <Eye />}
                </button>
              </div>
            </label>
          )}
          {(setup || reset) && (
            <label>
              Confirm password
              <input type="password" name="password_confirmation" required autoComplete="new-password" />
            </label>
          )}
          {action === 'login' && (
            <div className="flex justify-between">
              <label className="inline-check">
                <input type="checkbox" name="remember" />
                Remember me
              </label>
              <Link className="more" href="/forgot-password">
                Forgot password?
              </Link>
            </div>
          )}
          {err && (
            <div className="error" role="alert">
              {err}
            </div>
          )}
          {sent && <p role="status">Check your email for the reset link.</p>}
          <button className="btn primary" disabled={busy}>
            {action === 'login' ? 'Sign in' : forgot ? 'Send reset link' : label}
          </button>
          {action === 'login' && session.demo && (
            <button
              className="btn"
              type="button"
              disabled={busy}
              onClick={() => submit({ email: 'admin@hms.test', password: 'Hms-demo-2026' })}
            >
              Open demo workspace <ArrowUpRight />
            </button>
          )}
          {(forgot || reset) && (
            <Link className="more justify-center" href="/login">
              Back to sign in
            </Link>
          )}
        </form>
        <p className="muted text-xs">HMS · Hospital Management</p>
      </div>
      <div className="campus" aria-hidden>
        <img src="/campus.svg" alt="" />
      </div>
    </main>
  )
}
function Shell({ children }: { children: React.ReactNode }) {
  const { session, t, save } = useWorkspace()
  const path = usePathname(),
    section = path.split('/')[1] || 'dashboard'
  const [open, setOpen] = useState(false),
    [collapsed, toggle] = useState(session.preferences.sidebar_mode === 'collapsed'),
    [expanded, setExpanded] = useState(''),
    [search, setSearch] = useState(false),
    [alert, setAlert] = useState('')
  useEffect(() => {
    toggle(session.preferences.sidebar_mode === 'collapsed')
  }, [session.preferences.sidebar_mode])
  const user = session.user!,
    canFind = session.modules.includes('patients')
  const available = (keys: string[]) =>
    keys.filter((key) => key === 'dashboard' || session.modules.includes(key))
  useEffect(() => {
    setOpen(false)
    setSearch(false)
    setExpanded(groups.find((g) => g[2].includes(section))?.[0] || '')
    window.scrollTo(0, 0)
  }, [path, section])
  useEffect(() => {
    function key(e: KeyboardEvent) {
      if (e.key === 'Escape') setOpen(false)
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault()
        setSearch(true)
      }
    }
    window.addEventListener('keydown', key)
    return () => window.removeEventListener('keydown', key)
  }, [])
  const nav = (start: number, end: number) =>
    groups.slice(start, end).map(([label, Icon, all]) => {
      const modules = available(all),
        active = all.includes(section),
        opened = expanded === label
      if (!modules.length) return null
      if (all.length === 1)
        return (
          <Link
            key={label}
            href={'/' + modules[0]}
            className={'nav ' + (active ? 'selected' : '')}
            title={t(label)}
          >
            <Icon />
            <span>{t(label)}</span>
          </Link>
        )
      return (
        <div key={label}>
          <button
            title={t(label)}
            className={'nav ' + (active && !opened ? 'selected' : '')}
            aria-expanded={opened}
            onClick={() => {
              toggle(false)
              setExpanded(opened ? '' : label)
            }}
          >
            <Icon />
            <span>{t(label)}</span>
            {opened ? <ChevronDown className="ml-auto" /> : <ChevronRight className="ml-auto" />}
          </button>
          {opened && (
            <div className="subnav">
              {modules.map((key) => (
                <Link
                  key={key}
                  className={'nav ' + (key === section ? 'selected' : '')}
                  href={'/' + key}
                >
                  {t(title(key))}
                </Link>
              ))}
            </div>
          )}
        </div>
      )
    })
  return (
    <div
      className={
        'shell ' +
        (collapsed ? 'collapsed ' : '') +
        (open ? 'open ' : '') +
        (session.preferences.table_mode === 'compact' ? 'compact' : '')
      }
    >
      {open && <button aria-label="Close navigation" className="scrim" onClick={() => setOpen(false)} />}
      <aside>
        <Link className="brand-link" href="/dashboard">
          <Brand />
        </Link>
        <nav>
          <div className="nav-label">{t('Workspace')}</div>
          {nav(0, 5)}
          {groups.slice(5, 10).some((g) => available(g[2]).length > 0) && (
            <div className="nav-label">{t('Patient care')}</div>
          )}
          {nav(5, 10)}
          <div className="nav-label">{t('Management')}</div>
          {nav(10, 13)}
          <Link
            className={'nav ' + (section === 'ux-settings' ? 'selected' : '')}
            href="/ux-settings"
            title={t('Settings')}
          >
            <Settings />
            <span>{t('Settings')}</span>
          </Link>
        </nav>
        <footer>
          <Link href="/profile" title={t('My profile')} className="account">
            <Avatar name={user.name} />
            <div className="truncate">
              {user.name}
              <small>{t(title(user.role))}</small>
            </div>
          </Link>
          <button
            className="icon"
            aria-label="Sign out"
            title={t('Sign out')}
            onClick={() => save('logout', {}, 'POST', '/login').catch((e) => setAlert(e.message))}
          >
            <LogOut />
          </button>
        </footer>
      </aside>
      <div className="main">
        <header>
          <button
            className="icon max-lg:hidden!"
            aria-label="Toggle sidebar"
            onClick={() => toggle(!collapsed)}
          >
            <PanelLeft />
          </button>
          <button
            className="icon lg:hidden!"
            aria-label="Menu"
            aria-expanded={open}
            onClick={() => {
              toggle(false)
              setOpen(true)
            }}
          >
            <Menu />
          </button>
          <div className="crumb">
            <span>HMS</span>
            <ChevronRight />
            {t(title(section))}
          </div>
          <button className="search" aria-label="Search" onClick={() => setSearch(true)}>
            <Search />
            <span>{t(canFind ? 'Search patients or pages' : 'Search pages')}</span>
            <kbd>⌘ K</kbd>
          </button>
          <Link className="icon relative" aria-label="Notifications" href="/notifications">
            <Bell />
            {session.unread > 0 && <i className="unread" />}
          </Link>
          <Link href="/profile" aria-label="My profile">
            <Avatar name={user.name} />
          </Link>
        </header>
        <main className="content">
          {alert && <div className="error">{alert}</div>}
          {children}
        </main>
      </div>
      {search && <Finder close={() => setSearch(false)} />}
    </div>
  )
}
function Finder({ close }: { close: () => void }) {
  const { session, t } = useWorkspace(),
    dialog = useRef<HTMLDialogElement>(null)
  const [query, setQuery] = useState(''),
    [patients, setPatients] = useState<Row[]>([])
  useEffect(() => {
    dialog.current?.showModal()
  }, [])
  useEffect(() => {
    const c = new AbortController()
    setPatients([])
    if (!query.trim() || !session.modules.includes('patients')) return
    const timeout = setTimeout(
      () =>
        request('patients?search=' + encodeURIComponent(query), { signal: c.signal })
          .then((res) => setPatients(res.patients.data))
          .catch(() => {}),
      200,
    )
    return () => {
      c.abort()
      clearTimeout(timeout)
    }
  }, [query, session.modules])
  const modules = ['dashboard', ...session.modules, 'ux-settings', 'profile'].filter((m) =>
    t(title(m)).toLowerCase().includes(query.toLowerCase()),
  )
  return (
    <dialog
      className="finder"
      ref={dialog}
      onCancel={close}
      onClick={(e) => {
        if (e.target === dialog.current) close()
      }}
      aria-label="Search"
    >
      <div>
        <div className="flex gap-3 items-center p-4 border-b">
          <Search />
          <input
            autoFocus
            aria-label="Search patients or pages"
            placeholder={t('Search')}
            value={query}
            onChange={(e) => setQuery(e.target.value)}
          />
          <button className="icon" aria-label="Close" onClick={close}>
            <X />
          </button>
        </div>
        <div className="p-3">
          {patients.slice(0, 5).map((p) => (
            <Link className="nav" onClick={close} key={p.id} href={'/patients/' + p.id}>
              <UserRound />
              {fullName(p)} <small>{p.patient_code}</small>
            </Link>
          ))}
          {modules.map((m) => (
            <Link key={m} className="nav" onClick={close} href={'/' + m}>
              {t(title(m))}
              <ArrowUpRight className="ml-auto" />
            </Link>
          ))}
          {!patients.length && !modules.length && <p className="p-3">{t('No results')}</p>}
        </div>
      </div>
    </dialog>
  )
}
