<?php

use App\Enums\TeamRole;
use App\Events\WorkOrderCreated;
use App\Events\WorkOrderStatusChanged;
use App\Jobs\GeneratePreventiveWorkOrder;
use App\Models\Asset;
use App\Models\InventoryItem;
use App\Models\MaintenancePlan;
use App\Models\Team;
use App\Models\User;
use App\Models\WorkOrder;
use App\Notifications\MaintenanceDueNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function nexusOpsWorkspace(string $name = 'Operaciones'): array
{
    $owner = User::factory()->create(['email_verified_at' => now()]);
    $team = Team::create(['name' => $name, 'is_personal' => false]);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    return compact('owner', 'team');
}

function nexusOpsWorkOrder(Team $team, array $attributes = []): WorkOrder
{
    return WorkOrder::create(array_merge([
        'team_id' => $team->id,
        'number' => 'NX-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
        'title' => 'Revisar equipo de prueba',
        'type' => 'corrective',
        'priority' => 'medium',
        'status' => 'open',
        'sla_minutes' => 1440,
    ], $attributes));
}

it('keeps dashboard work orders inside the selected organization', function () {
    $workspace = nexusOpsWorkspace('Workspace principal');
    $foreignWorkspace = Team::create(['name' => 'Workspace ajeno', 'is_personal' => false]);
    nexusOpsWorkOrder($foreignWorkspace, ['number' => 'NX-FOREIGN']);

    $this->actingAs($workspace['owner'])
        ->get('/'.$workspace['team']->slug.'/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('organization.name', 'Workspace principal')
            ->has('orders', 0));

    $this->get('/'.$foreignWorkspace->slug.'/dashboard')->assertForbidden();
});

it('shows only notifications for the current organization', function () {
    $workspace = nexusOpsWorkspace();
    $foreignWorkspace = Team::create(['name' => 'Otra organización', 'is_personal' => false]);

    foreach ([$workspace['team']->id, $foreignWorkspace->id] as $teamId) {
        $workspace['owner']->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'maintenance.reminder',
            'data' => ['team_id' => $teamId, 'title' => 'Mantenimiento próximo', 'body' => 'Intervención', 'url' => '/'],
        ]);
    }

    $this->actingAs($workspace['owner'])
        ->get('/'.$workspace['team']->slug.'/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('notifications', 1)
            ->where('notifications.0.title', 'Mantenimiento próximo'));
});

it('creates an order for the current organization and rejects foreign assets', function () {
    Event::fake([WorkOrderCreated::class]);
    $workspace = nexusOpsWorkspace();
    $foreignWorkspace = Team::create(['name' => 'Otra organización', 'is_personal' => false]);
    $foreignAsset = Asset::create([
        'team_id' => $foreignWorkspace->id,
        'code' => 'AST-FOREIGN',
        'name' => 'Activo ajeno',
        'category' => 'General',
        'criticality' => 'low',
        'status' => 'operational',
    ]);

    $this->actingAs($workspace['owner'])
        ->from('/'.$workspace['team']->slug.'/dashboard')
        ->post('/'.$workspace['team']->slug.'/orders', [
            'title' => 'Revisar climatización',
            'type' => 'corrective',
            'priority' => 'high',
        ])
        ->assertRedirect('/'.$workspace['team']->slug.'/dashboard');

    $this->assertDatabaseHas('work_orders', [
        'team_id' => $workspace['team']->id,
        'title' => 'Revisar climatización',
        'status' => 'open',
    ]);

    $this->from('/'.$workspace['team']->slug.'/dashboard')
        ->post('/'.$workspace['team']->slug.'/orders', [
            'title' => 'Intento de cruce de tenant',
            'asset_id' => $foreignAsset->id,
            'type' => 'corrective',
            'priority' => 'medium',
        ])
        ->assertSessionHasErrors('asset_id');
});

it('changes a work order status and stores non-status edits in the audit log', function () {
    Event::fake([WorkOrderStatusChanged::class]);
    $workspace = nexusOpsWorkspace();
    $order = nexusOpsWorkOrder($workspace['team']);

    $this->actingAs($workspace['owner'])
        ->patch('/'.$workspace['team']->slug.'/orders/'.$order->id, [
            'status' => 'in_progress',
            'priority' => 'high',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('work_orders', [
        'id' => $order->id,
        'status' => 'in_progress',
        'priority' => 'high',
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'team_id' => $workspace['team']->id,
        'subject_id' => $order->id,
        'action' => 'work_order.updated',
    ]);
});

it('records stock movements atomically and updates available quantity', function () {
    $workspace = nexusOpsWorkspace();
    $item = InventoryItem::create([
        'team_id' => $workspace['team']->id,
        'sku' => 'FILTRO-01',
        'name' => 'Filtro de aire',
        'category' => 'Climatización',
        'quantity' => 8,
        'minimum_quantity' => 2,
        'unit' => 'ud.',
        'unit_cost' => 12.50,
    ]);

    $this->actingAs($workspace['owner'])
        ->post('/'.$workspace['team']->slug.'/inventory/'.$item->id.'/movements', [
            'type' => 'out',
            'quantity' => 3,
            'notes' => 'Reposición de una intervención',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'quantity' => 5]);
    $this->assertDatabaseHas('stock_movements', [
        'team_id' => $workspace['team']->id,
        'inventory_item_id' => $item->id,
        'type' => 'out',
        'quantity' => 3,
    ]);
});

it('generates a preventive order once and advances its recurrence', function () {
    Event::fake([WorkOrderCreated::class]);
    $workspace = nexusOpsWorkspace();
    $asset = Asset::create([
        'team_id' => $workspace['team']->id,
        'code' => 'AST-PREVENTIVO',
        'name' => 'Bomba de prueba',
        'category' => 'Fontanería',
        'criticality' => 'medium',
        'status' => 'operational',
    ]);
    $plan = MaintenancePlan::create([
        'team_id' => $workspace['team']->id,
        'asset_id' => $asset->id,
        'title' => 'Revisión mensual',
        'interval_value' => 1,
        'interval_unit' => 'month',
        'next_due_at' => today()->toDateString(),
        'is_active' => true,
    ]);

    GeneratePreventiveWorkOrder::dispatchSync($plan->id);
    GeneratePreventiveWorkOrder::dispatchSync($plan->id);

    $this->assertDatabaseCount('work_orders', 1);
    $this->assertDatabaseHas('work_orders', [
        'team_id' => $workspace['team']->id,
        'maintenance_plan_id' => $plan->id,
        'type' => 'preventive',
    ]);
    expect($plan->fresh()->last_generated_at)->not->toBeNull();
    expect($plan->fresh()->next_due_at->toDateString())->toBe(today()->addMonth()->toDateString());
});

it('sends one reminder for an intervention scheduled for tomorrow', function () {
    $workspace = nexusOpsWorkspace();
    $asset = Asset::create([
        'team_id' => $workspace['team']->id,
        'code' => 'AST-RECORDATORIO',
        'name' => 'Unidad de climatización',
        'category' => 'Climatización',
        'criticality' => 'medium',
        'status' => 'operational',
    ]);
    $plan = MaintenancePlan::create([
        'team_id' => $workspace['team']->id,
        'asset_id' => $asset->id,
        'assigned_to' => $workspace['owner']->id,
        'title' => 'Inspección antes de apertura',
        'interval_value' => 1,
        'interval_unit' => 'month',
        'next_due_at' => today()->addDay()->toDateString(),
        'is_active' => true,
    ]);

    $this->artisan('nexusops:notify-maintenance')->assertSuccessful();
    $this->artisan('nexusops:notify-maintenance')->assertSuccessful();

    $this->assertDatabaseCount('notifications', 1);
    $this->assertDatabaseHas('notifications', [
        'type' => MaintenanceDueNotification::class,
        'notifiable_id' => $workspace['owner']->id,
    ]);
});
