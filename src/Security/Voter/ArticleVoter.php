<?php declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Article;
use App\Entity\User;
use App\Enum\UserRole;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Voter implementation for handling permissions related to Article operations.
 */
final class ArticleVoter extends Voter
{
    public const CREATE = 'article_create';
    public const EDIT = 'article_edit';
    public const DELETE = 'article_delete';

    protected function supports(string $attribute, $subject): bool
    {
        return in_array($attribute, [
                self::CREATE,
                self::EDIT,
                self::DELETE
            ], true)
            && ($attribute === self::CREATE || $subject instanceof Article);
    }

    /**
     * @param string $attribute
     * @param mixed $subject
     * @param TokenInterface $token
     * @return bool
     */
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        return match ($attribute) {
            self::CREATE => $this->canCreate($user),
            self::EDIT => $this->canEdit($user, $subject),
            self::DELETE => $this->canDelete($user, $subject),
            default => false,
        };
    }

    private function canCreate(User $user): bool
    {
        return in_array($user->role, [UserRole::ROLE_ADMIN, UserRole::ROLE_AUTHOR], true);
    }

    private function canEdit(User $user, Article $article): bool
    {
        return $user->getId() === $article->author->getId()
            || $user->role === UserRole::ROLE_ADMIN;
    }

    private function canDelete(User $user, Article $article): bool
    {
        return $user->getId() === $article->author->getId()
            || $user->role === UserRole::ROLE_ADMIN;
    }
}
