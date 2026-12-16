<?php

namespace App\Services\Sandbox;

use PDOException;
use RuntimeException;

/** Le SQL de l'auteur d'un TP a échoué dans le bac à sable (partie, message, ligne dans le script). */
final class SandboxLoadException extends RuntimeException
{
    /** @param  'schema'|'seed'  $part */
    public function __construct(public readonly string $part, string $message, public readonly ?int $scriptLine = null)
    {
        parent::__construct($message);
    }

    /** @param  'schema'|'seed'  $part */
    public static function fromPdo(string $part, PDOException $e): self
    {
        $state = (string) ($e->errorInfo[0] ?? $e->getCode());
        $raw = (string) ($e->errorInfo[2] ?? $e->getMessage());
        $lines = preg_split('/\R/', $raw) ?: [$raw];
        $message = trim((string) preg_replace('/^(SQLSTATE\[\w+\]: [^:]+: \d+ )?ERROR:\s*/', '', $lines[0]));
        $line = null;
        foreach ($lines as $l) {
            if (preg_match('/^LINE (\d+):/', $l, $m)) {
                $line = (int) $m[1];
            }
        }
        if ($state === '57014') {
            $message = 'le script dépasse 5 secondes : réduis les données.';
        } elseif ($state === '42501') {
            $message = 'action interdite dans un TP ('.$message.').';
        }

        return new self($part, $message, $line);
    }
}
