<?php

namespace Tests\Feature;

use App\Models\Department;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class DepartmentFeeTest extends TestCase
{
    use RefreshDatabase, CreatesClinicData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_can_create_a_department_with_a_fee(): void
    {
        $this->actingAs($this->makeStaff('admin'))->post('/departments', [
            'name' => 'Oncology', 'description' => 'x', 'consultation_fee' => 120000,
        ])->assertSessionDoesntHaveErrors();

        $this->assertEquals(120000, (float) Department::where('name', 'Oncology')->firstOrFail()->consultation_fee);
    }

    public function test_fee_must_be_valid_and_names_must_be_unique(): void
    {
        $admin = $this->makeStaff('admin');
        $existing = $this->makeDepartment();

        $this->actingAs($admin)->post('/departments', ['name' => 'X', 'consultation_fee' => -5])
            ->assertSessionHasErrors('consultation_fee');
        $this->actingAs($admin)->post('/departments', ['name' => $existing->name, 'consultation_fee' => 1000])
            ->assertSessionHasErrors('name');
    }

    public function test_non_admin_cannot_manage_departments(): void
    {
        $this->actingAs($this->makeStaff('receptionist'))
            ->post('/departments', ['name' => 'X', 'consultation_fee' => 1000])->assertForbidden();
    }
}