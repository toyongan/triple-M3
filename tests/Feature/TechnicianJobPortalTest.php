<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\JobPart;
use App\Models\ServiceJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TechnicianJobPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_technician_sign_in_opens_their_assigned_jobs(): void
    {
        $technician = User::factory()->create([
            'role' => 'technician',
            'password' => Hash::make('technician-pass'),
        ]);

        $response = $this->post(route('login'), [
            'email' => $technician->email,
            'password' => 'technician-pass',
        ]);

        $response->assertRedirect(route('technician.jobs'));
        $this->get(route('technician.jobs'))->assertOk()->assertSee('My assigned jobs');
    }

    public function test_technician_sign_in_uses_the_shared_login_page(): void
    {
        $technician = User::factory()->create([
            'role' => 'technician',
            'password' => Hash::make('technician-pass'),
        ]);

        $this->get(route('technician.login'))
            ->assertRedirect(route('login'));

        $this->post(route('login'), [
            'email' => $technician->email,
            'password' => 'technician-pass',
        ])->assertRedirect(route('technician.jobs'));

        $this->assertAuthenticatedAs($technician);
    }

    public function test_one_login_page_has_no_account_role_selection(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in')
            ->assertDontSee('account-types')
            ->assertDontSee('account_type');
    }

    public function test_management_can_sign_in_with_credentials_on_the_shared_login_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('admin-pass'),
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in')
            ->assertSee(route('login'), false);

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'admin-pass',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_technician_can_update_their_own_availability(): void
    {
        $technician = User::factory()->create([
            'role' => 'technician',
            'availability_status' => 'available',
        ]);

        $this->actingAs($technician)
            ->get(route('technician.jobs'))
            ->assertOk()
            ->assertSee('Your availability')
            ->assertSee('Unavailable technicians cannot receive new job assignments.');

        $this->patch(route('technician.availability'), [
            'availability_status' => 'unavailable',
        ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Your availability has been updated.');

        $this->assertDatabaseHas('users', [
            'id' => $technician->id,
            'availability_status' => 'unavailable',
        ]);
    }

    public function test_invalid_technician_availability_is_rejected(): void
    {
        $technician = User::factory()->create(['role' => 'technician']);

        $this->actingAs($technician)
            ->patch(route('technician.availability'), ['availability_status' => 'busy'])
            ->assertSessionHasErrors('availability_status');
    }

    public function test_credentials_determine_role_even_when_using_a_legacy_technician_sign_in_url(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'password' => Hash::make('admin-pass'),
        ]);

        $this->post(route('technician.login.store'), [
                'email' => $admin->email,
                'password' => 'admin-pass',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_technician_sees_only_assigned_jobs_and_can_complete_them(): void
    {
        $technician = User::factory()->create(['role' => 'technician']);
        $otherTechnician = User::factory()->create(['role' => 'technician']);
        $customer = $this->createCustomer();
        $job = $this->createJob($customer, $technician, 'OWN-JOB-001');
        $otherJob = $this->createJob($customer, $otherTechnician, 'OTHER-JOB-001');

        $this->actingAs($technician)
            ->get(route('technician.jobs'))
            ->assertOk()
            ->assertSee($job->job_number)
            ->assertDontSee($otherJob->job_number);

        $this->patch(route('technician.jobs.complete', $job))
            ->assertRedirect()
            ->assertSessionHas('success', 'Job marked complete.');

        $this->assertDatabaseHas('service_jobs', ['id' => $job->id, 'status' => 'Completed']);
        $this->assertDatabaseHas('invoices', ['service_job_id' => $job->id]);
        $this->assertDatabaseHas('commissions', [
            'service_job_id' => $job->id,
            'technician_id' => $technician->id,
        ]);
        $this->assertDatabaseHas('service_jobs', ['id' => $otherJob->id, 'status' => 'In Progress']);
    }

    public function test_technician_can_start_an_assigned_job_and_only_the_assignee_can_change_its_status(): void
    {
        $technician = User::factory()->create(['role' => 'technician']);
        $otherTechnician = User::factory()->create(['role' => 'technician']);
        $job = $this->createJob($this->createCustomer(), $technician, 'OWN-JOB-START');
        $job->update(['status' => 'Pending']);

        $this->actingAs($technician)
            ->patch(route('technician.jobs.status', $job), ['status' => 'In Progress'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Job started.');

        $this->assertDatabaseHas('service_jobs', ['id' => $job->id, 'status' => 'In Progress']);

        $this->actingAs($otherTechnician)
            ->patch(route('technician.jobs.status', $job), ['status' => 'Completed'])
            ->assertForbidden();
    }

    public function test_parts_used_are_deducted_once_when_the_technician_completes_a_job(): void
    {
        $technician = User::factory()->create(['role' => 'technician']);
        $job = $this->createJob($this->createCustomer(), $technician, 'OWN-JOB-PARTS');
        $item = InventoryItem::create([
            'sku' => 'PARTS-001',
            'name' => 'Air filter',
            'category' => 'Electronic',
            'stock' => 5,
            'reorder_level' => 1,
            'unit_price' => 100,
        ]);
        $this->actingAs($technician)
            ->get(route('technician.jobs'))
            ->assertOk()
            ->assertSee('Inventory items to consume')
            ->assertSee('Select an inventory item')
            ->assertSee('Air filter (5 in stock)');

        $this
            ->post(route('technician.jobs.parts.store', $job), [
                'inventory_item_id' => $item->id,
                'quantity' => 2,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'stock' => 5]);

        $this
            ->patch(route('technician.jobs.status', $job), ['status' => 'Completed'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Job marked complete.');

        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'stock' => 3]);

        $this->patch(route('technician.jobs.complete', $job))->assertRedirect();

        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'stock' => 3]);
    }

    public function test_job_completion_is_rejected_when_parts_used_exceed_available_stock(): void
    {
        $technician = User::factory()->create(['role' => 'technician']);
        $job = $this->createJob($this->createCustomer(), $technician, 'OWN-JOB-LOW-STOCK');
        $item = InventoryItem::create([
            'sku' => 'PARTS-LOW-001',
            'name' => 'Air filter',
            'category' => 'Electronic',
            'stock' => 1,
            'reorder_level' => 1,
            'unit_price' => 100,
        ]);
        JobPart::create([
            'service_job_id' => $job->id,
            'inventory_item_id' => $item->id,
            'quantity' => 2,
            'unit_price' => $item->unit_price,
        ]);

        $this->actingAs($technician)
            ->patch(route('technician.jobs.status', $job), ['status' => 'Completed'])
            ->assertSessionHasErrors('inventory');

        $this->assertDatabaseHas('service_jobs', ['id' => $job->id, 'status' => 'In Progress']);
        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'stock' => 1]);
        $this->assertDatabaseMissing('invoices', ['service_job_id' => $job->id]);
    }

    public function test_technician_cannot_complete_a_job_assigned_to_someone_else(): void
    {
        $technician = User::factory()->create(['role' => 'technician']);
        $otherTechnician = User::factory()->create(['role' => 'technician']);
        $job = $this->createJob($this->createCustomer(), $otherTechnician, 'OTHER-JOB-002');

        $this->actingAs($technician)
            ->patch(route('technician.jobs.complete', $job))
            ->assertForbidden();

        $this->assertDatabaseHas('service_jobs', ['id' => $job->id, 'status' => 'In Progress']);
        $this->assertDatabaseMissing('invoices', ['service_job_id' => $job->id]);
    }

    public function test_non_technicians_cannot_access_the_technician_jobs_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('technician.jobs'))
            ->assertRedirect(route('home'));
    }

    private function createCustomer(): Customer
    {
        return Customer::create([
            'name' => 'Portal Customer',
            'phone' => '09123456789',
            'address' => 'Test address',
            'type' => 'Residential',
        ]);
    }

    private function createJob(Customer $customer, User $technician, string $jobNumber): ServiceJob
    {
        return ServiceJob::create([
            'job_number' => $jobNumber,
            'customer_id' => $customer->id,
            'technician_id' => $technician->id,
            'service_type' => 'Inspection',
            'scheduled_at' => now()->addDay(),
            'duration_minutes' => ServiceJob::SLOT_DURATION_MINUTES,
            'status' => 'In Progress',
            'priority' => 'Normal',
            'notes' => 'Check the equipment.',
            'labor_cost' => 1000,
        ]);
    }
}
