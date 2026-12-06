<?php

test('the home page redirects to the student list', function () {
    $this->get('/')
        ->assertRedirect(route('students.index'));
});
