@extends('layouts.app')

@section('title', 'Students')

@section('content')
    <h1>Students</h1>

    @include('partials.errors')

    @can('access-admin')
        <a href="{{ route('students.create') }}">Create Student</a>
    @endcan

    <br><br>

    <div
        id="student-list"
        data-index-url="{{ route('students.index') }}"
        data-can-manage="{{ auth()->user()->isAdmin() ? 'true' : 'false' }}"
        data-show-url-template="{{ route('students.show', ['student' => 'STUDENT_ID_PLACEHOLDER']) }}"
        data-edit-url-template="{{ route('students.edit', ['student' => 'STUDENT_ID_PLACEHOLDER']) }}"
        data-delete-confirmation-url-template="{{ route('students.delete-confirmation', ['student' => 'STUDENT_ID_PLACEHOLDER']) }}"
    >
        <label for="student-search">Search students</label>
        <input id="student-search" type="search" placeholder="Search by name, email, or phone">

    <table border="1" cellpadding="10">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($students as $student)
                <tr data-student-id="{{ $student->id }}">
                    <td>{{ $student->id }}</td>
                    <td>{{ $student->name }}</td>
                    <td>{{ $student->email }}</td>
                    <td>{{ $student->phone }}</td>
                    <td>
                        <a href="{{ route('students.show', $student->id) }}">View</a>
                        @can('access-admin')
                            <a href="{{ route('students.edit', $student->id) }}">Edit</a>
                            <button
                                type="button"
                                data-open-delete
                                data-student-id="{{ $student->id }}"
                                data-confirmation-url="{{ route('students.delete-confirmation', $student) }}"
                            >Delete</button>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">No students found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    <dialog id="student-delete-modal" aria-labelledby="student-delete-title">
        <div class="modal-header">
            <h2 id="student-delete-title">Confirm deletion</h2>
            <button type="button" data-modal-close aria-label="Close">×</button>
        </div>
        <div class="modal-body"></div>
    </dialog>
@endsection

@push('scripts')
    <script src="{{ asset('js/students.js') }}" defer></script>
@endpush

