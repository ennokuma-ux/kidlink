<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\Actions\ListCdwAccounts;
use App\Modules\Profiling\Enums\AccountsTab;
use App\Modules\Profiling\Http\Requests\CdwAccountsRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StudentController extends Controller
{
    // Shows the CDW's child, parent and request tabs with server-side filters and pagination.
    public function index(CdwAccountsRequest $request, ListCdwAccounts $list): View
    {
        $filters = $request->validated();
        $tab = AccountsTab::tryFrom($filters['view'] ?? session('open_view', '')) ?? AccountsTab::Students;

        return view('teacher.accounts', $list->execute($request->user(), $tab, $filters) + compact('tab', 'filters'));
    }

    public function toggleActive(Student $student)
    {
        if ($student->teacher_id !== auth()->id()) {
            abort(403);
        }

        $archiving = (bool) $student->is_active;

        $student->update(['is_active' => !$archiving]);

        // Keep the child's own login in step so an archived student cannot sign in.
        if ($student->user_id && $student->user && $student->user->role === 'student') {
            $student->user->update(['is_active' => !$archiving]);
        }

        return redirect()->route('teacher.accounts.index')
            ->with('success', $archiving
                ? $student->full_name . ' has been archived.'
                : $student->full_name . ' has been restored.');
    }

    public function toggleParentActive(User $user)
    {
        if ($user->role !== 'parent') {
            abort(404);
        }

        $archiving = (bool) $user->is_active;
        $user->update(['is_active' => !$archiving]);

        return redirect()->route('teacher.accounts.index')
            ->with('success', $archiving
                ? $user->full_name . ' has been archived.'
                : $user->full_name . ' has been restored.');
    }

    public function storeParent(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'nullable|string|min:8',
            'contact' => 'nullable|string|max:255',
        ]);

        User::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $request->email,
            'password' => Hash::make($request->filled('password') ? $request->password : 'password123'),
            'must_change_password' => true,
            'role' => 'parent',
            'contact' => $request->contact,
        ]);

        return redirect()->route('teacher.accounts.index')->with('success', 'Parent account created successfully!');
    }

}
