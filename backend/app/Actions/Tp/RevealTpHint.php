<?php

namespace App\Actions\Tp;

use App\Models\TpExercise;
use App\Models\TpHintReveal;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** Révèle l'indice suivant d'un exercice (US-TP-05). */
final class RevealTpHint
{
    /** @return array{index: int, text: string, remaining: int} */
    public function handle(User $user, TpExercise $exercise): array
    {
        $hints = $exercise->hints;
        $used = TpHintReveal::query()->where('user_id', $user->id)->where('tp_exercise_id', $exercise->id)->count();

        if ($used >= count($hints)) {
            throw new ConflictHttpException('Plus aucun indice pour cet exercice.');
        }

        TpHintReveal::create(['user_id' => $user->id, 'tp_exercise_id' => $exercise->id, 'hint_index' => $used]);

        return ['index' => $used, 'text' => $hints[$used], 'remaining' => count($hints) - $used - 1];
    }
}
