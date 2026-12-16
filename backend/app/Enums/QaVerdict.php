<?php

namespace App\Enums;

/** Auto-évaluation d'une carte questions-réponses. */
enum QaVerdict: string
{
    case Understood = 'compris';
    case Review = 'a_revoir';
}
