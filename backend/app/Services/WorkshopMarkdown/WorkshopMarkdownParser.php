<?php

namespace App\Services\WorkshopMarkdown;

/**
 * Lit un workshop écrit en Markdown (format décrit dans docs/12-format-workshop-markdown.md,
 * généré par une IA à partir des prompts de la page « Créer »).
 *
 *   ---                         en-tête : titre, description, catégorie, couleur, illustration
 *   # Leçon : <titre>           une section par leçon (Type :, Durée : facultatifs)
 *   # Quiz                      ## <question>, - [x] / - [ ] propositions, Explication :
 *   # Pas à pas                 ## <titre court>, Question :, Indice :, Réponse :
 *
 * Les titres situés dans des blocs de code (```) sont ignorés. Le parseur est tolérant
 * (accents, majuscules, fichier entouré d'un bloc ```markdown) mais refuse ce qu'il ne
 * comprend pas, avec le numéro de ligne, plutôt que d'importer un cours bancal.
 *
 * @phpstan-type ParsedLesson array{title: string, kind: string, duration_minutes: int, content_md: string}
 * @phpstan-type ParsedQuestion array{prompt: string, explanation: string, options: list<array{label: string, is_correct: bool}>}
 * @phpstan-type ParsedCard array{short_title: string, question: string, hint: string, answer_md: string, code_example: string|null, code_language: string|null}
 * @phpstan-type ParsedWorkshop array{workshop: array{title: string, description: string, category: string, gradient: string, illustration: string, duration_minutes: int}, lessons: list<ParsedLesson>, quiz: list<ParsedQuestion>, qa: list<ParsedCard>}
 */
class WorkshopMarkdownParser
{
    use ReadsMarkdown;

    public const MAX_LENGTH = 500_000;

    private const CATEGORIES = [
        'donnees' => 'donnees', 'data' => 'donnees', 'base-de-donnees' => 'donnees', 'bases-de-donnees' => 'donnees',
        'algo' => 'algo', 'algorithmique' => 'algo', 'programmation' => 'algo', 'dev' => 'algo', 'developpement' => 'algo',
        'reseaux' => 'reseaux', 'reseau' => 'reseaux', 'cloud' => 'reseaux', 'systemes' => 'reseaux', 'devops' => 'reseaux',
        'ia' => 'ia', 'intelligence-artificielle' => 'ia', 'machine-learning' => 'ia', 'ml' => 'ia',
        'securite' => 'securite', 'cybersecurite' => 'securite', 'cyber' => 'securite',
    ];

    private const GRADIENTS = [
        'bleu' => 'blue', 'blue' => 'blue', 'rose' => 'pink', 'pink' => 'pink', 'vert' => 'green', 'green' => 'green',
        'orange' => 'orange', 'violet' => 'violet', 'purple' => 'violet',
    ];

    private const ILLUSTRATIONS = [
        'base-de-donnees' => 'db', 'db' => 'db', 'database' => 'db', 'cube' => 'cube', 'planete' => 'planet', 'planet' => 'planet',
        'ampoule' => 'bulb', 'bulb' => 'bulb', 'bouclier' => 'shield', 'shield' => 'shield',
    ];

    /** Illustration et couleur par défaut, selon la catégorie. */
    private const DEFAULTS = [
        'donnees' => ['blue', 'db'], 'algo' => ['pink', 'cube'], 'reseaux' => ['green', 'planet'],
        'ia' => ['orange', 'bulb'], 'securite' => ['violet', 'shield'],
    ];

    private const KINDS = ['cours' => 'cours', 'theorie' => 'cours', 'exercice' => 'exercice', 'exercices' => 'exercice',
        'pratique' => 'exercice', 'atelier' => 'atelier', 'tp' => 'atelier', 'cas' => 'cas', 'etude-de-cas' => 'cas'];

    /**
     * @return ParsedWorkshop
     *
     * @throws WorkshopMarkdownException
     */
    public function parse(string $markdown): array
    {
        $this->errors = [];
        if (mb_strlen($markdown) > self::MAX_LENGTH) {
            throw new WorkshopMarkdownException(['Le fichier est trop long (500 000 caractères au plus).']);
        }

        $lines = $this->lines($markdown);
        [$meta, $start] = $this->frontMatter($lines);

        $lessons = $quiz = $qa = [];
        foreach ($this->sections($lines, $start) as $section) {
            match ($section['type']) {
                'lesson' => $lessons[] = $this->lesson($section),
                'quiz' => array_push($quiz, ...$this->quiz($section)),
                'qa' => array_push($qa, ...$this->qa($section)),
            };
        }

        if ($lessons === [] && $quiz === [] && $qa === []) {
            $this->errors[] = 'Aucun contenu trouvé : ajoute au moins une section « # Leçon : … », « # Quiz » ou « # Pas à pas ».';
        }
        $this->limit($lessons, 50, 'leçons');
        $this->limit($quiz, 100, 'questions de quiz');
        $this->limit($qa, 100, 'cartes pas à pas');

        $workshop = $this->workshop($meta, $lessons, $quiz, $qa);

        if ($this->errors !== []) {
            throw new WorkshopMarkdownException(array_slice($this->errors, 0, 20));
        }

        return ['workshop' => $workshop, 'lessons' => $lessons, 'quiz' => $quiz, 'qa' => $qa];
    }

    /**
     * Découpe le corps en sections de niveau 1, hors blocs de code.
     *
     * @param  list<string>  $lines
     * @return list<array{type: 'lesson'|'quiz'|'qa', title: string, line: int, body: list<array{text: string, line: int}>}>
     */
    private function sections(array $lines, int $start): array
    {
        $sections = [];
        $current = null;
        $inFence = false;
        for ($i = $start; $i < count($lines); $i++) {
            $line = $lines[$i];
            if (preg_match('/^\s*(```|~~~)/', $line)) {
                $inFence = ! $inFence;
            }
            if (! $inFence && preg_match('/^#\s+(.+?)\s*#*\s*$/u', $line, $m)) {
                $heading = $m[1];
                $type = $this->sectionType($heading);
                if ($type === null) {
                    $this->errors[] = 'Ligne '.($i + 1).' : section inconnue « # '.$heading.' » (attendu : « # Leçon : titre », « # Quiz » ou « # Pas à pas »).';
                    $current = null;

                    continue;
                }
                $title = trim((string) preg_replace('/^le[cç]on\s*(\d+)?\s*[:.\-–—]?\s*/iu', '', $heading));
                $sections[] = ['type' => $type, 'title' => $title, 'line' => $i + 1, 'body' => []];
                $current = count($sections) - 1;

                continue;
            }
            if ($current === null) {
                if (trim($line) !== '') {
                    $this->errors[] = 'Ligne '.($i + 1).' : texte hors section. Commence par « # Leçon : titre », « # Quiz » ou « # Pas à pas ».';
                    $current = -1; // une seule erreur pour ce bloc
                }

                continue;
            }
            if ($current >= 0) {
                $sections[$current]['body'][] = ['text' => $line, 'line' => $i + 1];
            }
        }

        return $sections;
    }

    /** @return 'lesson'|'quiz'|'qa'|null */
    private function sectionType(string $heading): ?string
    {
        $h = $this->key($heading);

        return match (true) {
            (bool) preg_match('/^lecon\b/', $h) => 'lesson',
            (bool) preg_match('/^(quiz|qcm)$/', $h) => 'quiz',
            (bool) preg_match('/^(pas-a-pas|questions-reponses|q-r|fiches?|flashcards?)$/', $h) => 'qa',
            default => null,
        };
    }

    /**
     * @param  array{title: string, line: int, body: list<array{text: string, line: int}>}  $section
     * @return ParsedLesson
     */
    private function lesson(array $section): array
    {
        $kind = 'cours';
        $duration = null;
        $body = $section['body'];
        // Lignes « Type : … » et « Durée : … » en tête de leçon.
        while ($body !== []) {
            $row = $body[0];
            if (trim($row['text']) === '') {
                array_shift($body);

                continue;
            }
            if (! preg_match('/^\s*\**\s*(type|dur[ée]e)\s*\**\s*:\s*\**\s*(.+?)\**\s*$/iu', $row['text'], $m)) {
                break;
            }
            array_shift($body);
            if ($this->key($m[1]) === 'type') {
                $kind = self::KINDS[$this->key($m[2])] ?? null;
                if ($kind === null) {
                    $this->errors[] = "Ligne {$row['line']} : type de leçon inconnu « {$m[2]} » (cours, exercice, atelier ou cas).";
                    $kind = 'cours';
                }
            } else {
                $duration = $this->minutes($m[2], $row['line']);
            }
        }
        $content = trim(implode("\n", array_column($body, 'text')));

        $where = "Ligne {$section['line']}";
        if ($section['title'] === '') {
            $this->errors[] = "{$where} : la leçon n’a pas de titre (« # Leçon : titre »).";
        }
        $this->maxLength($section['title'], 160, "{$where} : titre de leçon");
        if ($content === '') {
            $this->errors[] = "{$where} : la leçon « {$section['title']} » est vide.";
        }
        $this->maxLength($content, 50_000, "{$where} : contenu de la leçon");

        $duration ??= max(5, (int) (ceil(str_word_count($content) / 180 / 5) * 5));

        return ['title' => $section['title'], 'kind' => $kind, 'duration_minutes' => $duration, 'content_md' => $content];
    }

    /**
     * @param  array{line: int, body: list<array{text: string, line: int}>}  $section
     * @return list<ParsedQuestion>
     */
    private function quiz(array $section): array
    {
        $out = [];
        foreach ($this->items($section) as $item) {
            $where = "Ligne {$item['line']}";
            $options = [];
            $explanation = [];
            $promptExtra = [];
            $inExplanation = false;
            foreach ($item['body'] as $row) {
                $text = $row['text'];
                if (preg_match('/^\s*[-*+]\s*\[([ xX✓✔])\]\s*(.+)$/u', $text, $m)) {
                    $options[] = ['label' => trim($m[2]), 'is_correct' => trim($m[1]) !== '', 'line' => $row['line']];
                    $inExplanation = false;
                } elseif (preg_match('/^\s*>?\s*\**\s*explication\s*\**\s*:\s*\**\s*(.*)$/iu', $text, $m)) {
                    $explanation[] = $m[1];
                    $inExplanation = true;
                } elseif ($inExplanation) {
                    $explanation[] = preg_replace('/^\s*>\s?/', '', $text) ?? $text;
                } elseif ($options === []) {
                    $promptExtra[] = $text; // suite de l'énoncé (ex. bloc de code)
                } elseif (trim($text) !== '') {
                    $this->errors[] = "Ligne {$row['line']} : ligne inattendue dans la question (attendu « - [x] », « - [ ] » ou « Explication : »).";
                }
            }

            $prompt = trim($item['title']."\n\n".trim(implode("\n", $promptExtra)));
            $explanationText = trim(implode("\n", $explanation));
            $correct = count(array_filter($options, fn ($o) => $o['is_correct']));

            $this->maxLength($prompt, 300, "{$where} : question");
            if (count($options) < 2 || count($options) > 6) {
                $this->errors[] = "{$where} : « {$item['title']} » doit avoir de 2 à 6 propositions (« - [ ] … »), elle en a ".count($options).'.';
            } elseif ($correct !== 1) {
                $this->errors[] = "{$where} : « {$item['title']} » doit avoir exactement une bonne réponse « - [x] », elle en a {$correct}.";
            }
            foreach ($options as $o) {
                $this->maxLength($o['label'], 200, "Ligne {$o['line']} : proposition");
            }
            if ($explanationText === '') {
                $this->errors[] = "{$where} : ajoute « Explication : … » sous les propositions de « {$item['title']} ».";
            }
            $this->maxLength($explanationText, 1000, "{$where} : explication");

            $out[] = [
                'prompt' => $prompt,
                'explanation' => $explanationText,
                'options' => array_map(fn ($o) => ['label' => $o['label'], 'is_correct' => $o['is_correct']], $options),
            ];
        }
        if ($out === []) {
            $this->errors[] = "Ligne {$section['line']} : la section Quiz ne contient aucune question « ## … ».";
        }

        return $out;
    }

    /**
     * @param  array{line: int, body: list<array{text: string, line: int}>}  $section
     * @return list<ParsedCard>
     */
    private function qa(array $section): array
    {
        $out = [];
        foreach ($this->items($section) as $item) {
            $where = "Ligne {$item['line']}";
            $fields = ['question' => [], 'indice' => [], 'reponse' => []];
            $field = null;
            foreach ($item['body'] as $row) {
                if (preg_match('/^\s*\**\s*(question|indice|r[ée]ponse)\s*\**\s*:\s*\**\s*(.*)$/iu', $row['text'], $m)) {
                    $field = $this->key($m[1]);
                    $fields[$field][] = $m[2];
                } elseif ($field !== null) {
                    $fields[$field][] = $row['text'];
                } elseif (trim($row['text']) !== '') {
                    $this->errors[] = "Ligne {$row['line']} : attendu « Question : », « Indice : » ou « Réponse : ».";
                }
            }
            $question = trim(implode("\n", $fields['question']));
            $hint = trim(implode("\n", $fields['indice']));
            [$answer, $code, $language] = $this->splitTrailingCode(trim(implode("\n", $fields['reponse'])));

            foreach (['question' => $question, 'indice' => $hint, 'réponse' => $answer] as $label => $value) {
                if ($value === '') {
                    $this->errors[] = "{$where} : la carte « {$item['title']} » n’a pas de ligne « ".ucfirst($label).' : ».';
                }
            }
            $this->maxLength($item['title'], 60, "{$where} : titre court de carte");
            $this->maxLength($question, 300, "{$where} : question de la carte");
            $this->maxLength($hint, 300, "{$where} : indice");
            $this->maxLength($answer, 10_000, "{$where} : réponse");
            $this->maxLength($code ?? '', 5000, "{$where} : exemple de code");

            $out[] = ['short_title' => $item['title'], 'question' => $question, 'hint' => $hint, 'answer_md' => $answer, 'code_example' => $code, 'code_language' => $language];
        }
        if ($out === []) {
            $this->errors[] = "Ligne {$section['line']} : la section Pas à pas ne contient aucune carte « ## … ».";
        }

        return $out;
    }

    /**
     * Découpe une section en éléments « ## titre » (hors blocs de code).
     *
     * @param  array{line: int, body: list<array{text: string, line: int}>}  $section
     * @return list<array{title: string, line: int, body: list<array{text: string, line: int}>}>
     */
    private function items(array $section): array
    {
        $items = [];
        $inFence = false;
        foreach ($section['body'] as $row) {
            if (preg_match('/^\s*(```|~~~)/', $row['text'])) {
                $inFence = ! $inFence;
            }
            if (! $inFence && preg_match('/^##\s+(.+?)\s*#*\s*$/u', $row['text'], $m)) {
                $title = trim((string) preg_replace('/^(question|carte|q)\s*\d*\s*[:.\-–—]\s*/iu', '', $m[1]));
                $items[] = ['title' => $title, 'line' => $row['line'], 'body' => []];

                continue;
            }
            if ($items === []) {
                if (trim($row['text']) !== '') {
                    $this->errors[] = "Ligne {$row['line']} : commence chaque élément par un titre « ## … ».";
                }

                continue;
            }
            $items[count($items) - 1]['body'][] = $row;
        }

        return $items;
    }

    /** @return array{0: string, 1: string|null, 2: string|null} réponse, code, langage */
    private function splitTrailingCode(string $answer): array
    {
        if (preg_match('/^(.*?)\n*```([a-z0-9+#-]*)\n(.*?)\n```$/su', $answer, $m) && ! str_contains($m[3], '```')) {
            return [trim($m[1]), $m[3], $m[2] !== '' ? $m[2] : null];
        }

        return [$answer, null, null];
    }

    /**
     * @param  array<string, array{value: string, line: int}>  $meta
     * @param  list<ParsedLesson>  $lessons
     * @param  list<ParsedQuestion>  $quiz
     * @param  list<ParsedCard>  $qa
     * @return array{title: string, description: string, category: string, gradient: string, illustration: string, duration_minutes: int}
     */
    private function workshop(array $meta, array $lessons, array $quiz, array $qa): array
    {
        $get = fn (string ...$keys) => array_values(array_filter(array_map(fn ($k) => $meta[$k] ?? null, $keys)))[0] ?? null;

        $title = $get('titre', 'title')['value'] ?? '';
        $description = $get('description', 'resume')['value'] ?? '';
        if ($title === '') {
            $this->errors[] = 'En-tête : « titre: … » est obligatoire.';
        }
        if ($description === '') {
            $this->errors[] = 'En-tête : « description: … » est obligatoire (une ou deux phrases).';
        }
        $this->maxLength($title, 120, 'En-tête : titre');
        $this->maxLength($description, 500, 'En-tête : description');

        $category = $this->choice($get('categorie', 'category', 'matiere'), self::CATEGORIES, 'donnees', 'catégorie', 'donnees, algo, reseaux, ia, securite');
        [$defaultGradient, $defaultIllustration] = self::DEFAULTS[$category];
        $gradient = $this->choice($get('couleur', 'degrade', 'gradient'), self::GRADIENTS, $defaultGradient, 'couleur', 'bleu, rose, vert, orange, violet');
        $illustration = $this->choice($get('illustration', 'icone'), self::ILLUSTRATIONS, $defaultIllustration, 'illustration', 'base-de-donnees, cube, planete, ampoule, bouclier');

        $durationMeta = $get('duree', 'duration');
        $duration = $durationMeta !== null
            ? $this->minutes($durationMeta['value'], $durationMeta['line'])
            : max(5, (int) (ceil((array_sum(array_column($lessons, 'duration_minutes')) + count($quiz) + 2 * count($qa)) / 5) * 5));

        return ['title' => $title, 'description' => $description, 'category' => $category, 'gradient' => $gradient, 'illustration' => $illustration, 'duration_minutes' => $duration];
    }
}
