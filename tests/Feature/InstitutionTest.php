<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Institution;
use App\Models\User;
use Database\Seeders\InstitutionSeeder;

class InstitutionTest extends NazoratTestCase
{
    public function test_seeder_imports_the_122_registry_institutions_in_unicode(): void
    {
        $this->seed(InstitutionSeeder::class);

        $this->assertSame(122, Institution::count());
        $this->assertSame(73, Institution::where('type', 'public_medical')->count());
        $this->assertSame(23, Institution::where('type', 'private_medical')->count());
        $this->assertSame(26, Institution::where('type', 'retail_pharmacy')->count());
        // Seven branches of the same pharmacy network are kept apart.
        $this->assertSame(7, Institution::where('network', 'ҶДММ «Суғд Фарм»')->distinct()->count('branch_no'));
        // Legacy font characters were converted.
        $this->assertSame(0, Institution::where('name', '~', '[ЊњЇїЃѓЉљЌќ]')->count());
        // Seeding is idempotent.
        $this->seed(InstitutionSeeder::class);
        $this->assertSame(122, Institution::count());
        // No user accounts are seeded.
        $this->assertSame(0, User::count());
    }

    public function test_supervisor_sees_list_and_can_create(): void
    {
        $inspector = $this->userWithRole(Role::Inspector);

        $this->actingAs($inspector)->get('/institutions')->assertOk();
        $this->actingAs($inspector)->post('/institutions', [
            'name' => 'Беморхонаи нав', 'type' => 'public_medical', 'is_active' => '1',
            'license_number' => '0123', 'license_from' => '2026-01-01', 'license_to' => '2030-01-01',
        ])->assertRedirect();

        $this->assertDatabaseHas('institutions', ['name' => 'Беморхонаи нав', 'license_number' => '0123']);
    }

    public function test_licence_end_cannot_precede_start(): void
    {
        $inspector = $this->userWithRole(Role::Inspector);

        $this->actingAs($inspector)->post('/institutions', [
            'name' => 'X', 'type' => 'public_medical', 'license_from' => '2026-01-01', 'license_to' => '2025-01-01',
        ])->assertSessionHasErrors('license_to');
    }

    public function test_operator_sees_only_own_institution(): void
    {
        $own = $this->institution();
        $other = $this->institution(['name' => 'Дигар']);
        $operator = $this->userWithRole(Role::InstitutionOperator, $own);

        $this->actingAs($operator)->get('/institutions')->assertForbidden();
        $this->actingAs($operator)->get("/institutions/{$own->id}")->assertOk();
        $this->actingAs($operator)->get("/institutions/{$other->id}")->assertForbidden();
        $this->actingAs($operator)->get("/institutions/{$own->id}/edit")->assertForbidden();
    }

    public function test_head_can_update_requisites_but_not_identity_or_licence(): void
    {
        $own = $this->institution();
        $head = $this->userWithRole(Role::InstitutionHead, $own);

        $this->actingAs($head)->put("/institutions/{$own->id}", [
            'address' => 'ш. Хуҷанд, кӯчаи Ленин 1', 'head_name' => 'Раҳимов Р.',
        ])->assertRedirect();
        $this->assertSame('Раҳимов Р.', $own->fresh()->head_name);

        $this->actingAs($head)->put("/institutions/{$own->id}", [
            'name' => 'Номи дигар', 'license_number' => '999',
        ])->assertSessionHasErrors(['name', 'license_number']);
        $this->assertSame('ҶДММ «Санҷишӣ»', $own->fresh()->name);
    }

    public function test_only_super_admin_can_delete(): void
    {
        $institution = $this->institution();

        $this->actingAs($this->userWithRole(Role::Inspector))
            ->delete("/institutions/{$institution->id}")->assertForbidden();
        $this->actingAs($this->userWithRole(Role::SuperAdmin))
            ->delete("/institutions/{$institution->id}")->assertRedirect('/institutions');
        $this->assertSoftDeleted($institution);
    }

    public function test_changes_are_written_to_the_audit_log(): void
    {
        $inspector = $this->userWithRole(Role::Inspector);
        $institution = $this->institution();

        $this->actingAs($inspector)->put("/institutions/{$institution->id}", [
            'name' => $institution->name, 'type' => 'retail_pharmacy', 'license_number' => 'L-1',
        ]);

        $this->assertDatabaseHas('activity_log', [
            'subject_id' => $institution->id, 'description' => 'updated', 'causer_id' => $inspector->id,
        ]);
        $this->actingAs($inspector)->get('/audit')->assertOk()->assertSee('L-1');
    }
}
