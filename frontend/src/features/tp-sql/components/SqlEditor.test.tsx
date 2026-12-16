import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { describe, expect, it, vi } from 'vitest'
import { sqlErrorMessage } from '../sql/runQuery'
import { SqlEditor } from './SqlEditor'

function Harness({ onRun }: { onRun: () => void }) {
  const [value, setValue] = useState('')
  return <SqlEditor value={value} onChange={setValue} onRun={onRun} label="Requête" />
}

describe('SqlEditor', () => {
  it('exécute avec Ctrl + Entrée et insère deux espaces sur Tab', async () => {
    const onRun = vi.fn()
    render(<Harness onRun={onRun} />)
    const editor = screen.getByRole('textbox', { name: 'Requête' })

    await userEvent.type(editor, 'SELECT{Tab}1')
    expect(editor).toHaveValue('SELECT  1')

    await userEvent.keyboard('{Control>}{Enter}{/Control}')
    expect(onRun).toHaveBeenCalledTimes(1)
    expect(editor).toHaveValue('SELECT  1')
  })

  it('nettoie les messages d’erreur PostgreSQL', () => {
    expect(sqlErrorMessage(new Error('error: syntax error at or near "FORM"'))).toBe(
      'syntax error at or near "FORM"',
    )
  })
})
