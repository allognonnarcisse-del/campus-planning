<?php

use App\Enums\Role;
use App\Enums\Weekday;
use App\Models\ClosedRoom;
use App\Models\Course;
use App\Models\User;
use Livewire\Livewire;

// User Story 1 : Fermer une salle avec un motif
test('un administrateur peut fermer une salle en indiquant un motif', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)
        ->post(route('admin.rooms.close'), [
            'room' => 'Amphi A',
            'reason' => 'travaux',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('closed_rooms', [
        'room' => 'Amphi A',
        'reason' => 'travaux',
    ]);
});

test('fermer une salle exige un motif valide', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)
        ->post(route('admin.rooms.close'), [
            'room' => 'Amphi A',
            'reason' => '',
        ])
        ->assertSessionHasErrors(['reason']);

    expect(ClosedRoom::count())->toBe(0);
});

test('fermer une salle exige une salle existante', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)
        ->post(route('admin.rooms.close'), [
            'room' => 'Salle Inexistante',
            'reason' => 'travaux',
        ])
        ->assertSessionHasErrors(['room']);

    expect(ClosedRoom::count())->toBe(0);
});

// User Story 2 : Voir la liste des salles fermées
test('un administrateur peut voir la liste des salles fermées et leurs motifs', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);

    ClosedRoom::create(['room' => 'Salle 01', 'reason' => 'inondation']);
    ClosedRoom::create(['room' => 'Amphi C', 'reason' => 'panne électrique']);

    $this->actingAs($admin)
        ->get(route('admin.rooms.closed'))
        ->assertOk()
        ->assertSee('Salle 01')
        ->assertSee('inondation')
        ->assertSee('Amphi C')
        ->assertSee('panne électrique')
        ->assertDontSee('Amphi A');
});

// User Story 3 : Rouvrir une salle et permettre de nouveau la programmation
test('un administrateur peut rouvrir une salle', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    ClosedRoom::create(['room' => 'Amphi B', 'reason' => 'panne']);

    $this->actingAs($admin)
        ->delete(route('admin.rooms.reopen', ['room' => 'Amphi B']))
        ->assertRedirect();

    $this->assertDatabaseMissing('closed_rooms', [
        'room' => 'Amphi B',
    ]);
});

test('un professeur peut de nouveau programmer un cours dans une salle après sa réouverture', function () {
    $admin = User::factory()->create(['role' => Role::Admin]);
    $professor = User::factory()->professor()->create();

    ClosedRoom::create(['room' => 'Amphi B', 'reason' => 'panne']);

    $this->actingAs($admin)
        ->delete(route('admin.rooms.reopen', ['room' => 'Amphi B']));

    $this->actingAs($professor);

    Livewire::test('pages::calendar')
        ->set('title', 'Architecture Logicielle')
        ->set('room', 'Amphi B')
        ->set('dayOfWeek', Weekday::Wednesday->value)
        ->set('startTime', '10:00')
        ->set('endTime', '12:00')
        ->call('saveCourse')
        ->assertHasNoErrors();

    expect(Course::count())->toBe(1);
});

// User Story 4 : Professeur ne peut pas programmer dans une salle fermée
test('un professeur ne peut pas programmer un cours dans une salle fermée', function () {
    $professor = User::factory()->professor()->create();
    ClosedRoom::create(['room' => 'Amphi A', 'reason' => 'travaux']);

    $this->actingAs($professor);

    Livewire::test('pages::calendar')
        ->set('title', 'Architecture Logicielle')
        ->set('room', 'Amphi A')
        ->set('dayOfWeek', Weekday::Monday->value)
        ->set('startTime', '08:00')
        ->set('endTime', '10:00')
        ->call('saveCourse')
        ->assertHasErrors(['room']);

    expect(Course::count())->toBe(0);
});

// User Story 5 : Professeur ne peut pas déplacer un cours vers une salle fermée
test('un professeur ne peut pas déplacer un de ses cours dans une salle fermée', function () {
    $professor = User::factory()->professor()->create();

    $course = Course::factory()->for($professor, 'professor')->create([
        'title' => 'Réseaux',
        'room' => 'Amphi B',
        'day_of_week' => Weekday::Tuesday,
        'starts_at' => '10:00',
        'ends_at' => '12:00',
    ]);

    ClosedRoom::create(['room' => 'Salle 05', 'reason' => 'panne']);

    $this->actingAs($professor);

    Livewire::test('pages::calendar')
        ->call('editCourse', $course->id)
        ->set('room', 'Salle 05')
        ->call('saveCourse')
        ->assertHasErrors(['room']);

    expect($course->refresh()->room)->toBe('Amphi B');
});

// User Story 6 : Permissions (Professeur, Étudiant, Non-admin)
test('un professeur ne peut pas fermer ni rouvrir une salle', function () {
    $professor = User::factory()->professor()->create();
    ClosedRoom::create(['room' => 'Amphi A', 'reason' => 'travaux']);

    $this->actingAs($professor)
        ->post(route('admin.rooms.close'), ['room' => 'Amphi B', 'reason' => 'travaux'])
        ->assertForbidden();

    $this->actingAs($professor)
        ->delete(route('admin.rooms.reopen', ['room' => 'Amphi A']))
        ->assertForbidden();
});

test('un étudiant ne peut pas fermer ni rouvrir une salle', function () {
    $student = User::factory()->student()->create();
    ClosedRoom::create(['room' => 'Amphi A', 'reason' => 'travaux']);

    $this->actingAs($student)
        ->post(route('admin.rooms.close'), ['room' => 'Amphi B', 'reason' => 'travaux'])
        ->assertForbidden();

    $this->actingAs($student)
        ->delete(route('admin.rooms.reopen', ['room' => 'Amphi A']))
        ->assertForbidden();
});

test('un professeur ou un étudiant ne peut pas consulter la page admin des salles fermées', function () {
    $professor = User::factory()->professor()->create();
    $student = User::factory()->student()->create();

    $this->actingAs($professor)
        ->get(route('admin.rooms.closed'))
        ->assertForbidden();

    $this->actingAs($student)
        ->get(route('admin.rooms.closed'))
        ->assertForbidden();
});
