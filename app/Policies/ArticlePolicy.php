<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    /** Published articles are public; drafts are visible to their author and admins. */
    public function view(?User $user, Article $article): bool
    {
        return $article->isPublished() || ($user !== null && $this->owns($user, $article));
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Article $article): bool
    {
        return $this->owns($user, $article);
    }

    public function delete(User $user, Article $article): bool
    {
        return $this->owns($user, $article);
    }

    /** "Found via these searches" is for the article's author and admins. */
    public function viewSearches(User $user, Article $article): bool
    {
        return $this->owns($user, $article);
    }

    private function owns(User $user, Article $article): bool
    {
        return $user->isAdmin() || $user->id === $article->user_id;
    }
}
