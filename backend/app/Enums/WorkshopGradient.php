<?php

namespace App\Enums;

/** Dégradés disponibles pour les cartes de workshop (voir docs/05-design-system.md). */
enum WorkshopGradient: string
{
    case Blue = 'blue';
    case Pink = 'pink';
    case Green = 'green';
    case Orange = 'orange';
    case Violet = 'violet';
}
