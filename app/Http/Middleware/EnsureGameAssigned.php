<?php

namespace App\Http\Middleware;

use App\Games\GameCatalog;
use App\Models\Student;
use App\Modules\Notifications\Services\NotificationInbox;
use App\Support\GameAssignmentAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGameAssigned
{
    // Checks game assignment and clears the child's ribbon when the game opens.
    public function handle(Request $request, Closure $next, ?string $gameSlug = null): Response
    {
        $gameSlug ??= (string) ($request->route('type') ?? $request->input('type'));

        abort_unless(GameCatalog::game($gameSlug), 404);

        $student = Student::where('user_id', $request->user()->id)->first();
        if (!$student) {
            abort(403, 'No student profile found for this account.');
        }

        if (! GameAssignmentAccess::allows($student, $gameSlug)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Your teacher has not assigned this game to you.'], 403);
            }
            return redirect()->route('student.home')->with('error', 'Your teacher has not assigned this game to you yet.');
        }

        $request->attributes->set('gameStudent', $student);
        $response = $next($request);
        if ($request->isMethod('GET') && $response->getStatusCode() < 400) {
            app(NotificationInbox::class)->readGame($request->user(), $gameSlug);
        }

        return $response;
    }
}
