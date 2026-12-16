import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { Markdown } from './Markdown'
import { parseMarkdown } from './markdownParser'

describe('Markdown', () => {
  it('découpe titres, listes, code et tableaux', () => {
    const blocks = parseMarkdown(
      '## Titre\n\n- a\n- b\n\n```sql\nSELECT 1\n```\n\n| A | B |\n|---|---|\n| 1 | 2 |',
    )
    expect(blocks.map((b) => b.type)).toEqual(['heading', 'list', 'code', 'table'])
  })

  it('rend le gras et le code en ligne sans injecter de HTML', () => {
    render(<Markdown source={'Un **index** sur `promo` <script>alert(1)</script>'} />)
    expect(screen.getByText('index').tagName).toBe('STRONG')
    expect(screen.getByText('promo').tagName).toBe('CODE')
    expect(document.querySelector('script')).toBeNull()
  })
})
