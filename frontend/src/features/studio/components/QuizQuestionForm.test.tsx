import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import type { StudioQuizQuestion } from '../api/types'
import { QuizQuestionForm } from './QuizQuestionForm'

const question: StudioQuizQuestion = {
  id: 9,
  position: 1,
  prompt: 'Que fait docker ps ?',
  explanation: 'Liste les conteneurs actifs.',
  isDailyPool: false,
  options: [
    { id: 1, label: 'Supprime tout', isCorrect: false },
    { id: 2, label: 'Liste les conteneurs', isCorrect: true },
    { id: 3, label: 'Construit une image', isCorrect: false },
  ],
}

describe('QuizQuestionForm', () => {
  it('pré-coche la bonne réponse et envoie une seule proposition juste', async () => {
    const onSubmit = vi.fn().mockResolvedValue(undefined)
    const onCancel = vi.fn()
    render(<QuizQuestionForm question={question} onSubmit={onSubmit} onCancel={onCancel} />)

    expect(screen.getByLabelText('Proposition 2 : bonne réponse')).toBeChecked()

    await userEvent.click(screen.getByLabelText('Proposition 3 : bonne réponse'))
    await userEvent.click(screen.getByLabelText('Retirer la proposition 1'))
    await userEvent.click(screen.getByRole('button', { name: 'Enregistrer la question' }))

    await waitFor(() => expect(onSubmit).toHaveBeenCalledTimes(1))
    expect(onSubmit.mock.calls[0]?.[0]).toMatchObject({
      options: [
        { id: 2, label: 'Liste les conteneurs', isCorrect: false },
        { id: 3, label: 'Construit une image', isCorrect: true },
      ],
    })
    expect(onCancel).toHaveBeenCalled()
  })

  it('refuse une question vide', async () => {
    const onSubmit = vi.fn()
    render(<QuizQuestionForm question={null} onSubmit={onSubmit} onCancel={() => {}} />)
    await userEvent.click(screen.getByRole('button', { name: 'Enregistrer la question' }))
    expect(await screen.findByText('Au moins 5 caractères.')).toBeInTheDocument()
    expect(onSubmit).not.toHaveBeenCalled()
  })
})
