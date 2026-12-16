/**
 * Prompts à copier dans une IA (ChatGPT, Claude, Mistral…) pour générer un workshop
 * au format attendu par l'import (docs/12-format-workshop-markdown.md).
 * Le format décrit ici doit rester aligné avec WorkshopMarkdownParser et TpMarkdownParser (backend).
 */
export type WorkshopFormat = 'complet' | 'quiz' | 'fiches' | 'tp'
export type Level = 'debutant' | 'intermediaire' | 'avance'

export const FORMATS: { id: WorkshopFormat; title: string; text: string }[] = [
  {
    id: 'complet',
    title: 'Cours complet',
    text: 'Leçons, quiz et fiches pas à pas : pour apprendre puis réviser.',
  },
  { id: 'quiz', title: 'Quiz seul', text: 'Des QCM corrigés et expliqués, pour te tester vite.' },
  {
    id: 'fiches',
    title: 'Fiches pas à pas',
    text: 'Question, indice puis réponse : pour mémoriser à ton rythme.',
  },
  {
    id: 'tp',
    title: 'TP SQL',
    text: 'Une base de données et des exercices SQL corrigés automatiquement.',
  },
]

/** Un fichier est un TP SQL quand son en-tête contient « type: tp-sql » (comme côté serveur). */
export function isTpMarkdown(markdown: string): boolean {
  return /^\s*(?:```(?:markdown|md)?\s*)?---\s*\n(?:(?!---).*\n)*?\s*type\s*:\s*["']?tp[\s_-]?sql/i.test(
    markdown.replace(/^\uFEFF/, '').replace(/\r\n?/g, '\n'),
  )
}

export const LEVELS: { id: Level; label: string }[] = [
  { id: 'debutant', label: 'Débutant' },
  { id: 'intermediaire', label: 'Intermédiaire' },
  { id: 'avance', label: 'Avancé' },
]

const LEVEL_TEXT: Record<Level, string> = {
  debutant: 'débutant (aucun prérequis, vocabulaire expliqué)',
  intermediaire: 'intermédiaire (les bases sont connues)',
  avance: 'avancé (cas limites, bonnes pratiques, pièges)',
}

const HEADER = `---
titre: <titre court, 60 caractères max>
description: <une ou deux phrases qui donnent envie de commencer>
categorie: <une valeur parmi : donnees, algo, reseaux, ia, securite>
couleur: <une valeur parmi : bleu, rose, vert, orange, violet>
illustration: <une valeur parmi : base-de-donnees, cube, planete, ampoule, bouclier>
---`

const LESSON = `# Leçon : <titre de la leçon>
Type : <cours, exercice, atelier ou cas>
Durée : <minutes> min

<contenu en Markdown : sous-titres ## et ###, listes, **gras**, \`code\`, tableaux,
blocs de code \`\`\`langage. Jamais de titre de niveau 1 (#) dans le contenu.>`

const QUIZ = `# Quiz

## <énoncé de la question>
- [ ] <proposition fausse>
- [x] <la seule bonne proposition>
- [ ] <proposition fausse>
- [ ] <proposition fausse>
Explication : <pourquoi c'est la bonne réponse, en une ou deux phrases>`

const CARDS = `# Pas à pas

## <titre court de la carte, 60 caractères max>
Question : <la question>
Indice : <un indice qui aide sans donner la réponse>
Réponse : <la réponse en Markdown, quelques phrases>

\`\`\`<langage>
<exemple de code facultatif, à la toute fin de la carte>
\`\`\``

const TP = `---
type: tp-sql
titre: <titre court, 60 caractères max>
description: <une phrase : ce que l'on pratique>
difficulte: <1 (facile), 2 (moyen) ou 3 (difficile)>
duree: <minutes>
---

# Schéma

\`\`\`sql
CREATE TABLE <table> (
  id INTEGER PRIMARY KEY,
  <colonne> <type> NOT NULL,
  <autre_id> INTEGER REFERENCES <autre_table>(id)
);
\`\`\`

# Données

\`\`\`sql
INSERT INTO <table> (id, <colonnes>) VALUES
  (1, <valeurs>),
  (2, <valeurs>);
\`\`\`

# Exercice : <titre court>
Points : <de 5 à 20>
Ordre : <libre, ou imposé si la question demande un tri>
<énoncé : ce qu'il faut afficher et les colonnes attendues, ex. (colonnes nom, total)>
Indice : <un indice qui aide sans donner la réponse>
Indice : <un second indice, plus précis>
Solution :
\`\`\`sql
SELECT …
\`\`\``

function buildTpPrompt(subject: string, level: Level, details: string): string {
  const topic = subject.trim() || '<ton sujet>'
  return `Tu es un professeur de bases de données qui prépare un TP SQL en français (PostgreSQL).

Thème des données : ${topic}
Niveau : ${LEVEL_TEXT[level]}${details.trim() ? `\nConsignes : ${details.trim()}` : ''}

Crée un petit jeu de données réaliste (3 à 5 tables, 5 à 30 lignes par table, des données
fictives) et 6 à 10 exercices progressifs : sélections, filtres, jointures, agrégats, tris.

Réponds UNIQUEMENT avec un fichier Markdown qui respecte EXACTEMENT ce format (les textes entre < > sont à remplacer) :

${TP}

Règles impératives :
- Le fichier commence par l'en-tête entre deux lignes « --- », avec « type: tp-sql ».
- Titres de niveau 1 (#) autorisés, et rien d’autre : « # Schéma », « # Données », « # Exercice : … ».
- Schéma : uniquement CREATE TABLE (et CREATE INDEX si utile). Données : uniquement INSERT INTO.
  Jamais de nom de schéma (pas de « public.table »), ni DROP, ni fonction, ni trigger.
- Chaque solution est UNE requête SELECT, exacte, qui renvoie au moins une ligne avec ces données.
- « Ordre : imposé » seulement quand l'énoncé demande un tri ; sinon « Ordre : libre ».
- L'énoncé nomme les colonnes attendues ; jamais la solution dans l'énoncé ou les indices.
- Pas d'introduction ni de conclusion hors du fichier.`
}

const CONTENT: Record<
  Exclude<WorkshopFormat, 'tp'>,
  { ask: string; blocks: string[]; titles: string }
> = {
  complet: {
    ask: 'de 3 à 6 leçons progressives (de 10 à 20 minutes chacune), puis un quiz de 8 à 12 questions, puis de 5 à 8 cartes pas à pas',
    blocks: [LESSON, QUIZ, CARDS],
    titles: '« # Leçon : … », « # Quiz » et « # Pas à pas »',
  },
  quiz: {
    ask: 'un quiz de 15 à 20 questions, de la plus simple à la plus difficile',
    blocks: [QUIZ],
    titles: '« # Quiz »',
  },
  fiches: {
    ask: 'de 10 à 15 cartes pas à pas qui couvrent les notions essentielles',
    blocks: [CARDS],
    titles: '« # Pas à pas »',
  },
}

export function buildPrompt(
  format: WorkshopFormat,
  subject: string,
  level: Level,
  details: string,
): string {
  if (format === 'tp') return buildTpPrompt(subject, level, details)
  const { ask, blocks, titles } = CONTENT[format]
  const topic = subject.trim() || '<ton sujet>'
  return `Tu es un professeur qui prépare un support de révision en français.

Sujet : ${topic}
Niveau : ${LEVEL_TEXT[level]}${details.trim() ? `\nConsignes : ${details.trim()}` : ''}

Rédige ${ask}.

Réponds UNIQUEMENT avec un fichier Markdown qui respecte EXACTEMENT ce format (les textes entre < > sont à remplacer) :

${HEADER}

${blocks.join('\n\n')}

Règles impératives :
- Le fichier commence par l'en-tête entre deux lignes « --- ».
- Titres de niveau 1 (#) autorisés, et rien d’autre : ${titles}.
${format !== 'fiches' ? '- Chaque question de quiz commence par « ## », a de 2 à 6 propositions, exactement UNE « - [x] », et une ligne « Explication : ».\n' : ''}${format !== 'quiz' ? '- Chaque carte commence par « ## » et contient « Question : », « Indice : » et « Réponse : ».\n' : ''}- Contenu exact et vérifié, exemples concrets, pas d'introduction ni de conclusion hors du fichier.`
}
