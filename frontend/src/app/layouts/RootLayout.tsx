import { Outlet } from 'react-router'
import { OfflineBanner } from '@/components/shared/OfflineBanner'
import { AutoUpdate } from '@/components/shared/AutoUpdate'

export function RootLayout() {
  return (
    <>
      <OfflineBanner />
      <Outlet />
      <AutoUpdate />
    </>
  )
}
