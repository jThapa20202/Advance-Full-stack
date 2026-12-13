<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Student::query();
        $search = trim((string) $request->input('search', ''));

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $students = $query->latest()->get(['id', 'name', 'email', 'phone']);

        if ($request->ajax()) {
            return response()->json($students);
        }

        return view('student.list', compact('students'));
    }

    public function deleteConfirmation(Student $student): View
    {
        Gate::authorize('manage-student', $student);

        return view('student.partials.delete-confirmation', compact('student'));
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

    public function destroy(Request $request, Student $student): RedirectResponse|Response
    {
        if ($request->ajax()) {
            Gate::authorize('manage-student', $student);
        } elseif ($redirect = $this->authorizationRedirect($student)) {
            return $redirect;
        }

        $student->delete();

        if ($request->ajax()) {
            return response()->noContent();
        }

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
