/*
 * Service worker de Revision Cours (PWA).
 * - Coquille de l'application précachée : l'app s'ouvre hors ligne.
 * - /assets/* (fichiers versionnés par Vite) : cache d'abord.
 * - Navigations : réseau d'abord, repli sur index.html hors ligne.
 * - /api et /sanctum ne sont JAMAIS mis en cache (données personnelles, cookies de session).
 * Changer VERSION à chaque modification de ce fichier pour purger les anciens caches.
 */
const VERSION = 'v1'
const SHELL_CACHE = `rc-shell-${VERSION}`
const ASSET_CACHE = `rc-assets-${VERSION}`
const SHELL = [
  '/',
  '/index.html',
  '/manifest.webmanifest',
  '/favicon.svg',
  '/icons/icon-192.png',
  '/icons/icon-512.png',
]

// Précache la coquille ET les fichiers d'entrée référencés par index.html (JS et CSS principaux) :
// la première visite est chargée avant l'activation du service worker, sans eux elle ne
// fonctionnerait pas hors ligne.
async function precache() {
  const shell = await caches.open(SHELL_CACHE)
  await shell.addAll(SHELL)
  const html = await (await shell.match('/index.html')).text()
  const entries = [...html.matchAll(/(?:src|href)="(\/assets\/[^"]+)"/g)].map((m) => m[1])
  await (await caches.open(ASSET_CACHE)).addAll(entries)
}

self.addEventListener('install', (event) => {
  event.waitUntil(precache().then(() => self.skipWaiting()))
})

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches
      .keys()
      .then((keys) =>
        Promise.all(
          keys
            .filter((k) => k.startsWith('rc-') && k !== SHELL_CACHE && k !== ASSET_CACHE)
            .map((k) => caches.delete(k)),
        ),
      )
      .then(() => self.clients.claim()),
  )
})

self.addEventListener('fetch', (event) => {
  const { request } = event
  if (request.method !== 'GET') return
  const url = new URL(request.url)
  if (url.origin !== self.location.origin) return
  if (url.pathname.startsWith('/api/') || url.pathname.startsWith('/sanctum/')) return

  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request)
        .then((response) => {
          const copy = response.clone()
          void caches.open(SHELL_CACHE).then((cache) => cache.put('/index.html', copy))
          return response
        })
        .catch(() =>
          caches
            .match('/index.html', { ignoreVary: true })
            .then((cached) => cached ?? Response.error()),
        ),
    )
    return
  }

  // Fichiers versionnés (/assets) et icônes : cache d'abord. ignoreVary, car le serveur
  // répond « Vary: Origin » et les scripts de module sont demandés avec un en-tête Origin.
  if (url.pathname.startsWith('/assets/') || url.pathname.startsWith('/icons/')) {
    event.respondWith(
      caches.match(request, { ignoreVary: true }).then(
        (cached) =>
          cached ??
          fetch(request).then((response) => {
            if (response.ok) {
              const copy = response.clone()
              void caches.open(ASSET_CACHE).then((cache) => cache.put(request, copy))
            }
            return response
          }),
      ),
    )
    return
  }

  // Autres fichiers de la coquille (favicon, manifeste) : réseau, repli sur le cache hors ligne.
  if (SHELL.includes(url.pathname)) {
    event.respondWith(
      fetch(request).catch(() =>
        caches
          .match(url.pathname, { ignoreVary: true })
          .then((cached) => cached ?? Response.error()),
      ),
    )
  }
})
