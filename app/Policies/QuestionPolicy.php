<?php

namespace App\Policies;

use App\Models\Cbt;
use App\Models\Question;
use App\Models\User;

class QuestionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Question $question): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function createForCbt(User $user, Cbt $cbt): bool
    {
        return $cbt->canModifyQuestions();
    }

    public function update(User $user, Question $question): bool
    {
        return $question->cbt->canModifyQuestions();
    }

    public function delete(User $user, Question $question): bool
    {
        return $question->cbt->canModifyQuestions();
    }
}
