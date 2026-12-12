<?php

namespace App\Security;

use App\Entity\Reservation;
use App\Entity\Salarie;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ReservationVoter extends Voter
{
    public const VIEW = 'RESERVATION_VIEW';
    public const CREATE = 'RESERVATION_CREATE';
    public const EDIT = 'RESERVATION_EDIT';
    public const DELETE = 'RESERVATION_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Reservation
            && in_array($attribute, [self::VIEW, self::CREATE, self::EDIT, self::DELETE], true);
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null,
    ): bool
    {
        $user = $token->getUser();
        if (!$user instanceof Salarie) {
            return false;
        }

        $roles = $user->getRoles();
        if (in_array('ROLE_ADMIN', $roles, true)) {
            return true;
        }

        if (in_array('ROLE_GESTIONNAIRE', $roles, true)) {
            $siteId = $user->getSiteId()?->getId();

            return $siteId !== null
                && $subject->getSalleId()?->getSiteId()?->getId() === $siteId
                && $subject->getSalarieId()?->getSiteId()?->getId() === $siteId;
        }

        return $subject->getSalarieId() === $user;
    }
}
