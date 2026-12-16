<?php

namespace App\Services\Sandbox;

/** Erreur SQL présentée à l'étudiant (message nettoyé, sans détail d'infrastructure). */
final class SqlError
{
    public const SYNTAX = 'syntax';

    public const TIMEOUT = 'timeout';

    public const READ_ONLY = 'read_only';

    public const TOO_MANY_ROWS = 'too_many_rows';

    public function __construct(
        public readonly string $code,
        public readonly string $message,
    ) {}

    /** @return array{code: string, message: string} */
    public function toArray(): array
    {
        return ['code' => $this->code, 'message' => $this->message];
    }
}
