<form id="delete-confirmation" method="POST" action="{{ route('students.destroy', $student) }}">
    @csrf
    @method('DELETE')

    <p>Are you sure you want to delete this student?</p>
    <div><strong>Student:</strong> {{ $student->name }}</div>
    <p>This action cannot be undone.</p>
    <p class="delete-error" role="alert" hidden></p>

    <div class="actions">
        <button type="submit">Yes, Delete</button>
        <button type="button" data-modal-close>Cancel</button>
    </div>
</form>
