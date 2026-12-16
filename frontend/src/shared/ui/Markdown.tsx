import { Fragment, type ReactNode } from 'react'
import { parseMarkdown } from './markdownParser'

/**
 * Rendu Markdown minimal et sûr (aucun HTML injecté) pour les leçons et les cartes Q&R :
 * titres, paragraphes, listes, citations, tableaux, blocs de code,
 * et en ligne : `code`, **gras**, *italique*.
 */

/** `code`, **gras**, *italique* → éléments React. */
function renderInline(text: string): ReactNode[] {
  const out: ReactNode[] = []
  const re = /(`[^`]+`|\*\*[^*]+\*\*|\*[^*\s][^*]*\*)/g
  let last = 0
  let m: RegExpExecArray | null
  let k = 0
  while ((m = re.exec(text))) {
    if (m.index > last) out.push(text.slice(last, m.index))
    const token = m[0]
    if (token.startsWith('`'))
      out.push(
        <code key={k++} className="bg-surface-2 rounded-md px-1.5 py-0.5 font-mono text-[0.9em]">
          {token.slice(1, -1)}
        </code>,
      )
    else if (token.startsWith('**'))
      out.push(
        <strong key={k++} className="font-extrabold">
          {token.slice(2, -2)}
        </strong>,
      )
    else out.push(<em key={k++}>{token.slice(1, -1)}</em>)
    last = m.index + token.length
  }
  if (last < text.length) out.push(text.slice(last))
  return out
}

export function CodeBlock({ code, lang }: { code: string; lang?: string | null }) {
  return (
    <div className="bg-code-bg text-code-fg overflow-hidden rounded-2xl">
      {lang && (
        <div className="bg-code-bar text-code-muted px-4 py-2 font-mono text-xs font-semibold">
          {lang}
        </div>
      )}
      <pre className="overflow-x-auto px-4 py-3.5 font-mono text-[13px] leading-relaxed">
        <code>{code}</code>
      </pre>
    </div>
  )
}

export function Markdown({ source, className = '' }: { source: string; className?: string }) {
  return (
    <div className={`flex flex-col gap-4 text-[15.5px] leading-relaxed ${className}`}>
      {parseMarkdown(source).map((b, i) => {
        switch (b.type) {
          case 'heading': {
            const cls =
              b.level <= 2
                ? 'text-2xl font-extrabold tracking-tight mt-2'
                : 'text-lg font-extrabold mt-1'
            return b.level <= 2 ? (
              <h2 key={i} className={cls}>
                {renderInline(b.text)}
              </h2>
            ) : (
              <h3 key={i} className={cls}>
                {renderInline(b.text)}
              </h3>
            )
          }
          case 'paragraph':
            return <p key={i}>{renderInline(b.text)}</p>
          case 'quote':
            return (
              <blockquote key={i} className="bg-surface rounded-2xl px-4 py-3 font-semibold">
                {renderInline(b.text)}
              </blockquote>
            )
          case 'list': {
            const items = b.items.map((it, j) => <li key={j}>{renderInline(it)}</li>)
            return b.ordered ? (
              <ol key={i} className="list-decimal space-y-1 pl-6">
                {items}
              </ol>
            ) : (
              <ul key={i} className="list-disc space-y-1 pl-6">
                {items}
              </ul>
            )
          }
          case 'code':
            return <CodeBlock key={i} code={b.code} lang={b.lang || null} />
          case 'table':
            return (
              <div key={i} className="bg-surface overflow-x-auto rounded-2xl">
                <table className="w-full text-left text-sm">
                  <thead>
                    <tr>
                      {b.header.map((h, j) => (
                        <th
                          key={j}
                          scope="col"
                          className="text-muted border-line border-b px-4 py-3 font-bold"
                        >
                          {renderInline(h)}
                        </th>
                      ))}
                    </tr>
                  </thead>
                  <tbody>
                    {b.rows.map((r, j) => (
                      <tr key={j}>
                        {r.map((c, k) => (
                          <td key={k} className="border-line border-b px-4 py-3 last:border-b-0">
                            {renderInline(c)}
                          </td>
                        ))}
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )
          default:
            return <Fragment key={i} />
        }
      })}
    </div>
  )
}
