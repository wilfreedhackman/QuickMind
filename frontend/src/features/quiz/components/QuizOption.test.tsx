import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { QuizOption } from './QuizOption'

describe('QuizOption', () => {
  it('signale juste / faux autrement que par la couleur', () => {
    const { rerender } = render(
      <QuizOption letter="A" label="Index" state="correct" disabled onPick={() => {}} />,
    )
    expect(screen.getByText('Bonne réponse')).toBeInTheDocument()
    rerender(<QuizOption letter="A" label="Index" state="wrong" disabled onPick={() => {}} />)
    expect(screen.getByText('Ta réponse, fausse')).toBeInTheDocument()
  })

  it('appelle onPick au clic tant que la question est ouverte', async () => {
    const onPick = vi.fn()
    render(
      <QuizOption letter="B" label="Collection" state="idle" disabled={false} onPick={onPick} />,
    )
    await userEvent.click(screen.getByRole('button', { name: /Collection/ }))
    expect(onPick).toHaveBeenCalledOnce()
  })
})
