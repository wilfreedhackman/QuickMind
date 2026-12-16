import { QueryClient } from '@tanstack/react-query'

export const queryClient = new QueryClient({
  defaultOptions: {
    // offlineFirst : hors ligne (PWA), la requête est tentée et échoue proprement
    // au lieu de rester « en pause » indéfiniment sur un écran de chargement.
    queries: {
      staleTime: 60_000,
      retry: 1,
      refetchOnWindowFocus: false,
      networkMode: 'offlineFirst',
    },
    mutations: { networkMode: 'offlineFirst' },
  },
})
