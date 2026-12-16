/**
 * Enregistre le service worker (public/sw.js) en production uniquement :
 * en développement, Vite sert les modules à la volée et un cache gênerait.
 */
export function registerServiceWorker() {
  if (!import.meta.env.PROD || !('serviceWorker' in navigator)) return
  window.addEventListener('load', () => {
    navigator.serviceWorker.register('/sw.js').catch(() => {
      // Pas de service worker : l'application fonctionne normalement, sans hors-ligne.
    })
  })
}
