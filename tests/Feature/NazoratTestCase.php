<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Institution;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class NazoratTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    protected function userWithRole(Role $role, ?Institution $institution = null, array $attrs = []): User
    {
        $user = User::factory()->create(['institution_id' => $institution?->id] + $attrs);
        $user->assignRole($role->value);

        return $user;
    }

    protected function institution(array $attrs = []): Institution
    {
        return Institution::create($attrs + ['name' => 'ҶДММ «Санҷишӣ»', 'type' => 'retail_pharmacy']);
    }
}
