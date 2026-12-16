<?php

namespace App\Enums;

/** Illustrations « verre » affichées sur les cartes. */
enum GlassIllustration: string
{
    case Database = 'db';
    case Cube = 'cube';
    case Planet = 'planet';
    case Bulb = 'bulb';
    case Shield = 'shield';
}
