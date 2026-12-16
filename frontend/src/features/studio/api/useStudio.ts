import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '@/shared/api/http'
import type {
  ImportPreview,
  StudioLesson,
  StudioQaCard,
  StudioQuizQuestion,
  StudioTp,
  StudioWorkshop,
  TpImportPreview,
  LessonInput,
  QaCardInput,
  QuizQuestionInput,
  WorkshopInput,
} from './types'

const LIST_KEY = ['studio', 'workshops'] as const
const workshopKey = (id: number) => ['studio', 'workshop', id] as const

export function useMyWorkshops() {
  return useQuery({
    queryKey: LIST_KEY,
    queryFn: async () => (await http.get<{ data: StudioWorkshop[] }>('/me/workshops')).data.data,
  })
}

export function useMyWorkshop(id: number | undefined) {
  return useQuery({
    queryKey: workshopKey(id ?? 0),
    enabled: id !== undefined,
    queryFn: async () =>
      (await http.get<{ data: StudioWorkshop }>(`/me/workshops/${id}`)).data.data,
  })
}

/** Après toute écriture : rafraîchir « Mes workshops » ET les écrans de révision. */
function useInvalidate(workshopId?: number) {
  const qc = useQueryClient()
  return () => {
    void qc.invalidateQueries({ queryKey: LIST_KEY })
    if (workshopId) void qc.invalidateQueries({ queryKey: workshopKey(workshopId) })
    void qc.invalidateQueries({ queryKey: ['workshops'] })
    void qc.invalidateQueries({ queryKey: ['workshop'] })
    void qc.invalidateQueries({ queryKey: ['lessons'] })
    void qc.invalidateQueries({ queryKey: ['qa-cards'] })
    void qc.invalidateQueries({ queryKey: ['dashboard'] })
  }
}

export function useSaveWorkshop(id?: number) {
  const qc = useQueryClient()
  const invalidate = useInvalidate(id)
  return useMutation({
    mutationFn: async (input: Partial<WorkshopInput>) =>
      id
        ? (await http.patch<{ data: StudioWorkshop }>(`/me/workshops/${id}`, input)).data.data
        : (await http.post<{ data: StudioWorkshop }>('/me/workshops', input)).data.data,
    onSuccess: (w) => {
      qc.setQueryData(workshopKey(w.id), w)
      invalidate()
    },
  })
}

/** Analyse du fichier .md, sans rien enregistrer. */
export function usePreviewImport() {
  return useMutation({
    mutationFn: async (markdown: string) =>
      (await http.post<{ data: ImportPreview }>('/me/workshops/import/preview', { markdown })).data
        .data,
  })
}

/** Crée le cours décrit par le fichier .md (publié, privé). */
export function useImportWorkshop() {
  const invalidate = useInvalidate()
  return useMutation({
    mutationFn: async (markdown: string) =>
      (await http.post<{ data: StudioWorkshop }>('/me/workshops/import', { markdown })).data.data,
    onSuccess: invalidate,
  })
}

export function useDeleteWorkshop() {
  const invalidate = useInvalidate()
  return useMutation({
    mutationFn: async (id: number) => {
      await http.delete(`/me/workshops/${id}`)
    },
    onSuccess: invalidate,
  })
}

const TPS_KEY = ['studio', 'tps'] as const

export function useMyTps() {
  return useQuery({
    queryKey: TPS_KEY,
    queryFn: async () => (await http.get<{ data: StudioTp[] }>('/me/tps')).data.data,
  })
}

/** Après une écriture sur un TP : « Mes workshops », la liste des TP, l'espace public. */
function useInvalidateTps() {
  const qc = useQueryClient()
  return () => {
    void qc.invalidateQueries({ queryKey: TPS_KEY })
    void qc.invalidateQueries({ queryKey: ['tps'] })
    void qc.invalidateQueries({ queryKey: ['tp'] })
    void qc.invalidateQueries({ queryKey: ['workshops', 'public-tps'] })
  }
}

/** Analyse d'un TP SQL : le serveur exécute schéma, données et solutions dans le bac à sable. */
export function usePreviewTpImport() {
  return useMutation({
    mutationFn: async (markdown: string) =>
      (await http.post<{ data: TpImportPreview }>('/me/tps/import/preview', { markdown })).data
        .data,
  })
}

export function useImportTp() {
  const invalidate = useInvalidateTps()
  return useMutation({
    mutationFn: async (markdown: string) =>
      (await http.post<{ data: StudioTp }>('/me/tps/import', { markdown })).data.data,
    onSuccess: invalidate,
  })
}

export function useShareTp() {
  const invalidate = useInvalidateTps()
  return useMutation({
    mutationFn: async ({ id, isPublic }: { id: number; isPublic: boolean }) =>
      (await http.patch<{ data: StudioTp }>(`/me/tps/${id}`, { isPublic })).data.data,
    onSuccess: invalidate,
  })
}

export function useDeleteTp() {
  const invalidate = useInvalidateTps()
  return useMutation({
    mutationFn: async (id: number) => {
      await http.delete(`/me/tps/${id}`)
    },
    onSuccess: invalidate,
  })
}

type Resource = 'lessons' | 'quiz-questions' | 'qa-cards'
interface InputOf {
  lessons: LessonInput
  'quiz-questions': QuizQuestionInput
  'qa-cards': QaCardInput
}
interface OutputOf {
  lessons: StudioLesson
  'quiz-questions': StudioQuizQuestion
  'qa-cards': StudioQaCard
}

/** Création / modification / suppression d'un élément de contenu (leçon, question, carte). */
export function useContentItem<R extends Resource>(workshopId: number, resource: R) {
  const invalidate = useInvalidate(workshopId)
  const save = useMutation({
    mutationFn: async ({ id, input }: { id?: number; input: Partial<InputOf[R]> }) =>
      id
        ? (await http.patch<{ data: OutputOf[R] }>(`/me/${resource}/${id}`, input)).data.data
        : (await http.post<{ data: OutputOf[R] }>(`/me/workshops/${workshopId}/${resource}`, input))
            .data.data,
    onSuccess: invalidate,
  })
  const remove = useMutation({
    mutationFn: async (id: number) => {
      await http.delete(`/me/${resource}/${id}`)
    },
    onSuccess: invalidate,
  })
  return { save, remove }
}
