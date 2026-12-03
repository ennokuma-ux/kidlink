<?php

namespace App\Modules\Notifications\Enums;

use App\Modules\Notifications\Notifications;

enum NotificationType: string
{
    case AnnouncementPosted = 'announcement_posted';
    case ChildAbsent = 'child_absent';
    case ChildLate = 'child_late';
    case CorrectionRequested = 'correction_requested';
    case CorrectionReviewed = 'correction_reviewed';
    case EccdFinalized = 'eccd_finalized';
    case EccdDue = 'eccd_due';
    case EccdOverdue = 'eccd_overdue';
    case RecommendationCreated = 'recommendation_created';
    case AccountRequestReviewed = 'account_request_reviewed';
    case SchoolYearActivated = 'school_year_activated';
    case SchoolYearClosed = 'school_year_closed';
    case InterventionShared = 'intervention_shared';
    case PhotoReview = 'photo_review';
    case PhotoRejected = 'photo_rejected';
    case GameAssigned = 'game_assigned';

    // Resolves the Laravel database notification class for this type.
    public function notificationClass(): string
    {
        return match ($this) {
            self::AnnouncementPosted => Notifications\AnnouncementPosted::class,
            self::ChildAbsent => Notifications\ChildAbsent::class,
            self::ChildLate => Notifications\ChildLate::class,
            self::CorrectionRequested => Notifications\CorrectionRequested::class,
            self::CorrectionReviewed => Notifications\CorrectionReviewed::class,
            self::EccdFinalized => Notifications\EccdFinalized::class,
            self::EccdDue => Notifications\EccdDue::class,
            self::EccdOverdue => Notifications\EccdOverdue::class,
            self::RecommendationCreated => Notifications\RecommendationCreated::class,
            self::AccountRequestReviewed => Notifications\AccountRequestReviewed::class,
            self::SchoolYearActivated => Notifications\SchoolYearActivated::class,
            self::SchoolYearClosed => Notifications\SchoolYearClosed::class,
            self::InterventionShared => Notifications\InterventionShared::class,
            self::PhotoReview => Notifications\PhotoReview::class,
            self::PhotoRejected => Notifications\PhotoRejected::class,
            self::GameAssigned => Notifications\GameAssigned::class,
        };
    }

    // Supplies a local picture path for the child-facing version of this notice.
    public function childPicture(?string $gameSlug = null): string
    {
        $icon = match ($this) {
            self::AnnouncementPosted => 'megaphone',
            self::ChildAbsent => 'close-circle',
            self::ChildLate => 'calendar',
            self::CorrectionRequested => 'pencil',
            self::CorrectionReviewed => 'checkmark-circle',
            self::EccdFinalized => 'clipboard',
            self::EccdDue, self::EccdOverdue => 'calendar',
            self::RecommendationCreated => 'lightbulb',
            self::AccountRequestReviewed => 'people',
            self::SchoolYearActivated, self::SchoolYearClosed => 'flag',
            self::InterventionShared => 'sparkles',
            self::PhotoReview, self::PhotoRejected => 'person',
            self::GameAssigned => 'game-controller',
        };

        if ($this === self::GameAssigned && $gameSlug !== null) {
            $image = \App\Games\GameCatalog::game($gameSlug)['image'] ?? null;
            if ($image !== null && is_file(public_path($image))) {
                return $image;
            }
        }

        return 'assets/icons/'.$icon.'.svg';
    }

    // Creates the concrete notification for this type.
    public function notice(array $parameters, string $route, array $routeParameters, string $icon, string $subjectType, string|int $subjectId, string $deliveryKey): Notifications\DatabaseNotice
    {
        $class = $this->notificationClass();

        return new $class($parameters, $route, $routeParameters, $icon, $subjectType, $subjectId, $deliveryKey);
    }

    // Indicates whether account preferences may disable this type.
    public function optional(): bool
    {
        return $this->optionalFor('parent') || $this->optionalFor('teacher');
    }

    // Identifies the optional types available to a user role.
    public function optionalFor(string $role): bool
    {
        return match ($this) {
            self::ChildAbsent, self::ChildLate => $role === 'parent',
            self::EccdDue, self::EccdOverdue => $role === 'teacher',
            default => false,
        };
    }
}
