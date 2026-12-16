<?php

namespace App\Services\WorkshopMarkdown;

/**
 * Lecture commune des fichiers Markdown importés (workshops et TP SQL, docs/12) :
 * nettoyage (BOM, CRLF, bloc ```markdown englobant), en-tête « --- », valeurs au choix,
 * durées, limites. Les erreurs s'accumulent dans $errors, en français, avec la ligne.
 */
trait ReadsMarkdown
{
    /** @var list<string> */
    private array $errors = [];

    /** @return list<string> */
    private function lines(string $markdown): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", preg_replace('/^\xEF\xBB\xBF/', '', $markdown) ?? $markdown);
        $text = trim($text, "\n");
        // Réponse d'IA collée telle quelle : tout le fichier dans un bloc ```markdown … ```.
        if (preg_match('/^```(?:markdown|md)?\n(.*)\n```$/su', $text, $m)) {
            $text = $m[1];
        }

        return explode("\n", $text);
    }

    /**
     * @param  list<string>  $lines
     * @return array{0: array<string, array{value: string, line: int}>, 1: int}
     */
    private function frontMatter(array $lines): array
    {
        if (trim($lines[0] ?? '') !== '---') {
            $this->errors[] = 'Ligne 1 : le fichier doit commencer par l’en-tête « --- » (titre, description…).';

            return [[], 0];
        }
        $meta = [];
        for ($i = 1; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '---') {
                return [$meta, $i + 1];
            }
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (! preg_match('/^([^:]+):\s*(.*)$/u', $line, $m)) {
                $this->errors[] = 'Ligne '.($i + 1).' : en-tête attendu sous la forme « clé: valeur ».';

                continue;
            }
            $meta[$this->key($m[1])] = ['value' => $this->unquote(trim(preg_replace('/\s+#.*$/u', '', $m[2]) ?? $m[2])), 'line' => $i + 1];
        }
        $this->errors[] = 'L’en-tête n’est pas refermé par une ligne « --- ».';

        return [$meta, count($lines)];
    }

    /**
     * @param  array{value: string, line: int}|null  $entry
     * @param  array<array-key, string>  $allowed  clés numériques possibles (« 1 », « 2 »…), que PHP convertit en entiers
     */
    private function choice(?array $entry, array $allowed, string $default, string $label, string $list): string
    {
        if ($entry === null || $entry['value'] === '') {
            return $default;
        }
        $value = $allowed[$this->key($entry['value'])] ?? null;
        if ($value === null) {
            $this->errors[] = "Ligne {$entry['line']} : {$label} « {$entry['value']} » inconnue (choix : {$list}).";

            return $default;
        }

        return $value;
    }

    private function minutes(string $value, int $line): int
    {
        if (! preg_match('/(\d+)\s*(h|heures?)?\s*(\d+)?/iu', $value, $m)) {
            $this->errors[] = "Ligne {$line} : durée « {$value} » illisible (ex. « 15 min »).";

            return 5;
        }
        $minutes = isset($m[2]) && $m[2] !== '' ? (int) $m[1] * 60 + (int) ($m[3] ?? 0) : (int) $m[1];
        if ($minutes < 1 || $minutes > 6000) {
            $this->errors[] = "Ligne {$line} : durée hors limites ({$minutes} min).";

            return 5;
        }

        return $minutes;
    }

    /** @param  list<mixed>  $items */
    private function limit(array $items, int $max, string $label): void
    {
        if (count($items) > $max) {
            $this->errors[] = "Trop de {$label} : {$max} au plus (".count($items).' trouvées).';
        }
    }

    private function maxLength(string $value, int $max, string $label): void
    {
        if (mb_strlen($value) > $max) {
            $this->errors[] = "{$label} trop long (".mb_strlen($value)." caractères, {$max} au plus).";
        }
    }

    /** « Durée », « durée », « DUREE » → « duree » ; « Base de données » → « base-de-donnees ». */
    private function key(string $value): string
    {
        $ascii = strtr(mb_strtolower(trim($value, " \t*_`\"'")), [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', '’' => "'",
        ]);

        return trim((string) preg_replace('/[^a-z0-9]+/', '-', $ascii), '-');
    }

    private function unquote(string $value): string
    {
        return (string) preg_replace('/^(["\'])(.*)\1$/u', '$2', $value);
    }
}
