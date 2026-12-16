import type { ThemeId } from '@/shared/theme/themes'

/** Miroir de #/components/schemas/User. */
export interface User {
  id: number
  name: string
  email: string
  initials: string
  role: 'student' | 'teacher' | 'admin'
  cohort: string | null
  theme: ThemeId
  dailyGoalMinutes: number
  reminderTime: string | null
}
