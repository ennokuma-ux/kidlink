<?php

namespace App\Modules\Notifications\Services;

use App\Games\GameCatalog;
use App\Models\AccountRequest;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Profiling\Models\ChildPhotoReview;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Support\GameAssignmentAccess;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Route;

class NotificationDestination
{
    // Reauthorizes the stored destination and generates a local path.
    public function path(User $user, DatabaseNotification $item): ?string
    {
        $route = $item->data['route'] ?? null;
        $route = $route === 'children.eccd.show' ? 'children.eccd' : $route;
        $parameters = $item->data['route_parameters'] ?? [];
        if (! is_array($parameters) || ! is_string($route) || ! in_array($route, config('kidlink.notifications.allowed_routes'), true) || ! Route::has($route)) {
            return null;
        }

        if (! $this->authorized($user, $item, $route, $parameters)) {
            return null;
        }

        $path = route($route, $parameters, false);

        return $route === 'parent.milestones.index' ? $path.'#evaluation-'.(int) $parameters['evaluation_id'] : $path;
    }

    // Verifies current role, ownership and record visibility for each supported route.
    private function authorized(User $user, DatabaseNotification $item, string $route, array $parameters): bool
    {
        return match ($route) {
            'announcements.show' => ($post = Announcement::find($this->id($parameters, 'announcement'))) !== null && $user->can('view', $post),
            'parent.interventions.index' => $this->parentHasChild($user, $parameters),
            'parent.children.show' => $this->parentHasChild($user, ['child_id' => $parameters['student'] ?? null]),
            'teacher.photo-reviews.show' => ($review = ChildPhotoReview::find($this->id($parameters, 'photoReview'))) !== null
                && $user->can('review', $review),
            'parent.attendance.index' => $this->parentHasChild($user, $parameters),
            'parent.milestones.index' => $this->parentHasChild($user, $parameters) && EccdEvaluation::query()->finalized()
                ->where('student_id', $this->id($parameters, 'child_id'))->whereKey($this->id($parameters, 'evaluation_id'))->exists(),
            'admin.attendance.corrections.index' => $user->role === 'super_admin',
            'teacher.attendance.corrections.show' => ($record = Attendance::find($this->id($parameters, 'attendance'))) !== null
                && $user->can('requestCorrection', $record),
            'children.eccd' => ($child = Student::find($this->id($parameters, 'student'))) !== null
                && $child->is_active && $user->can('view', $child),
            'teacher.recommendations.index', 'admin.recommendations.index' => $this->canSeeRecommendation($user, $item, $route),
            'teacher.accounts.index' => $user->role === 'teacher' && AccountRequest::query()
                ->whereKey((int) $item->subject_id)->where('requested_by', $user->id)->exists(),
            'admin.school-years.show' => $user->can('manage', SchoolYear::class) && SchoolYear::query()
                ->whereKey($this->id($parameters, 'schoolYear'))->exists(),
            'teacher.dashboard' => $user->role === 'teacher',
            'announcements.index' => in_array($user->role, config('kidlink.ui.announcement_roles'), true),
            'student.game.show' => $this->canPlay($user, $parameters['type'] ?? null),
            default => false,
        };
    }

    // Confirms a guardian still has access to the specific child in the destination.
    private function parentHasChild(User $user, array $parameters): bool
    {
        return $user->role === 'parent' && Student::forGuardianLogin($user->id)->where('students.is_active', true)
            ->whereKey($this->id($parameters, 'child_id'))->exists();
    }

    // Reuses the recommendation policy and route role when opening a referral.
    private function canSeeRecommendation(User $user, DatabaseNotification $item, string $route): bool
    {
        $role = $route === 'admin.recommendations.index' ? 'super_admin' : 'teacher';
        $recommendation = $user->role === $role ? ExpertRecommendation::find((int) $item->subject_id) : null;

        return $recommendation !== null && $user->can('view', $recommendation);
    }

    // Checks the current assignment before letting a child open a game notice.
    private function canPlay(User $user, mixed $slug): bool
    {
        $child = $user->role === 'student' ? Student::where('user_id', $user->id)->where('is_active', true)->orderBy('id')->first() : null;

        return $child !== null && is_string($slug) && GameCatalog::game($slug) !== null && GameAssignmentAccess::allows($child, $slug);
    }

    // Converts a stored route key to the numeric IDs accepted by domain lookups.
    private function id(array $parameters, string $name): int
    {
        return filter_var($parameters[$name] ?? null, FILTER_VALIDATE_INT) ?: 0;
    }
}
