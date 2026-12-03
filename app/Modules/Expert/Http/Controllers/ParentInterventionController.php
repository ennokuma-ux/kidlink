<?php

namespace App\Modules\Expert\Http\Controllers;

use App\Models\Student;
use App\Modules\Expert\Models\InterventionShare;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ParentInterventionController
{
    // Lists the shared messages for one active child the signed-in guardian currently has access to.
    public function index(Request $request): View
    {
        $child = Student::forGuardianLogin($request->user()->id)->where('students.is_active', true)
            ->findOrFail($request->integer('child_id'));
        $messages = InterventionShare::query()->where('student_id', $child->id)->latest('id')
            ->paginate(config('kidlink.expert.page_size'))->withQueryString();

        return view('parent.interventions', compact('child', 'messages'));
    }
}
