<?php

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;
use App\Services\LessonProgressService;
use Illuminate\Auth\Access\Response;

class LessonPolicy
{
    public function __construct(private readonly LessonProgressService $progress) {}

    /** Une leçon verrouillée n'est pas lisible tant que la précédente n'est pas terminée. */
    public function view(User $user, Lesson $lesson): Response
    {
        return $this->progress->statusOf($lesson, $user) === 'locked'
            ? Response::deny('Termine d’abord la leçon précédente.')
            : Response::allow();
    }
}
