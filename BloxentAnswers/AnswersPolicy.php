<?php

namespace Paymenter\Extensions\Others\BloxentAnswers;

use App\Models\User;

class AnswersPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('admin.bxanswers.view');
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('admin.bxanswers.update');
    }

    public function update(User $user): bool
    {
        return $this->create($user);
    }

    public function delete(User $user): bool
    {
        return $this->create($user);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
