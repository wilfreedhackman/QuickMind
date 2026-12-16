<?php

namespace Database\Seeders;

use App\Models\Lesson;
use App\Models\QaCard;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\Workshop;
use Illuminate\Database\Seeder;

/**
 * Leçons, questions de quiz et cartes pas à pas des workshops de démonstration.
 * Le contenu est dans database/seeders/content/<slug>.php.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Workshop::all() as $workshop) {
            $file = __DIR__."/content/{$workshop->slug}.php";
            if (! is_file($file)) {
                continue;
            }
            /** @var array{lessons: list<array{0: string, 1: string, 2: int, 3: string}>, quiz: list<array{0: string, 1: list<string>, 2: int, 3: string}>, qa: list<array{0: string, 1: string, 2: string, 3: string, 4: string|null, 5: string|null}>} $content */
            $content = require $file;

            foreach ($content['lessons'] as $i => [$title, $kind, $minutes, $markdown]) {
                Lesson::updateOrCreate(['workshop_id' => $workshop->id, 'position' => $i + 1], [
                    'title' => $title,
                    'kind' => $kind,
                    'duration_minutes' => $minutes,
                    'content_md' => $markdown,
                    'published_at' => now()->subMonth(),
                ]);
            }

            $workshop->quizQuestions()->delete();
            foreach ($content['quiz'] as $i => [$prompt, $options, $correct, $explanation]) {
                $question = QuizQuestion::create([
                    'workshop_id' => $workshop->id,
                    'prompt' => $prompt,
                    'explanation' => $explanation,
                    'position' => $i + 1,
                    // Les 3 premières questions de chaque workshop alimentent le défi du jour.
                    'is_daily_pool' => $i < 3,
                ]);
                foreach ($options as $j => $label) {
                    QuizOption::create(['quiz_question_id' => $question->id, 'label' => $label, 'is_correct' => $j === $correct]);
                }
            }

            foreach ($content['qa'] as $i => [$short, $question, $hint, $answer, $code, $language]) {
                QaCard::updateOrCreate(['workshop_id' => $workshop->id, 'position' => $i + 1], [
                    'short_title' => $short,
                    'question' => $question,
                    'hint' => $hint,
                    'answer_md' => $answer,
                    'code_example' => $code,
                    'code_language' => $language,
                ]);
            }
        }
    }
}
