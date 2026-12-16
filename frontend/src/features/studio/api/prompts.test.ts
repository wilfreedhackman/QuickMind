import { describe, expect, it } from 'vitest'
import { buildPrompt, isTpMarkdown } from './prompts'

describe('buildPrompt', () => {
  it('décrit le format attendu par l’import, selon le type de workshop', () => {
    const complet = buildPrompt('complet', 'Docker', 'debutant', 'insiste sur les volumes')
    expect(complet).toContain('Sujet : Docker')
    expect(complet).toContain('Consignes : insiste sur les volumes')
    for (const marker of [
      'titre:',
      '# Leçon :',
      '# Quiz',
      '- [x]',
      'Explication :',
      '# Pas à pas',
      'Indice :',
    ]) {
      expect(complet).toContain(marker)
    }

    const quiz = buildPrompt('quiz', 'SQL', 'avance', '')
    expect(quiz).toContain('# Quiz')
    expect(quiz).not.toContain('# Leçon :')
    expect(quiz).not.toContain('Consignes :')
    expect(quiz).toContain('autorisés, et rien d’autre : « # Quiz »')

    const fiches = buildPrompt('fiches', '', 'intermediaire', '')
    expect(fiches).toContain('Sujet : <ton sujet>')
    expect(fiches).toContain('# Pas à pas')
    expect(fiches).not.toContain('- [x]')
  })
})

describe('TP SQL', () => {
  it('donne un prompt au format TP et reconnaît les fichiers de TP', () => {
    const tp = buildPrompt('tp', 'une bibliothèque', 'debutant', '')
    for (const marker of ['type: tp-sql', '# Schéma', '# Données', '# Exercice :', 'Solution :']) {
      expect(tp).toContain(marker)
    }
    expect(tp).toContain('Thème des données : une bibliothèque')

    expect(isTpMarkdown(tp.slice(tp.indexOf('---')))).toBe(true)
    expect(isTpMarkdown('```markdown\r\n---\r\ntitre: X\r\ntype: TP SQL\r\n---\r\n')).toBe(true)
    expect(isTpMarkdown('---\ntitre: Docker\ncategorie: reseaux\n---\n# Quiz\n')).toBe(false)
  })
})
