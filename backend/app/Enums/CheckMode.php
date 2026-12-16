<?php

namespace App\Enums;

/** Mode de comparaison des résultats d'un exercice de TP (docs/06-moteur-tp-sql.md §4.3). */
enum CheckMode: string
{
    case Unordered = 'unordered';
    case Ordered = 'ordered';
    case ColumnsAnyName = 'columns_any_name';
}
