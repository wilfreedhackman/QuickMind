<?php

namespace App\Services\WorkshopMarkdown;

use RuntimeException;

/** Fichier .md invalide : liste d'erreurs lisibles, avec le numéro de ligne quand il est connu. */
class WorkshopMarkdownException extends RuntimeException
{
    /** @param  list<string>  $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct($errors[0] ?? 'Fichier invalide.');
    }
}
