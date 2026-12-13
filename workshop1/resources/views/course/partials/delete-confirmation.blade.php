<form
    id="course-delete-confirmation"
    method="POST"
    action="{{ route('courses.destroy', $course) }}"
    data-course-id="{{ $course->id }}"
>
    @csrf
    @method('DELETE')

    <p>Are you sure you want to delete this course?</p>
    <div><strong>Course:</strong> {{ $course->name }}</div>
    <p>This action cannot be undone.</p>
    <p class="delete-error" role="alert" hidden></p>

    <div class="actions">
        <button type="submit">Yes, Delete</button>
        <button type="button" data-modal-close>Cancel</button>
    </div>
</form>
