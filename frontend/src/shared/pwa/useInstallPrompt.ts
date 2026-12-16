import { useCallback, useEffect, useState } from 'react'

interface BeforeInstallPromptEvent extends Event {
  prompt: () => Promise<void>
  userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>
}

let deferred: BeforeInstallPromptEvent | null = null
const listeners = new Set<() => void>()

if (typeof window !== 'undefined') {
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault()
    deferred = e as BeforeInstallPromptEvent
    listeners.forEach((l) => l())
  })
  window.addEventListener('appinstalled', () => {
    deferred = null
    listeners.forEach((l) => l())
  })
}

function isStandalone() {
  return typeof window !== 'undefined' && window.matchMedia?.('(display-mode: standalone)').matches
}

/** Bouton « Installer l'application » (Chrome, Edge, Android). Sur iOS : Partager › Sur l'écran d'accueil. */
export function useInstallPrompt() {
  const [canInstall, setCanInstall] = useState(() => deferred !== null)
  const [installed, setInstalled] = useState(isStandalone)

  useEffect(() => {
    const update = () => {
      setCanInstall(deferred !== null)
      setInstalled(isStandalone())
    }
    listeners.add(update)
    return () => {
      listeners.delete(update)
    }
  }, [])

  const install = useCallback(async () => {
    if (!deferred) return false
    await deferred.prompt()
    const { outcome } = await deferred.userChoice
    deferred = null
    setCanInstall(false)
    return outcome === 'accepted'
  }, [])

  return { canInstall, installed, install }
}
