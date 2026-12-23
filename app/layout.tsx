import type { Metadata } from 'next'
import '@fontsource-variable/dm-sans'
import '@fontsource-variable/noto-sans-khmer'
import './globals.css'
import { Suspense } from 'react'
import { Workspace } from '@/components/workspace'

export const metadata: Metadata = {
  title: 'HMS · Hospital Management',
  description: 'Hospital staff workspace',
  icons: { icon: '/hms.svg' },
  robots: { index: false, follow: false },
}
export default function Layout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en">
      <body>
        <Suspense>
          <Workspace>{children}</Workspace>
        </Suspense>
      </body>
    </html>
  )
}
