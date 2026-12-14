<?php

namespace App\Http\Controllers\Student;

use App\Games\ChildGameDashboard;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Notifications\Services\NotificationInbox;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    // Shows the child's assigned games, progress and unread updates.
    public function index(Request $request, NotificationInbox $inbox, ChildGameDashboard $dashboard): View
    {
        $student = $this->resolveStudent()->load('currentEnrollment.section');

        return view('student.home', $dashboard->picker($student) + [
            'student' => $student,
            'homeStats' => $dashboard->stats($student),
            'notificationIndicators' => $inbox->childIndicators($request->user()),
        ]);
    }

    // Refreshes dashboard stats, the child bell and game ribbons together.
    public function stats(Request $request, NotificationInbox $inbox, ChildGameDashboard $dashboard): JsonResponse
    {
        return response()->json($dashboard->stats($this->resolveStudent()) + [
            'notifications' => $inbox->childIndicators($request->user()),
        ]);
    }

    // Resolves the profile tied to the authenticated child login.
    private function resolveStudent(): Student
    {
        $student = Student::where('user_id', auth()->id())->first();

        if (!$student) {
            abort(403, 'No student profile found for this account.');
        }

        return $student;
    }
}
