<?php

use App\Filament\SuperAdmin\Resources\Schools\Pages\CreateSchool;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel('super-admin');
});

it('renders the create school page', function () {
    $user = User::factory()->create(['role' => 'super_admin']);

    $this->actingAs($user, 'super_admin')
        ->get('/super-admin/schools/create')
        ->assertOk();
});

it('creates a school', function () {
    $user = User::factory()->create(['role' => 'super_admin']);

    $this->actingAs($user, 'super_admin');

    Livewire::test(CreateSchool::class)
        ->fillForm([
            'name' => 'Test School',
            'email' => 'school@example.com',
            'phone' => '9800000000',
            'address' => 'Kathmandu',
            'city' => 'Kathmandu',
            'district' => 'Kathmandu',
            'province' => 'Bagmati',
            'country' => 'Nepal',
            'principal_name' => 'Test Principal',
            'established_at' => '2020-01-01',
            'description' => 'A test school.',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('schools', [
        'name' => 'Test School',
        'city' => 'Kathmandu',
        'principal_name' => 'Test Principal',
    ]);

    $this->assertDatabaseHas('users', [
        'email' => 'school@example.com',
        'role' => 'school_admin',
    ]);
});

it('does not fail when the school email already belongs to a user', function () {
    $user = User::factory()->create([
        'role' => 'super_admin',
        'email' => 'existing@example.com',
    ]);

    $this->actingAs($user, 'super_admin');

    Livewire::test(CreateSchool::class)
        ->fillForm([
            'name' => 'Second School',
            'email' => 'existing@example.com',
            'phone' => '9800000001',
            'address' => 'Pokhara',
            'description' => 'Another test school.',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('schools', [
        'name' => 'Second School',
    ]);
});
