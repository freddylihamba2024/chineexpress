import { Outlet } from 'react-router'
import { OfflineBanner } from '@/components/shared/OfflineBanner'
import { UpdatePrompt } from '@/components/shared/UpdatePrompt'

export function RootLayout() {
  return (
    <>
      <OfflineBanner />
      <Outlet />
      <UpdatePrompt />
    </>
  )
}
