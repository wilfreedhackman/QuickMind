<?php

namespace Tests\Concerns;

use App\Enums\CheckMode;
use App\Models\Cohort;
use App\Models\Lesson;
use App\Models\QaCard;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\Tp;
use App\Models\TpExercise;
use App\Models\User;
use App\Models\Workshop;

/** Contenu minimal pour les tests de fonctionnalité (données fictives). */
trait BuildsContent
{
    protected function student(?Cohort $cohort = null): User
    {
        $cohort ??= Cohort::firstOrCreate(['code' => 'T2026'], ['name' => 'Promo test']);

        return User::factory()->create(['cohort_id' => $cohort->id]);
    }

    protected function workshopWithLessons(int $lessons = 3, string $slug = 'sql'): Workshop
    {
        $workshop = Workshop::factory()->create(['slug' => $slug]);
        for ($i = 1; $i <= $lessons; $i++) {
            Lesson::create([
                'workshop_id' => $workshop->id, 'position' => $i, 'title' => "Leçon $i", 'kind' => 'cours',
                'duration_minutes' => 10, 'content_md' => "## Leçon $i", 'published_at' => now()->subDay(),
            ]);
        }

        return $workshop;
    }

    /** Questions dont la bonne réponse est toujours l'option « Bonne ». */
    protected function quizQuestions(Workshop $workshop, int $count = 3, bool $daily = false): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $q = QuizQuestion::create([
                'workshop_id' => $workshop->id, 'prompt' => "Question $i ?", 'explanation' => 'Parce que.',
                'position' => $i, 'is_daily_pool' => $daily,
            ]);
            QuizOption::create(['quiz_question_id' => $q->id, 'label' => 'Bonne', 'is_correct' => true]);
            QuizOption::create(['quiz_question_id' => $q->id, 'label' => 'Fausse', 'is_correct' => false]);
        }
    }

    protected function correctOptionId(int $questionId): int
    {
        return (int) QuizOption::where('quiz_question_id', $questionId)->where('is_correct', true)->value('id');
    }

    protected function qaCard(Workshop $workshop): QaCard
    {
        return QaCard::create([
            'workshop_id' => $workshop->id, 'position' => 1, 'short_title' => 'Index', 'question' => 'À quoi sert un index ?',
            'hint' => 'Pense aux livres.', 'answer_md' => 'À **accélérer** les recherches.',
        ]);
    }

    protected function tp(string $slug = 'selections', ?Tp $after = null, int $exercises = 2): Tp
    {
        $tp = Tp::create([
            'code' => strtoupper(substr($slug, 0, 3)), 'slug' => $slug, 'title' => ucfirst($slug), 'summary' => 'Résumé',
            'difficulty' => 1, 'duration_minutes' => 30, 'position' => $after ? $after->position + 1 : 1,
            'schema_sql' => "CREATE TABLE etudiants (\n  id integer PRIMARY KEY,\n  nom text NOT NULL\n);",
            'seed_sql' => "INSERT INTO etudiants VALUES (1, 'Awa');",
            'published_at' => now()->subDay(), 'unlocks_after_tp_id' => $after?->id,
        ]);
        for ($i = 1; $i <= $exercises; $i++) {
            TpExercise::create([
                'tp_id' => $tp->id, 'position' => $i, 'title' => "Exercice $i", 'instructions' => 'Affiche les noms.',
                'solution_sql' => 'SELECT nom FROM etudiants', 'check_mode' => CheckMode::Unordered,
                'hints' => ['Utilise SELECT.', 'La table est etudiants.'], 'max_points' => 10,
            ]);
        }

        return $tp->load('exercises');
    }
}
