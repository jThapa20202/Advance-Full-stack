<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(): View
    {
        return view('student.list', [
            'students' => Student::latest()->get(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if ($redirect = $this->adminAuthorizationRedirect()) {
            return $redirect;
        }

        return view('student.create');
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        if ($redirect = $this->adminAuthorizationRedirect()) {
            return $redirect;
        }

        $student = $request->user()->students()->create($request->validated());

        return redirect()
            ->route('students.index')
            ->with('success', "Student {$student->name} created successfully!");
    }

    public function show(Student $student): View
    {
        return view('student.detail', [
            'student' => $student,
        ]);
    }

    public function edit(Student $student): View|RedirectResponse
    {
        if ($redirect = $this->authorizationRedirect($student)) {
            return $redirect;
        }

        return view('student.edit', [
            'student' => $student,
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        if ($redirect = $this->authorizationRedirect($student)) {
            return $redirect;
        }

        $student->update($request->validated());

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Student updated successfully!');
    }

    public function destroy(Student $student): RedirectResponse
    {
        if ($redirect = $this->authorizationRedirect($student)) {
            return $redirect;
        }

        $student->delete();

        return redirect()
            ->route('students.index')
            ->with('success', 'Student deleted successfully!');
    }

    private function authorizationRedirect(Student $student): ?RedirectResponse
    {
        $authorization = Gate::inspect('manage-student', $student);

        if ($authorization->denied()) {
            return redirect()
                ->route('students.index')
                ->with('error', $authorization->message());
        }

        return null;
    }

    private function adminAuthorizationRedirect(): ?RedirectResponse
    {
        $authorization = Gate::inspect('access-admin');

        if ($authorization->denied()) {
            return redirect()
                ->route('students.index')
                ->with('error', 'Only administrators can manage students.');
        }

        return null;
    }
}
