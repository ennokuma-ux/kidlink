<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAdminUserRequest;
use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\Actions\CreateAdminAccount;
use App\Rules\AcademicYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $role = in_array($request->query('role'), ['teacher', 'parent', 'student', 'super_admin'], true)
            ? $request->query('role')
            : '';

        // Apply filters in SQL before pagination. Separate page names let the
        // active and archived tabs keep their own position and query string.
        $filtered = function ($query) use ($search, $role) {
            return $query
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($q2) use ($search) {
                        $term = '%' . mb_strtolower($search) . '%';
                        $q2->whereRaw('LOWER(first_name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(last_name) LIKE ?', [$term])
                            ->orWhereRaw("LOWER(CONCAT(first_name, ' ', last_name)) LIKE ?", [$term])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$term]);
                    });
                })
                ->when($role !== '', fn ($q) => $q->where('role', $role));
        };

        $users = $filtered(User::query()->whereRaw('is_active = true'))
            ->with('children:id,first_name,last_name')
            ->orderBy('first_name')->orderBy('last_name')
            ->paginate(10, ['*'], 'active_page')->withQueryString();

        $archivedUsers = $filtered(User::query()->whereRaw('is_active = false'))
            ->orderBy('first_name')->orderBy('last_name')
            ->paginate(10, ['*'], 'archived_page')->withQueryString();

        // Only fetch linked student/parent data for the student accounts on
        // the visible page instead of hydrating every student in the centre.
        $studentUserIds = $users->getCollection()->where('role', 'student')->pluck('id');
        $studentsByUser = $studentUserIds->isEmpty()
            ? collect()
            : Student::with('parents:id')->whereIn('user_id', $studentUserIds)->get()->keyBy('user_id');

        $editData = [];
        foreach ($users as $user) {
            $linkedStudent = $user->role === 'student' ? ($studentsByUser[$user->id] ?? null) : null;
            $editData[$user->id] = [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'contact' => $user->contact,
                'role' => $user->role,
                'is_active' => (bool) $user->is_active,
                'class_name' => $linkedStudent?->class_name,
                'academic_year' => $linkedStudent?->academic_year,
                'dominant_hand' => $linkedStudent?->dominant_hand,
                'student_ids' => $user->role === 'parent' ? $user->children->pluck('id')->all() : [],
                'parent_ids' => $linkedStudent ? $linkedStudent->parents->pluck('id')->all() : [],
            ];
        }

        // The account-maker selectors are kept separate from the paginated
        // tables because they need the full list of assignable records.
        $allStudents = Student::whereRaw('is_active = true')->orderBy('first_name')->get();
        $allParents = User::where('role', 'parent')->whereRaw('is_active = true')->orderBy('first_name')->get();
        $allTeachers = User::where('role', 'teacher')->whereRaw('is_active = true')->orderBy('first_name')->get();

        $academicYears = Student::academicYearOptions($allStudents->pluck('academic_year'));

        $stats = [
            'teachers' => User::where('role', 'teacher')->whereRaw('is_active = true')->count(),
            'parents' => User::where('role', 'parent')->whereRaw('is_active = true')->count(),
            'students' => User::where('role', 'student')->whereRaw('is_active = true')->count(),
            'admins' => User::where('role', 'super_admin')->count(),
        ];

        return view('admin.users', compact('users', 'archivedUsers', 'stats', 'editData', 'allStudents', 'allParents', 'allTeachers', 'academicYears'));
    }

    // Creates an account and flashes any generated login credentials once.
    public function store(StoreAdminUserRequest $request, CreateAdminAccount $action): RedirectResponse
    {
        $credentials = $action->execute($request->validated());

        return redirect()->route('admin.users.index')
            ->with('success', __('school_year.child_form.account_created'))
            ->with('generated_credentials', $credentials);
    }

    public function update(Request $request, User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('admin.users.index')->with('error', 'You cannot edit your own account.');
        }

        if ($user->role === 'super_admin') {
            return redirect()->route('admin.users.index')->with('error', 'Super admin accounts cannot be edited.');
        }

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'contact' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:8',
            'is_active' => 'nullable|boolean',
            'parent_ids' => 'nullable|array',
            'parent_ids.*' => 'integer|exists:users,id',
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'integer|exists:students,id',
            'class_name' => ['nullable', 'string', 'max:255', Rule::in(Student::SECTIONS)],
            'academic_year' => ['nullable', 'string', new AcademicYear],
            'dominant_hand' => ['nullable', 'string', 'max:255', Rule::in(Student::HANDS)],
        ]);

        $user->first_name = $validated['first_name'];
        $user->last_name = $validated['last_name'];
        $user->email = $validated['email'];
        $user->contact = $validated['contact'] ?? null;
        $user->is_active = $request->boolean('is_active');

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);

            // An administrator reset a parent's password. Require the parent
            // to replace that temporary password at their next sign-in.
            if ($user->role === 'parent') {
                $user->must_change_password = true;
            }
        }

        $user->save();

        if ($user->role === 'parent') {
            if ($request->has('student_ids')) {
                $studentIds = collect($request->input('student_ids', []))
                    ->filter(fn ($id) => Student::whereKey($id)->exists())
                    ->values();
                $user->children()->sync($studentIds);
            }
        }

        if ($user->role === 'student') {
            $student = Student::where('user_id', $user->id)->first();
            if ($student) {
                if ($request->has('parent_ids')) {
                    $parentIds = collect($request->input('parent_ids', []))
                        ->filter(fn ($id) => User::whereKey($id)->where('role', 'parent')->exists())
                        ->values();
                    $student->parents()->sync($parentIds);
                }
                $student->update([
                    'is_active' => $request->boolean('is_active'),
                    'class_name' => $validated['class_name'] ?? $student->class_name,
                    'academic_year' => \App\Support\AcademicYear::store($validated['academic_year'] ?? null) ?: $student->academic_year,
                    'dominant_hand' => $validated['dominant_hand'] ?? $student->dominant_hand,
                ]);
            }
        }

        return redirect()->route('admin.users.index')->with('success', 'Account updated!');
    }

    public function archive(User $user)
    {
        if ($user->id === Auth::id()) {
            return redirect()->route('admin.users.index')->with('error', 'You cannot archive your own account.');
        }

        if ($user->role === 'super_admin') {
            return redirect()->route('admin.users.index')->with('error', 'Super admin accounts cannot be archived.');
        }

        $archiving = (bool) $user->is_active;
        $user->update(['is_active' => !$archiving]);

        // Keep the linked student record in step so archived children also drop
        // out of teacher lists, attendance, ECCD and analytics.
        if ($user->role === 'student') {
            $student = Student::where('user_id', $user->id)->first();
            $student?->update(['is_active' => !$archiving]);
        }

        return redirect()->route('admin.users.index')
            ->with('success', $archiving
                ? $user->full_name . ' has been archived.'
                : $user->full_name . ' has been restored.');
    }

}
