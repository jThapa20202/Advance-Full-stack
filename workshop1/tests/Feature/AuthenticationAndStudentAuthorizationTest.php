<?php

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('users can register with the default user role and hashed password', function () {
    $response = $this->post(route('register'), [
        'name' => 'Taylor User',
        'email' => 'taylor@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'admin',
    ]);

    $response->assertRedirect(route('students.index'));
    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', [
        'email' => 'taylor@example.com',
        'role' => 'user',
    ]);
    expect(Hash::check('password123', User::where('email', 'taylor@example.com')->value('password')))->toBeTrue();
});

test('users can log in with remember me and log out', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password123',
        'remember' => '1',
    ])->assertRedirect(route('students.index'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->remember_token)->not->toBeNull();

    $this->post(route('logout'))
        ->assertRedirect(route('login'));
    $this->assertGuest();
});

test('regular users can view all students but only admins can manage them', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownStudent = $owner->students()->create([
        'name' => 'Own Student',
        'email' => 'own@example.com',
        'phone' => '1234567890',
    ]);
    $otherStudent = $otherUser->students()->create([
        'name' => 'Other Student',
        'email' => 'other@example.com',
        'phone' => '1234567890',
    ]);

    $this->actingAs($owner)
        ->get(route('students.index'))
        ->assertOk()
        ->assertSee($ownStudent->name)
        ->assertSee($otherStudent->name);

    $this->actingAs($owner)
        ->get(route('students.show', $otherStudent))
        ->assertOk()
        ->assertSee($otherStudent->name);

    $this->actingAs($owner)
        ->get(route('students.create'))
        ->assertRedirect(route('students.index'))
        ->assertSessionHas('error', 'Only administrators can manage students.');

    $this->actingAs($owner)
        ->post(route('students.store'), [
            'name' => 'Unauthorized Student',
            'email' => 'unauthorized@example.com',
            'phone' => '1234567890',
            'user_id' => $otherUser->id,
        ])
        ->assertRedirect(route('students.index'))
        ->assertSessionHas('error', 'Only administrators can manage students.');

    $this->assertDatabaseMissing('students', ['email' => 'unauthorized@example.com']);

    $this->actingAs($owner)
        ->get(route('students.edit', $otherStudent))
        ->assertRedirect(route('students.index'))
        ->assertSessionHas('error', 'Only administrators can manage students.');

    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    $this->actingAs($admin)
        ->get(route('students.index'))
        ->assertOk()
        ->assertSee($ownStudent->name)
        ->assertSee($otherStudent->name);

    $this->actingAs($admin)
        ->put(route('students.update', $otherStudent), [
            'name' => 'Updated Student',
            'email' => 'other@example.com',
            'phone' => '1234567890',
        ])
        ->assertRedirect(route('students.show', $otherStudent));

    $this->assertDatabaseHas('students', [
        'id' => $otherStudent->id,
        'name' => 'Updated Student',
    ]);

    $this->actingAs($admin)
        ->delete(route('students.destroy', $otherStudent))
        ->assertRedirect(route('students.index'));

    $this->assertDatabaseMissing('students', ['id' => $otherStudent->id]);
});

test('guests are redirected to login and regular users cannot manage courses', function () {
    $this->get('/')
        ->assertRedirect(route('students.index'));

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Remember me');

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Confirm Password');

    $this->get(route('students.index'))
        ->assertRedirect(route('login'));

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('courses.index'))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('courses.create'))
        ->assertRedirect(route('courses.index'))
        ->assertSessionHas('error', 'Only administrators can manage courses.');

    $this->actingAs($user)
        ->post(route('courses.store'), [
            'name' => 'Unauthorized Course',
            'duration' => 4,
            'fee' => 100,
            'difficulty' => 'Easy',
            'is_active' => true,
        ])
        ->assertRedirect(route('courses.index'));

    $this->assertDatabaseMissing('courses', ['name' => 'Unauthorized Course']);
});

test('students can search asynchronously by name email or phone', function () {
    $user = User::factory()->create();
    $matchingStudent = Student::create([
        'name' => 'Ariana Student',
        'email' => 'ariana@example.com',
        'phone' => '5551234567',
    ]);
    Student::create([
        'name' => 'Taylor Student',
        'email' => 'taylor@example.com',
        'phone' => '5559876543',
    ]);

    $this->actingAs($user)
        ->withHeaders([
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ])
        ->get(route('students.index', ['search' => 'ariana@example.com']))
        ->assertOk()
        ->assertExactJson([[
            'id' => $matchingStudent->id,
            'name' => 'Ariana Student',
            'email' => 'ariana@example.com',
            'phone' => '5551234567',
        ]]);
});

test('admins can fetch delete confirmation and delete asynchronously', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();
    $student = Student::create([
        'name' => 'Delete Me',
        'email' => 'delete-me@example.com',
        'phone' => '5551234567',
    ]);

    $this->actingAs($admin)
        ->get(route('students.delete-confirmation', $student))
        ->assertOk()
        ->assertSee('Are you sure you want to delete this student?')
        ->assertSee($student->name);

    $this->actingAs(User::factory()->create())
        ->get(route('students.delete-confirmation', $student))
        ->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->withHeaders([
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ])
        ->delete(route('students.destroy', $student))
        ->assertForbidden();
    $this->assertDatabaseHas('students', ['id' => $student->id]);

    $this->actingAs($admin)
        ->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->delete(route('students.destroy', $student))
        ->assertNoContent();

    $this->assertDatabaseMissing('students', ['id' => $student->id]);
});

test('admins can confirm course deletion and delete asynchronously', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();
    $course = Course::create([
        'name' => 'Course to Delete',
        'duration' => 4,
        'fee' => 100,
        'difficulty' => 'Easy',
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('courses.index'))
        ->assertOk()
        ->assertSee('data-open-delete', false)
        ->assertSee('js/courses.js');

    $this->actingAs($admin)
        ->get(route('courses.delete-confirmation', $course))
        ->assertOk()
        ->assertSee('Are you sure you want to delete this course?')
        ->assertSee($course->name);

    $user = User::factory()->create();
    $this->actingAs($user)
        ->get(route('courses.delete-confirmation', $course))
        ->assertForbidden();

    $this->actingAs($user)
        ->withHeaders([
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ])
        ->delete(route('courses.destroy', $course))
        ->assertForbidden();
    $this->assertDatabaseHas('courses', ['id' => $course->id]);

    $this->actingAs($admin)
        ->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->delete(route('courses.destroy', $course))
        ->assertNoContent();

    $this->assertDatabaseMissing('courses', ['id' => $course->id]);
});
