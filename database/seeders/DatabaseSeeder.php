<?php

namespace Database\Seeders;

use App\Enums\TeamRole;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\InventoryItem;
use App\Models\Location;
use App\Models\MaintenancePlan;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Team;
use App\Models\TeamRolePreset;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderComment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::factory()->create([
            'name' => 'Alex Morgan',
            'email' => 'demo@nexusops.app',
            'password' => Hash::make('NexusOps2026!'),
            'email_verified_at' => now(),
        ]);
        $team = Team::create(['name' => 'Nova Center', 'is_personal' => false]);

        $lucia = User::factory()->create(['name' => 'Lucía Serrano', 'email' => 'lucia@nexusops.app', 'email_verified_at' => now()]);
        $marcos = User::factory()->create(['name' => 'Marcos Vidal', 'email' => 'marcos@nexusops.app', 'email_verified_at' => now()]);
        $ana = User::factory()->create(['name' => 'Ana Costa', 'email' => 'ana@nexusops.app', 'email_verified_at' => now()]);
        $diego = User::factory()->create(['name' => 'Diego Ramos', 'email' => 'diego@nexusops.app', 'email_verified_at' => now()]);

        $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
        $team->members()->attach($lucia, ['role' => TeamRole::Technician->value]);
        $team->members()->attach($marcos, ['role' => TeamRole::Technician->value]);
        $team->members()->attach($ana, ['role' => TeamRole::Manager->value]);
        $team->members()->attach($diego, ['role' => TeamRole::Viewer->value]);
        $owner->update(['current_team_id' => $team->id]);

        $buildingA = Location::create(['team_id' => $team->id, 'name' => 'Torre Norte', 'code' => 'TN', 'type' => 'building', 'address' => 'Av. Diagonal 420, Barcelona']);
        $buildingB = Location::create(['team_id' => $team->id, 'name' => 'Centro Comercial Nova', 'code' => 'CCN', 'type' => 'building', 'address' => 'Carrer de la Marina 24, Barcelona']);
        $floor1 = Location::create(['team_id' => $team->id, 'parent_id' => $buildingA->id, 'name' => 'Planta 1 · Oficinas', 'code' => 'TN-P1', 'type' => 'floor']);
        $floor2 = Location::create(['team_id' => $team->id, 'parent_id' => $buildingA->id, 'name' => 'Planta 2 · Oficinas', 'code' => 'TN-P2', 'type' => 'floor']);
        $plant = Location::create(['team_id' => $team->id, 'parent_id' => $buildingB->id, 'name' => 'Sala técnica · Cubierta', 'code' => 'CCN-CT', 'type' => 'room']);

        $assets = collect([
            ['code' => 'HVAC-01', 'name' => 'Unidad de climatización · Torre A', 'category' => 'Climatización', 'manufacturer' => 'Mitsubishi Electric', 'model' => 'PUHY-P450', 'status' => 'operational', 'criticality' => 'high', 'location_id' => $floor2->id, 'cost' => 12400, 'days' => 810],
            ['code' => 'HVAC-02', 'name' => 'Unidad de climatización · Torre B', 'category' => 'Climatización', 'manufacturer' => 'Daikin', 'model' => 'VRV IV+', 'status' => 'attention', 'criticality' => 'critical', 'location_id' => $floor1->id, 'cost' => 15800, 'days' => 540],
            ['code' => 'ELEC-14', 'name' => 'Cuadro eléctrico principal', 'category' => 'Electricidad', 'manufacturer' => 'Schneider Electric', 'model' => 'PrismaSeT', 'status' => 'operational', 'criticality' => 'critical', 'location_id' => $floor1->id, 'cost' => 8900, 'days' => 1100],
            ['code' => 'PUMP-03', 'name' => 'Bomba de presión · Circuito B', 'category' => 'Fontanería', 'manufacturer' => 'Grundfos', 'model' => 'CR 10-4', 'status' => 'operational', 'criticality' => 'high', 'location_id' => $plant->id, 'cost' => 4600, 'days' => 625],
            ['code' => 'LIFT-02', 'name' => 'Ascensor · Núcleo central', 'category' => 'Elevación', 'manufacturer' => 'Schindler', 'model' => '3300', 'status' => 'operational', 'criticality' => 'high', 'location_id' => $floor2->id, 'cost' => 32800, 'days' => 1280],
            ['code' => 'FIRE-06', 'name' => 'Central de detección de incendios', 'category' => 'Seguridad', 'manufacturer' => 'Honeywell', 'model' => 'Notifier NFS2', 'status' => 'operational', 'criticality' => 'critical', 'location_id' => $buildingA->id, 'cost' => 7600, 'days' => 945],
            ['code' => 'HVAC-CC1', 'name' => 'UTA · Galería comercial', 'category' => 'Climatización', 'manufacturer' => 'Carrier', 'model' => 'AquaSnap', 'status' => 'operational', 'criticality' => 'medium', 'location_id' => $buildingB->id, 'cost' => 17600, 'days' => 390],
            ['code' => 'GEN-01', 'name' => 'Grupo electrógeno de emergencia', 'category' => 'Electricidad', 'manufacturer' => 'Caterpillar', 'model' => 'DE110E2', 'status' => 'operational', 'criticality' => 'critical', 'location_id' => $plant->id, 'cost' => 21900, 'days' => 1450],
        ])->map(function (array $data) use ($team): Asset {
            $asset = Asset::create([
                'team_id' => $team->id,
                'location_id' => $data['location_id'],
                'code' => $data['code'],
                'name' => $data['name'],
                'category' => $data['category'],
                'manufacturer' => $data['manufacturer'],
                'model' => $data['model'],
                'serial_number' => 'NXS-'.Str::upper(Str::random(8)),
                'status' => $data['status'],
                'criticality' => $data['criticality'],
                'installed_at' => now()->subDays($data['days'])->toDateString(),
                'warranty_until' => now()->addMonths(4)->toDateString(),
                'next_maintenance_at' => now()->addDays(random_int(-2, 32))->toDateString(),
                'purchase_cost' => $data['cost'],
                'qr_code' => 'NX-ASSET-'.$data['code'],
            ]);

            return $asset;
        });

        $assets->each(fn (Asset $asset) => $asset->forceFill([
            'qr_code' => route('assets.qr', ['current_team' => $team->slug, 'asset' => $asset->id]),
        ])->save());

        $suppliers = collect([
            ['name' => 'ClimaPro Instalaciones', 'contact_name' => 'Jordi Costa', 'email' => 'pedidos@climapro.es', 'phone' => '+34 934 555 120'],
            ['name' => 'Suministros Técnicos BCN', 'contact_name' => 'Marta Puig', 'email' => 'compras@stbcn.es', 'phone' => '+34 933 180 774'],
            ['name' => 'Electro Industrial Levante', 'contact_name' => 'Pau Ferrer', 'email' => 'ventas@eilevante.es', 'phone' => '+34 961 204 350'],
        ])->map(fn (array $data) => Supplier::create(['team_id' => $team->id, ...$data]));

        $inventory = collect([
            ['sku' => 'FIL-600X300', 'name' => 'Filtro aire G4 600 × 300', 'category' => 'Climatización', 'quantity' => 7, 'minimum' => 12, 'unit_cost' => 18.50, 'location' => 'Almacén A · Est. 02', 'supplier_id' => $suppliers[0]->id],
            ['sku' => 'ROD-6204-2RS', 'name' => 'Rodamiento sellado 6204', 'category' => 'Mecánica', 'quantity' => 4, 'minimum' => 6, 'unit_cost' => 12.40, 'location' => 'Almacén A · Est. 08', 'supplier_id' => $suppliers[1]->id],
            ['sku' => 'CON-16A-3P', 'name' => 'Contactor modular 16A · 3P', 'category' => 'Electricidad', 'quantity' => 18, 'minimum' => 8, 'unit_cost' => 32.90, 'location' => 'Almacén B · Est. 01', 'supplier_id' => $suppliers[2]->id],
            ['sku' => 'JUN-EPDM-25', 'name' => 'Junta EPDM DN25', 'category' => 'Fontanería', 'quantity' => 3, 'minimum' => 10, 'unit_cost' => 2.80, 'location' => 'Almacén A · Est. 04', 'supplier_id' => $suppliers[1]->id],
            ['sku' => 'LUB-ISO46-5L', 'name' => 'Aceite hidráulico ISO 46 · 5L', 'category' => 'Lubricantes', 'quantity' => 11, 'minimum' => 4, 'unit_cost' => 29.50, 'location' => 'Almacén C · Est. 02', 'supplier_id' => $suppliers[0]->id],
            ['sku' => 'LED-18W-4000K', 'name' => 'Tubo LED T8 18W · 4000K', 'category' => 'Iluminación', 'quantity' => 26, 'minimum' => 15, 'unit_cost' => 7.20, 'location' => 'Almacén B · Est. 05', 'supplier_id' => $suppliers[2]->id],
            ['sku' => 'VAL-ESF-1IN', 'name' => 'Válvula esfera latón 1″', 'category' => 'Fontanería', 'quantity' => 2, 'minimum' => 5, 'unit_cost' => 16.80, 'location' => 'Almacén A · Est. 04', 'supplier_id' => $suppliers[1]->id],
        ])->map(function (array $data) use ($team): InventoryItem {
            return InventoryItem::create([
                'team_id' => $team->id,
                'sku' => $data['sku'],
                'name' => $data['name'],
                'category' => $data['category'],
                'quantity' => $data['quantity'],
                'minimum_quantity' => $data['minimum'],
                'unit' => 'ud.',
                'unit_cost' => $data['unit_cost'],
                'storage_location' => $data['location'],
                'supplier_id' => $data['supplier_id'],
            ]);
        });

        $planData = [
            [$assets[0], 'Revisión mensual HVAC · Torre A', 4, 'week', now()->addDays(2), $lucia],
            [$assets[1], 'Inspección de filtros y presión', 1, 'month', now()->addDays(5), $marcos],
            [$assets[2], 'Verificación termográfica', 3, 'month', now()->addDays(-1), $ana],
            [$assets[4], 'Revisión de guías y puertas', 1, 'month', now()->addDays(9), $lucia],
            [$assets[7], 'Prueba de arranque y carga', 1, 'month', now()->addDays(13), $marcos],
        ];
        foreach ($planData as [$asset, $title, $interval, $unit, $due, $assigned]) {
            MaintenancePlan::create([
                'team_id' => $team->id,
                'asset_id' => $asset->id,
                'assigned_to' => $assigned->id,
                'title' => $title,
                'instructions' => 'Completar revisión, añadir observaciones y adjuntar evidencias en la orden de trabajo.',
                'interval_value' => $interval,
                'interval_unit' => $unit,
                'next_due_at' => $due->toDateString(),
                'is_active' => true,
            ]);
        }

        $orderData = [
            ['title' => 'Revisar sistema HVAC · Planta 2', 'asset' => $assets[0], 'priority' => 'high', 'status' => 'in_progress', 'assigned' => $lucia, 'days' => 0, 'due' => 1, 'type' => 'corrective', 'cost' => 0],
            ['title' => 'Fuga de agua · Aseos norte', 'asset' => $assets[3], 'priority' => 'critical', 'status' => 'open', 'assigned' => $marcos, 'days' => 0, 'due' => -1, 'type' => 'corrective', 'cost' => 0],
            ['title' => 'Inspección cuadro eléctrico', 'asset' => $assets[2], 'priority' => 'medium', 'status' => 'open', 'assigned' => $ana, 'days' => -1, 'due' => 2, 'type' => 'inspection', 'cost' => 0],
            ['title' => 'Sustitución filtro de retorno', 'asset' => $assets[1], 'priority' => 'medium', 'status' => 'completed', 'assigned' => $lucia, 'days' => -2, 'due' => 1, 'type' => 'preventive', 'cost' => 960],
            ['title' => 'Ajustar cierre de puerta de ascensor', 'asset' => $assets[4], 'priority' => 'high', 'status' => 'on_hold', 'assigned' => $marcos, 'days' => -2, 'due' => 0, 'type' => 'corrective', 'cost' => 0],
            ['title' => 'Prueba mensual de grupo electrógeno', 'asset' => $assets[7], 'priority' => 'low', 'status' => 'open', 'assigned' => $marcos, 'days' => -3, 'due' => 4, 'type' => 'preventive', 'cost' => 0],
            ['title' => 'Revisión de detección de incendios', 'asset' => $assets[5], 'priority' => 'high', 'status' => 'completed', 'assigned' => $ana, 'days' => -4, 'due' => 1, 'type' => 'inspection', 'cost' => 2100],
            ['title' => 'Ruidos en unidad de cubierta', 'asset' => $assets[6], 'priority' => 'medium', 'status' => 'open', 'assigned' => $lucia, 'days' => -4, 'due' => 3, 'type' => 'corrective', 'cost' => 0],
            ['title' => 'Revisión presión circuito B', 'asset' => $assets[3], 'priority' => 'low', 'status' => 'completed', 'assigned' => $marcos, 'days' => -5, 'due' => 1, 'type' => 'preventive', 'cost' => 1450],
            ['title' => 'Luz de emergencia · Pasillo central', 'asset' => $assets[2], 'priority' => 'medium', 'status' => 'open', 'assigned' => null, 'days' => -6, 'due' => 2, 'type' => 'corrective', 'cost' => 0],
            ['title' => 'Limpieza de bandeja de condensados', 'asset' => $assets[0], 'priority' => 'low', 'status' => 'completed', 'assigned' => $lucia, 'days' => -7, 'due' => 1, 'type' => 'preventive', 'cost' => 780],
            ['title' => 'Vibración en motor de bomba', 'asset' => $assets[3], 'priority' => 'high', 'status' => 'open', 'assigned' => $marcos, 'days' => -8, 'due' => -2, 'type' => 'corrective', 'cost' => 0],
        ];
        $orders = collect($orderData)->map(function (array $data, int $index) use ($team, $owner): WorkOrder {
            $createdAt = now()->subDays($data['days'] * -1)->setTime(8 + ($index % 7), 10 + ($index * 3) % 50);
            $resolvedAt = $data['status'] === 'completed' ? $createdAt->copy()->addHours(2 + $index % 6) : null;

            return WorkOrder::create([
                'team_id' => $team->id,
                'asset_id' => $data['asset']->id,
                'location_id' => $data['asset']->location_id,
                'reported_by' => $owner->id,
                'assigned_to' => $data['assigned']?->id,
                'number' => 'NX-'.now()->format('ymd').'-'.str_pad((string) (87 - $index), 3, '0', STR_PAD_LEFT),
                'title' => $data['title'],
                'description' => 'Intervención registrada desde el panel de operaciones. Revisar el equipo, documentar hallazgos y actualizar el estado al finalizar.',
                'type' => $data['type'],
                'priority' => $data['priority'],
                'status' => $data['status'],
                'due_at' => $createdAt->copy()->addDays($data['due'])->setTime(17, 0),
                'started_at' => in_array($data['status'], ['in_progress', 'completed'], true) ? $createdAt->copy()->addMinutes(30) : null,
                'resolved_at' => $resolvedAt,
                'sla_minutes' => match ($data['priority']) {
                    'critical' => 60, 'high' => 240, 'medium' => 1440, default => 4320
                },
                'estimated_cost' => $data['cost'] ?: 180,
                'actual_cost' => $data['cost'],
                'created_at' => $createdAt,
                'updated_at' => $resolvedAt ?? $createdAt,
            ]);
        });

        foreach ([$orders[0], $orders[1], $orders[2], $orders[3], $orders[4], $orders[7]] as $index => $order) {
            WorkOrderComment::create([
                'team_id' => $team->id,
                'work_order_id' => $order->id,
                'user_id' => [$lucia, $marcos, $ana, $owner, $marcos, $lucia][$index]->id,
                'body' => ['He iniciado la revisión y estoy comprobando el circuito.', 'Se ha aislado el suministro. Pendiente de material.', 'Adjuntaré las lecturas del cuadro cuando termine.', 'El equipo queda operativo tras la sustitución.', 'Esperando confirmación del proveedor.', 'Revisar vibración en el próximo turno.'][$index],
                'is_internal' => true,
                'created_at' => now()->subHours(2 + $index * 3),
            ]);
        }

        foreach ([[$inventory[0], 'out', 2], [$inventory[1], 'in', 6], [$inventory[2], 'out', 1], [$inventory[3], 'out', 3], [$inventory[5], 'in', 12]] as [$item, $type, $quantity]) {
            StockMovement::create([
                'team_id' => $team->id,
                'inventory_item_id' => $item->id,
                'work_order_id' => $orders->random()->id,
                'user_id' => $owner->id,
                'type' => $type,
                'quantity' => $quantity,
                'notes' => $type === 'in' ? 'Reposición de almacén' : 'Material utilizado en intervención',
                'created_at' => now()->subHours(random_int(2, 68)),
            ]);
        }

        $role = TeamRolePreset::create([
            'team_id' => $team->id,
            'name' => 'Coordinación de mantenimiento',
            'permissions' => ['orders.view', 'orders.create', 'orders.update', 'assets.view', 'maintenance.view', 'maintenance.manage', 'inventory.view', 'reports.view'],
        ]);
        $team->members()->updateExistingPivot($ana->id, ['role' => TeamRole::Member->value, 'custom_role_id' => $role->id]);

        $activity = [
            ['work_order.created', ['number' => $orders[0]->number, 'title' => $orders[0]->title], $owner],
            ['work_order.status_changed', ['from' => 'open', 'to' => 'in_progress'], $lucia],
            ['inventory.stock_received', ['sku' => $inventory[1]->sku, 'quantity' => '6 ud.'], $owner],
            ['maintenance.plan_scheduled', ['asset' => $assets[0]->name, 'title' => 'Revisión mensual HVAC'], $ana],
            ['work_order.created', ['number' => $orders[1]->number, 'title' => $orders[1]->title], $owner],
        ];
        foreach ($activity as [$action, $properties, $actor]) {
            ActivityLog::create([
                'team_id' => $team->id,
                'user_id' => $actor->id,
                'subject_type' => WorkOrder::class,
                'subject_id' => $orders[0]->id,
                'action' => $action,
                'properties' => $properties,
                'created_at' => now()->subMinutes(random_int(10, 200)),
            ]);
        }
    }
}
