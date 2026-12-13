@extends('layouts.app')

@section('title', 'Courses')

@section('content')
    <h1>Courses</h1>

    @include('partials.errors')

    @can('manage-course')
        <a href="{{ route('courses.create') }}">Create Course</a>
    @endcan

    <div id="course-list">
    <table border="1" cellpadding="10">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Duration (weeks)</th>
                <th>Fee</th>
                <th>Difficulty</th>
                <th>Active</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($courses as $course)
                <tr data-course-id="{{ $course->id }}">
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->duration }}</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    <td>
                        <a href="{{ route('courses.show', $course->id) }}">View</a>
                        @can('manage-course')
                            <a href="{{ route('courses.edit', $course->id) }}">Edit</a>
                            <button
                                type="button"
                                data-open-delete
                                data-course-id="{{ $course->id }}"
                                data-confirmation-url="{{ route('courses.delete-confirmation', $course) }}"
                            >Delete</button>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No courses found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    <dialog id="course-delete-modal" aria-labelledby="course-delete-title">
        <div class="modal-header">
            <h2 id="course-delete-title">Confirm deletion</h2>
            <button type="button" data-modal-close aria-label="Close">×</button>
        </div>
        <div class="modal-body"></div>
    </dialog>
@endsection

@push('scripts')
    <script src="{{ asset('js/courses.js') }}" defer></script>
@endpush
