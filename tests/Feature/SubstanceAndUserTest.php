<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Substance;
use App\Models\User;

class SubstanceAndUserTest extends NazoratTestCase
{
    private array $morphine = [
        'name' => 'Морфин', 'inn' => 'Morphine', 'category' => 'narcotic', 'dosage_form' => 'маҳлул дар ампула',
        'strength' => '1% 1 мл', 'unit' => 'ампула', 'pure_per_unit' => '10', 'pure_unit' => 'мг', 'is_active' => '1',
    ];

    public function test_inspector_manages_catalogue_and_duplicates_are_rejected(): void
    {
        $inspector = $this->userWithRole(Role::Inspector);

        $this->actingAs($inspector)->post('/substances', $this->morphine)->assertRedirect('/substances');
        $this->assertSame(1, Substance::count());

        $this->actingAs($inspector)->post('/substances', $this->morphine)->assertSessionHasErrors('name');
        $this->actingAs($inspector)->get('/substances')->assertOk()->assertSee('Морфин');
    }

    public function test_institution_users_can_view_but_not_edit_catalogue(): void
    {
        $operator = $this->userWithRole(Role::InstitutionOperator, $this->institution());

        $this->actingAs($operator)->get('/substances')->assertOk();
        $this->actingAs($operator)->post('/substances', $this->morphine)->assertForbidden();
    }

    public function test_only_super_admin_manages_users(): void
    {
        $this->actingAs($this->userWithRole(Role::Inspector))->get('/users')->assertForbidden();

        $admin = $this->userWithRole(Role::SuperAdmin);
        $institution = $this->institution();

        $payload = [
            'name' => 'Оператор', 'email' => 'op@example.test', 'role' => 'institution_operator',
            'password' => 'StrongPass1234', 'password_confirmation' => 'StrongPass1234', 'is_active' => '1',
        ];
        $this->actingAs($admin)->post('/users', $payload)->assertSessionHasErrors('institution_id');

        $this->actingAs($admin)->post('/users', $payload + ['institution_id' => $institution->id])->assertRedirect('/users');
        $created = User::where('email', 'op@example.test')->first();
        $this->assertTrue($created->hasRole('institution_operator'));
        $this->assertSame($institution->id, $created->institution_id);
    }

    public function test_admin_cannot_deactivate_or_demote_themselves(): void
    {
        $admin = $this->userWithRole(Role::SuperAdmin);

        $this->actingAs($admin)->put("/users/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'inspector', 'is_active' => '0',
        ])->assertRedirect();

        $admin->refresh();
        $this->assertTrue($admin->is_active);
        $this->assertTrue($admin->hasRole('super_admin'));
    }
}
