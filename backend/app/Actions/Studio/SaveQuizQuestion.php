<?php

namespace App\Actions\Studio;

use App\Models\QuizQuestion;
use App\Models\Workshop;
use App\Services\Studio\PositionService;
use Illuminate\Support\Facades\DB;

/** Crée ou met à jour une question de QCM et synchronise ses propositions. */
class SaveQuizQuestion
{
    public function __construct(private readonly PositionService $positions) {}

    /**
     * @param  array<string, mixed>  $data  données validées par QuizQuestionRequest
     */
    public function handle(Workshop $workshop, ?QuizQuestion $question, array $data): QuizQuestion
    {
        return DB::transaction(function () use ($workshop, $question, $data) {
            $question ??= new QuizQuestion(['workshop_id' => $workshop->id, 'position' => $this->positions->next($workshop->quizQuestions())]);
            $question->fill(array_filter([
                'prompt' => $data['prompt'] ?? null,
                'explanation' => $data['explanation'] ?? null,
                'is_daily_pool' => $data['isDailyPool'] ?? null,
            ], fn ($v) => $v !== null));
            $question->save();

            if (isset($data['options'])) {
                $keep = [];
                foreach ((array) $data['options'] as $o) {
                    $option = isset($o['id']) ? $question->options()->find($o['id']) : null;
                    $option ??= $question->options()->make();
                    $option->fill(['label' => $o['label'], 'is_correct' => (bool) $o['isCorrect']])->save();
                    $keep[] = $option->id;
                }
                // Les propositions retirées disparaissent (et les anciennes réponses qui les visaient).
                $question->options()->whereNotIn('id', $keep)->delete();
            }

            if (isset($data['position'])) {
                $this->positions->move($workshop->quizQuestions(), $question, (int) $data['position']);
            }

            return $question->refresh()->load('options');
        });
    }
}
