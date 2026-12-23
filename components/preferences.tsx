import { useState } from 'react'
import { useWorkspace } from '@/lib/api'
import { title } from '@/lib/modules'
import { Heading } from './shared'

export function Preferences({ profile }: { profile: boolean }) {
  const { session, save, t, busy } = useWorkspace()
  const [error, setError] = useState('')
  const choices: Record<string, string[]> = {
    language: ['en', 'km'],
    theme: ['light', 'dark', 'system'],
    font_size: ['medium', 'small', 'large'],
    landing_page: [
      'dashboard',
      ...session.modules.filter((k) =>
        [
          'patients',
          'appointments',
          'queue',
          'reports',
          'admissions',
          'medicines',
          'lab-orders',
          'invoices',
        ].includes(k),
      ),
    ],
    sidebar_mode: ['expanded', 'collapsed'],
    table_mode: ['normal', 'compact'],
    rows_per_page: ['10', '25', '50', '100'],
    form_layout: ['two_columns', 'single_column'],
    confirm_before_submit: ['off', 'on'],
  }
  const submit = (url: string) => (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault()
    setError('')
    const form = e.currentTarget
    save(url, Object.fromEntries(new FormData(form)), url === 'password' ? 'PUT' : 'PATCH')
      .then(() => {
        if (url === 'password') form.reset()
      })
      .catch((err) => setError(err.message))
  }
  return (
    <div className="editor">
      <Heading label={profile ? 'My profile' : 'Settings'} />
      {error && (
        <p className="error" role="alert">
          {error}
        </p>
      )}
      {profile ? (
        <>
          <form className="panel form-panel mb-5" onSubmit={submit('profile')}>
            <h2 className="mb-5">{t('Account details')}</h2>
            <div className="form-grid">
              <label>
                {t('Name')}
                <input name="name" defaultValue={session.user!.name} required />
              </label>
              <label>
                {t('Email')}
                <input type="email" name="email" defaultValue={session.user!.email} required />
              </label>
            </div>
            <div className="form-actions">
              <button className="btn primary" disabled={busy}>
                {t('Save changes')}
              </button>
            </div>
          </form>
          <form className="panel form-panel mb-5" onSubmit={submit('password')}>
            <h2 className="mb-5">{t('Change password')}</h2>
            <div className="form-grid">
              <label className="span">
                {t('Current password')}
                <input
                  name="current_password"
                  type="password"
                  autoComplete="current-password"
                  required
                />
              </label>
              <label>
                {t('New password')}
                <input name="password" type="password" autoComplete="new-password" required />
              </label>
              <label>
                {t('Confirm password')}
                <input
                  name="password_confirmation"
                  type="password"
                  autoComplete="new-password"
                  required
                />
              </label>
            </div>
            <div className="form-actions">
              <button className="btn primary" disabled={busy}>
                {t('Update password')}
              </button>
            </div>
          </form>
          <button
            className="btn"
            onClick={() => save('logout', {}, 'POST', '/login').catch((e) => setError(e.message))}
          >
            {t('Sign out')}
          </button>
        </>
      ) : (
        <form
          key={JSON.stringify(session.preferences)}
          className="panel form-panel"
          onSubmit={submit('ux-settings')}
        >
          <div className="form-grid">
            {Object.entries(choices).map(([key, opts]) => (
              <label key={key}>
                {t(title(key))}
                <select name={key} defaultValue={session.preferences[key] || opts[0]}>
                  {opts.map((o) => (
                    <option key={o} value={o}>
                      {o === 'km' ? 'ខ្មែរ' : o === 'en' ? 'English' : t(title(o))}
                    </option>
                  ))}
                </select>
              </label>
            ))}
          </div>
          <div className="form-actions">
            <button
              className="btn"
              type="button"
              onClick={() => save('ux-settings/reset').catch((e) => setError(e.message))}
            >
              {t('Reset to defaults')}
            </button>
            <button className="btn primary" disabled={busy}>
              {t('Save changes')}
            </button>
          </div>
        </form>
      )}
    </div>
  )
}
