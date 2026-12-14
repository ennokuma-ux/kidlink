<?php

namespace App\Http\Controllers\Parent;

use App\Games\ParentGameResults;
use App\Http\Controllers\Controller;
use App\Modules\Analytics\Services\ParentDashboardAnalytics;
use App\Modules\Attendance\Actions\ReadParentAttendance;
use App\Modules\Eccd\Services\EccdParentSummary;
use App\Modules\Notifications\Services\AnnouncementAudiences;
use App\Modules\Notifications\Services\NotificationInbox;
use App\Modules\Profiling\ParentChildSelection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // Displays the summary and historic analytics for the selected linked child.
    public function index(
        Request $request,
        ParentChildSelection $selection,
        ReadParentAttendance $attendance,
        EccdParentSummary $eccd,
        ParentGameResults $games,
        AnnouncementAudiences $audiences,
        NotificationInbox $inbox,
        ParentDashboardAnalytics $analytics,
    ): View {
        $context = $selection->forRequest($request);
        $child = $context['child'];
        if ($child === null) {
            return view('parent.dashboard', $context);
        }

        $child->load(['currentEnrollment.section.teacher', 'teacher']);
        $user = $request->user();

        return view('parent.dashboard', $context + [
            'register' => $attendance->dashboard($child),
            'assessment' => $eccd->latest($child),
            'latestGame' => $games->latest($child),
            'announcements' => $audiences->visibleTo($user)->active()->newestFirst()
                ->limit(config('kidlink.parent.recent_announcements'))->get(['id', 'title', 'body', 'created_at']),
            'unreadCount' => $inbox->unreadAnnouncementCount($user),
        ] + $analytics->forChild($child));
    }
}
