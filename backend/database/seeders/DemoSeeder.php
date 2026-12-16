<?php

namespace Database\Seeders;

use App\Actions\Studio\ImportTp;
use App\Actions\Studio\ImportWorkshop;
use App\Enums\QaVerdict;
use App\Models\Cohort;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\PointEvent;
use App\Models\QaCard;
use App\Models\QaReview;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\Tp;
use App\Models\TpAttempt;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Throwable;

/**
 * Comptes et activité de démonstration pour tester tout le parcours.
 * Données 100 % fictives (aucune donnée personnelle réelle).
 *
 *  - etudiant@revision.test / password : étudiant avec de la progression (série, points, TP en cours)
 *  - nouveau@revision.test  / password : étudiant tout neuf (états vides)
 *  - partage@revision.test  / password : autrice d'un cours et d'un TP SQL partagés dans l'espace public
 *  - etudiant@ possède aussi un cours importé depuis un .md (privé), pour tester « Mes workshops »
 *  - 10 camarades de promo pour le classement
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        $cohort = Cohort::updateOrCreate(['code' => 'P2026'], ['name' => 'Promo 2026']);
        $password = Hash::make(self::PASSWORD);

        $student = $this->user('etudiant@revision.test', 'Alex Martin', $cohort, $password, ['theme' => 'nuit', 'reminder_time' => '19:00']);
        $this->user('nouveau@revision.test', 'Nina Durand', $cohort, $password);
        $author = $this->user('partage@revision.test', 'Inès Roy', $cohort, $password, ['theme' => 'lin']);
        User::where('email', 'prof@revision.test')->delete(); // ancien compte « enseignant »

        // Cours créés par import Markdown (même chemin que la page « Créer ») :
        // un cours privé pour l'étudiant de démo, un cours partagé dans l'espace public.
        $this->importCourse($student, 'docker-conteneurs.md', public: false);
        $this->importCourse($author, 'git-et-github.md', public: true);
        $this->importTp($author, 'tp-bibliotheque.md', public: true);

        // On repart de zéro pour l'étudiant de démo (seeder rejouable).
        foreach ([LessonProgress::class, QuizAttempt::class, QaReview::class, TpAttempt::class, PointEvent::class] as $model) {
            $model::query()->where('user_id', $student->id)->delete();
        }

        $this->lessons($student);
        $this->quizzes($student);
        $this->qaReviews($student);
        $this->tps($student);
        $this->classmates($cohort, $password);
    }

    private function importCourse(User $owner, string $file, bool $public): void
    {
        Workshop::where('owner_id', $owner->id)->delete(); // seeder rejouable
        $workshop = app(ImportWorkshop::class)->handle($owner, (string) file_get_contents(__DIR__.'/content/'.$file));
        $workshop->update(['is_public' => $public]);
    }

    /** @param  array<string, mixed>  $extra */
    /** TP SQL importé (bac à sable PostgreSQL requis : ignoré en SQLite et si le bac à sable est arrêté). */
    private function importTp(User $owner, string $file, bool $public): void
    {
        $import = app(ImportTp::class);
        Tp::where('owner_id', $owner->id)->get()->each(function (Tp $tp) use ($import) {
            $tp->delete();
            $import->forget($tp);
        });
        if (config('database.default') !== 'pgsql') {
            return;
        }
        try {
            $import->handle($owner, (string) file_get_contents(__DIR__.'/content/'.$file))->update(['is_public' => $public]);
        } catch (Throwable $e) {
            $this->command?->warn("TP {$file} non importé : {$e->getMessage()}");
        }
    }

    private function user(string $email, string $name, Cohort $cohort, string $password, array $extra = []): User
    {
        return User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => $password,
            'cohort_id' => $cohort->id,
            'email_verified_at' => now(),
        ] + $extra);
    }

    /** MongoDB : 2 leçons sur 5, Algorithmique : 1 leçon, réparties sur les derniers jours (série). */
    private function lessons(User $student): void
    {
        $plan = ['mongodb-nosql' => [1 => 4, 2 => 2], 'algorithmique' => [1 => 1], 'reseaux-cloud' => [1 => 9, 2 => 8]];
        foreach ($plan as $slug => $lessons) {
            $workshop = Workshop::where('slug', $slug)->firstOrFail();
            foreach ($lessons as $position => $daysAgo) {
                /** @var Lesson $lesson */
                $lesson = $workshop->lessons()->where('position', $position)->firstOrFail();
                LessonProgress::create([
                    'user_id' => $student->id,
                    'lesson_id' => $lesson->id,
                    'completed_at' => now()->subDays($daysAgo)->setTime(18, 30),
                    'time_spent_seconds' => $lesson->duration_minutes * 60 + 300,
                    'time_kind' => $lesson->timeKind(),
                ]);
            }
        }
        // Reprise : la dernière leçon terminée est celle de MongoDB (workshop en cours).
        LessonProgress::query()->where('user_id', $student->id)->whereHas('lesson', fn ($q) => $q->where('position', 2)
            ->whereHas('workshop', fn ($w) => $w->where('slug', 'mongodb-nosql')))->update(['completed_at' => now()->subDay()->setTime(20, 0)]);
    }

    /** Un quiz terminé il y a 3 jours et un hier (série continue). */
    private function quizzes(User $student): void
    {
        foreach (['algorithmique' => 3, 'mongodb-nosql' => 0] as $slug => $daysAgo) {
            $workshop = Workshop::where('slug', $slug)->firstOrFail();
            $questions = $workshop->quizQuestions()->with('options')->get();
            $at = now()->subDays($daysAgo)->subHours(2);
            $attempt = QuizAttempt::create([
                'user_id' => $student->id,
                'workshop_id' => $workshop->id,
                'question_ids' => $questions->pluck('id')->all(),
                'started_at' => $at->copy()->subMinutes(4),
                'finished_at' => $at,
                'max_score' => $questions->count(),
            ]);
            $score = 0;
            foreach ($questions as $i => $q) {
                /** @var QuizQuestion $q */
                $ok = $i % 3 !== 2; // 2 bonnes réponses sur 3
                $option = $q->options->firstWhere('is_correct', $ok) ?? $q->options->first();
                QuizAnswer::create(['quiz_attempt_id' => $attempt->id, 'quiz_question_id' => $q->id, 'quiz_option_id' => $option->id, 'is_correct' => $ok, 'answered_at' => $at]);
                $score += $ok ? 1 : 0;
            }
            $attempt->update(['score' => $score]);
            $this->points($student, $score * 3, 'quiz', $attempt->id, $at);
        }
    }

    private function qaReviews(User $student): void
    {
        $cards = QaCard::whereHas('workshop', fn ($q) => $q->where('slug', 'mongodb-nosql'))->orderBy('position')->get();
        foreach ($cards->take(3) as $i => $card) {
            $verdict = $i === 1 ? QaVerdict::Review : QaVerdict::Understood;
            QaReview::create([
                'user_id' => $student->id,
                'qa_card_id' => $card->id,
                'verdict' => $verdict,
                'reviewed_at' => now()->subDays(2),
                'next_review_on' => $verdict === QaVerdict::Review ? now()->subDay()->toDateString() : null,
            ]);
        }
    }

    /** TP1 terminé, TP2 en cours (2 exercices sur 4), TP3 verrouillé. */
    private function tps(User $student): void
    {
        $tp1 = Tp::with('exercises')->where('slug', 'selections')->first();
        $tp2 = Tp::with('exercises')->where('slug', 'jointures')->first();
        if (! $tp1 || ! $tp2) {
            return;
        }
        foreach ([[$tp1, $tp1->exercises->count(), 6], [$tp2, 2, 3]] as [$tp, $solved, $daysAgo]) {
            foreach ($tp->exercises->take($solved) as $ex) {
                $at = now()->subDays($daysAgo)->setTime(17, 0);
                $attempt = TpAttempt::create([
                    'user_id' => $student->id,
                    'tp_exercise_id' => $ex->id,
                    'submitted_sql' => $ex->solution_sql,
                    'is_correct' => true,
                    'points' => $ex->max_points,
                    'duration_ms' => 8,
                ]);
                $attempt->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
                $this->points($student, $ex->max_points, 'tp', $attempt->id, $at);
            }
        }
    }

    /** Camarades de promo avec des points répartis sur la semaine, le mois et avant. */
    private function classmates(Cohort $cohort, string $password): void
    {
        $names = [
            ['Awa Diallo', 120, 260, 900], ['Yanis Benali', 95, 300, 820], ['Inès Moreau', 140, 210, 760],
            ['Lucas Martin', 60, 180, 700], ['Sara Haddad', 30, 150, 640], ['Noah Petit', 75, 120, 520],
            ['Lina Chraibi', 20, 90, 480], ['Hugo Lefèvre', 45, 60, 300], ['Maya Ndiaye', 10, 40, 210], ['Adam Rami', 0, 25, 120],
        ];
        foreach ($names as $i => [$name, $week, $month, $all]) {
            $slug = strtolower(str_replace([' ', 'è', 'é', 'ï'], ['.', 'e', 'e', 'i'], $name));
            $user = $this->user("{$slug}@revision.test", $name, $cohort, $password, ['theme' => ['lin', 'ocean', 'aurore', 'menthe', 'nuit'][$i % 5]]);
            PointEvent::query()->where('user_id', $user->id)->delete();
            $this->points($user, $week, 'quiz', null, now()->startOfWeek()->addHours(10));
            $this->points($user, $month, 'tp', null, now()->startOfMonth()->addHours(10)->min(now()->startOfWeek()->subMinute()));
            $this->points($user, $all, 'tp', null, now()->subMonths(2));
        }
    }

    private function points(User $user, int $points, string $type, ?int $id, Carbon $at): void
    {
        if ($points > 0) {
            PointEvent::create(['user_id' => $user->id, 'source_type' => $type, 'source_id' => $id, 'points' => $points, 'occurred_at' => $at]);
        }
    }
}
