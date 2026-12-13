<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseRequest;
use App\Http\Requests\UpdateCourseRequest;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(): View
    {
        return view('course.list', [
            'courses' => Course::all(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if ($redirect = $this->authorizationRedirect()) {
            return $redirect;
        }

        return view('course.create');
    }

    public function store(StoreCourseRequest $request): RedirectResponse
    {
        if ($redirect = $this->authorizationRedirect()) {
            return $redirect;
        }

        $course = Course::create($request->validated());

        return redirect()
            ->route('courses.index')
            ->with('success', "Course {$course->name} created successfully!");
    }

    public function show(Course $course): View
    {
        return view('course.detail', [
            'course' => $course,
        ]);
    }

    public function deleteConfirmation(Course $course): View
    {
        Gate::authorize('manage-course');

        return view('course.partials.delete-confirmation', compact('course'));
    }

    public function edit(Course $course): View|RedirectResponse
    {
        if ($redirect = $this->authorizationRedirect()) {
            return $redirect;
        }

        return view('course.edit', [
            'course' => $course,
        ]);
    }

    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        if ($redirect = $this->authorizationRedirect()) {
            return $redirect;
        }

        $course->update($request->validated());

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Course updated successfully!');
    }

    public function destroy(Request $request, Course $course): RedirectResponse|Response
    {
        if ($request->ajax()) {
            Gate::authorize('manage-course');
        } elseif ($redirect = $this->authorizationRedirect()) {
            return $redirect;
        }

        $course->delete();

        if ($request->ajax()) {
            return response()->noContent();
        }

        return redirect()
            ->route('courses.index')
            ->with('success', 'Course deleted successfully!');
    }

    private function authorizationRedirect(): ?RedirectResponse
    {
        $authorization = Gate::inspect('manage-course');

        if ($authorization->denied()) {
            return redirect()
                ->route('courses.index')
                ->with('error', $authorization->message());
        }

        return null;
    }
}
