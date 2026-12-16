<?php

namespace App\Services\Studio;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Garde des positions continues (1, 2, 3…) dans une liste ordonnée
 * (leçons, questions, cartes d'un workshop). Les routes étudiantes utilisent
 * ces positions (ex. /workshops/sql/lecons/3) : pas de trou, pas de doublon.
 */
class PositionService
{
    /** @param  HasMany<covariant Model, covariant Model>  $siblings */
    public function next(HasMany $siblings): int
    {
        return (int) $siblings->max('position') + 1;
    }

    /**
     * Place $item à la position $to (bornée) et renumérote les autres.
     *
     * @param  HasMany<covariant Model, covariant Model>  $siblings
     */
    public function move(HasMany $siblings, Model $item, int $to): void
    {
        $ids = $siblings->pluck('id')->map(fn ($id) => (int) $id)->reject(fn (int $id) => $id === (int) $item->getKey())->values()->all();
        $to = max(1, min($to, count($ids) + 1));
        array_splice($ids, $to - 1, 0, [(int) $item->getKey()]);
        $this->apply($item::class, $ids);
    }

    /**
     * Renumérote après une suppression.
     *
     * @param  HasMany<covariant Model, covariant Model>  $siblings
     */
    public function compact(HasMany $siblings): void
    {
        $model = $siblings->getRelated();
        $this->apply($model::class, $siblings->pluck('id')->map(fn ($id) => (int) $id)->all());
    }

    /**
     * Deux passes pour respecter l'index unique (workshop_id, position) des leçons.
     *
     * @param  class-string<Model>  $class
     * @param  list<int>  $orderedIds
     */
    private function apply(string $class, array $orderedIds): void
    {
        DB::transaction(function () use ($class, $orderedIds) {
            foreach ($orderedIds as $i => $id) {
                $class::query()->whereKey($id)->update(['position' => 1000 + $i]);
            }
            foreach ($orderedIds as $i => $id) {
                $class::query()->whereKey($id)->update(['position' => $i + 1]);
            }
        });
    }
}
