<?php

namespace App\Actions\Studio;

use App\Models\User;
use App\Models\Workshop;
use App\Services\WorkshopMarkdown\WorkshopMarkdownException;
use App\Services\WorkshopMarkdown\WorkshopMarkdownParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Crée un workshop à partir d'un fichier Markdown (docs/12-format-workshop-markdown.md).
 * Le cours appartient à l'utilisateur et il est publié tout de suite : il peut le réviser.
 */
class ImportWorkshop
{
    public function __construct(private readonly WorkshopMarkdownParser $parser) {}

    /** @throws WorkshopMarkdownException */
    public function handle(?User $owner, string $markdown, bool $publish = true): Workshop
    {
        $parsed = $this->parser->parse($markdown);

        return DB::transaction(function () use ($owner, $parsed, $publish) {
            $workshop = Workshop::create($parsed['workshop'] + [
                'owner_id' => $owner?->id,
                'slug' => $this->uniqueSlug($parsed['workshop']['title']),
                'position' => (int) Workshop::query()->where('owner_id', $owner?->id)->max('position') + 1,
                'published_at' => $publish ? now() : null,
            ]);

            foreach ($parsed['lessons'] as $i => $lesson) {
                $workshop->lessons()->create($lesson + ['position' => $i + 1, 'published_at' => now()]);
            }
            foreach ($parsed['quiz'] as $i => $q) {
                $question = $workshop->quizQuestions()->create([
                    'prompt' => $q['prompt'], 'explanation' => $q['explanation'], 'position' => $i + 1, 'is_daily_pool' => true,
                ]);
                $question->options()->createMany($q['options']);
            }
            foreach ($parsed['qa'] as $i => $card) {
                $workshop->qaCards()->create($card + ['position' => $i + 1]);
            }

            return $workshop;
        });
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title) ?: 'workshop', 70, '');
        $slug = $base;
        for ($i = 2; Workshop::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
