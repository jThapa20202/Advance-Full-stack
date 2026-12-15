<?php

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function validCourseAttributes(): array
{
    return [
        'name' => 'Laravel Fundamentals',
        'description' => 'An introductory course',
        'duration' => 6,
        'fee' => 125.00,
        'difficulty' => 'Easy',
        'is_active' => 1,
    ];
}

test('registration creates a hashed regular user and ignores submitted role', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'New User',
        'email' => 'new@example.com',
        'password' => 'StrongPass123',
        'password_confirmation' => 'StrongPass123',
        'role' => 'admin',
    ]);

    $user = User::where('email', 'new@example.com')->firstOrFail();

    $response->assertRedirect(route('courses.index'))
        ->assertSessionHas('success', 'Registered successfully.');
    $this->assertAuthenticatedAs($user);
    expect($user->role)->toBe('user')
        ->and(Hash::check('StrongPass123', $user->password))->toBeTrue();
});

test('registration rejects invalid, duplicate, or mismatched account details', function () {
    User::factory()->create(['email' => 'existing@example.com']);

    $this->post(route('register.store'), [
        'name' => '',
        'email' => 'not-an-email',
        'password' => 'StrongPass123',
        'password_confirmation' => 'DifferentPass123',
    ])->assertSessionHasErrors(['name', 'email', 'password']);

    $this->post(route('register.store'), [
        'name' => 'Duplicate User',
        'email' => 'existing@example.com',
        'password' => 'StrongPass123',
        'password_confirmation' => 'StrongPass123',
    ])->assertSessionHasErrors(['email']);
});

test('login authenticates valid credentials and rejects invalid credentials generically', function () {
    $user = User::factory()->create([
        'email' => 'member@example.com',
        'password' => Hash::make('StrongPass123'),
    ]);

    $this->get(route('login'));
    $sessionId = session()->getId();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'StrongPass123',
    ])->assertRedirect(route('courses.index'))
        ->assertSessionHas('success', 'Logged in successfully.');

    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($sessionId);
    auth()->logout();

    $this->post(route('login.store'), [
        'email' => 'unknown@example.com',
        'password' => 'WrongPass123',
    ])->assertSessionHasErrors([
        'email' => 'The provided credentials do not match our records.',
    ]);
});

test('course and student routes require authentication and logout clears access', function () {
    $this->get(route('courses.index'))->assertRedirect(route('login'));
    $this->get(route('students.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Logged out successfully.');

    $this->assertGuest();
    $this->get(route('courses.index'))->assertRedirect(route('login'));
});

test('navbar shows the authenticated users name and role', function () {
    $user = User::factory()->create([
        'name' => 'Workshop Member',
        'role' => 'user',
    ]);

    $this->actingAs($user)
        ->get(route('courses.index'))
        ->assertOk()
        ->assertSeeText('Signed in as')
        ->assertSeeText('Workshop Member')
        ->assertSeeText('User');

    $admin = User::factory()->create([
        'name' => 'Workshop Admin',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('courses.index'))
        ->assertOk()
        ->assertSeeText('Workshop Admin')
        ->assertSeeText('Admin');
});

test('users create owned courses and cannot access another users courses', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($owner)
        ->post(route('courses.store'), validCourseAttributes() + ['user_id' => $otherUser->id])
        ->assertRedirect(route('courses.index'));

    $course = Course::firstOrFail();
    expect($course->user_id)->toBe($owner->id);

    $this->actingAs($otherUser)
        ->get(route('courses.index'))
        ->assertDontSee("<td>{$course->name}</td>", false);

    $this->get(route('courses.show', $course))->assertForbidden();
    $this->get(route('courses.edit', $course))->assertForbidden();
    $this->put(route('courses.update', $course), validCourseAttributes())->assertForbidden();
    $this->delete(route('courses.destroy', $course))->assertForbidden();
});

test('administrators manage other users courses and students are shared', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);
    $course = $owner->courses()->create(validCourseAttributes());
    $student = Student::create([
        'name' => 'Shared Student',
        'email' => 'student@example.com',
        'phone' => '555-0100',
    ]);

    $this->actingAs($admin)
        ->get(route('courses.index'))
        ->assertOk()
        ->assertSee($course->name);

    $this->get(route('courses.show', $course))->assertOk();
    $this->get(route('courses.edit', $course))->assertOk();

    $this->put(route('courses.update', $course), array_merge(validCourseAttributes(), [
        'name' => 'Updated by Admin',
    ]))->assertRedirect(route('courses.show', $course));

    $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Updated by Admin']);
    $this->delete(route('courses.destroy', $course))->assertRedirect(route('courses.index'));
    $this->assertDatabaseMissing('courses', ['id' => $course->id]);

    $this->actingAs(User::factory()->create())
        ->get(route('students.index'))
        ->assertOk()
        ->assertSee('student-table-body', false);

    $this->getJson(route('students.data'))
        ->assertOk()
        ->assertJsonFragment(['name' => $student->name]);
});

test('course search respects course ownership and supports administrators', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownedCourse = $owner->courses()->create(validCourseAttributes());
    $otherCourse = $otherUser->courses()->create(array_merge(validCourseAttributes(), [
        'name' => 'Advanced Laravel',
    ]));

    $ownedResponse = $this->actingAs($owner)
        ->getJson(route('courses.search', ['search' => 'Laravel']))
        ->assertOk();

    $ownedNames = collect($ownedResponse->json())->pluck('name')->all();
    expect($ownedNames)->toContain($ownedCourse->name);
    expect($ownedNames)->not->toContain($otherCourse->name);

    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->getJson(route('courses.search', ['search' => 'Laravel']))
        ->assertOk()
        ->assertJsonFragment(['name' => $ownedCourse->name])
        ->assertJsonFragment(['name' => $otherCourse->name]);
});

test('student index uses fetched data and data endpoint searches and paginates', function () {
    $user = User::factory()->create();

    for ($index = 1; $index <= 12; $index++) {
        Student::create([
            'name' => "Student {$index}",
            'email' => "student{$index}@example.com",
            'phone' => "555-01{$index}",
        ]);
    }

    Student::create([
        'name' => 'John Search',
        'email' => 'john@example.com',
        'phone' => '555-9999',
    ]);

    $this->actingAs($user)
        ->get(route('students.index'))
        ->assertOk()
        ->assertSee('student-table-body', false)
        ->assertDontSee('John Search');

    $this->getJson(route('students.data', ['page' => 1]))
        ->assertOk()
        ->assertJsonPath('current_page', 1)
        ->assertJsonPath('last_page', 2)
        ->assertJsonCount(10, 'students');

    $this->getJson(route('students.data', ['search' => 'john', 'page' => 1]))
        ->assertOk()
        ->assertJsonCount(1, 'students')
        ->assertJsonFragment(['name' => 'John Search'])
        ->assertJsonPath('last_page', 1);
});
