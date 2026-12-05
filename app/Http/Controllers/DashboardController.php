<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\InventoryItem;
use App\Models\Location;
use App\Models\MaintenancePlan;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\TeamInvitation;
use App\Models\TeamRolePreset;
use App\Models\WorkOrder;
use App\Models\WorkOrderStatus;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $team = $request->user()->currentTeam;
        $email = strtolower($request->user()->email);

        $pendingInvitations = TeamInvitation::query()
            ->with(['inviter', 'team'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->latest()
            ->get()
            ->map(fn (TeamInvitation $invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'team' => [
                    'name' => $invitation->team->name,
                    'slug' => $invitation->team->slug,
                ],
            ]);

        $notifications = $request->user()->notifications()
            ->latest()
            ->limit(50)
            ->get()
            ->filter(fn ($notification) => (int) ($notification->data['team_id'] ?? 0) === $team->id)
            ->take(8)
            ->map(fn ($notification) => [
                'id' => $notification->id,
                'title' => $notification->data['title'] ?? 'Notificación de NexusOps',
                'body' => $notification->data['body'] ?? '',
                'url' => $notification->data['url'] ?? '/'.$team->slug.'/dashboard',
                'createdAt' => $notification->created_at?->toIso8601String(),
                'unread' => $notification->read_at === null,
            ]);

        $statusLabels = WorkOrderStatus::query()->pluck('name', 'key');
        $orders = WorkOrder::query()
            ->with(['asset:id,name,code', 'location:id,name', 'assignee:id,name', 'comments.user:id,name', 'attachments:id,attachable_id,attachable_type,original_name', 'activityLogs.user:id,name'])
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (WorkOrder $order) => [
                'id' => $order->id,
                'number' => $order->number,
                'title' => $order->title,
                'description' => $order->description,
                'type' => $order->type,
                'priority' => $order->priority,
                'status' => $order->status,
                'dueAt' => $order->due_at?->toIso8601String(),
                'createdAt' => $order->created_at?->toIso8601String(),
                'resolvedAt' => $order->resolved_at?->toIso8601String(),
                'actualCost' => (float) $order->actual_cost,
                'asset' => $order->asset ? ['id' => $order->asset->id, 'name' => $order->asset->name, 'code' => $order->asset->code] : null,
                'location' => $order->location?->name,
                'assignee' => $order->assignee ? ['id' => $order->assignee->id, 'name' => $order->assignee->name] : null,
                'comments' => $order->comments->map(fn ($comment) => ['id' => $comment->id, 'body' => $comment->body, 'user' => $comment->user?->name, 'createdAt' => $comment->created_at?->toIso8601String()]),
                'attachments' => $order->attachments->map(fn ($file) => ['id' => $file->id, 'name' => $file->original_name]),
                'history' => $order->activityLogs->sortBy('created_at')->map(fn (ActivityLog $log) => [
                    'action' => match ($log->action) {
                        'work_order.created' => 'Orden creada',
                        'work_order.status_changed' => 'Estado actualizado',
                        'work_order.updated' => 'Datos de la orden actualizados',
                        'sla.breached' => 'SLA vencido',
                        default => str($log->action)->replace('.', ' ')->headline()->toString(),
                    },
                    'detail' => match ($log->action) {
                        'work_order.status_changed' => ($statusLabels[$log->properties['from'] ?? ''] ?? ($log->properties['from'] ?? '')).' → '.($statusLabels[$log->properties['to'] ?? ''] ?? ($log->properties['to'] ?? '')),
                        'work_order.updated' => collect(array_keys($log->properties['changes'] ?? []))->map(fn ($key) => match ($key) {
                            'assigned_to' => 'responsable', 'priority' => 'prioridad', default => $key
                        })->join(', '),
                        default => $log->properties['title'] ?? null,
                    },
                    'user' => $log->user?->name ?? 'Sistema',
                    'createdAt' => $log->created_at?->toIso8601String(),
                ])->values(),
            ]);

        $assets = Asset::query()->with(['location:id,name', 'attachments:id,attachable_id,attachable_type,original_name'])->latest()->get()->map(fn (Asset $asset) => [
            'id' => $asset->id,
            'code' => $asset->code,
            'name' => $asset->name,
            'category' => $asset->category,
            'status' => $asset->status,
            'criticality' => $asset->criticality,
            'location' => $asset->location?->name,
            'nextMaintenanceAt' => $asset->next_maintenance_at?->toDateString(),
            'purchaseCost' => (float) $asset->purchase_cost,
            'qrCode' => $asset->qr_code,
            'attachments' => $asset->attachments->map(fn ($file) => ['id' => $file->id, 'name' => $file->original_name]),
        ]);

        $maintenancePlans = MaintenancePlan::query()->with(['asset:id,name,code', 'assignee:id,name'])->orderBy('next_due_at')->get()->map(fn (MaintenancePlan $plan) => [
            'id' => $plan->id,
            'title' => $plan->title,
            'asset' => $plan->asset?->name,
            'assetCode' => $plan->asset?->code,
            'nextDueAt' => $plan->next_due_at->toDateString(),
            'frequency' => $plan->interval_value.' '.match ($plan->interval_unit) {
                'day' => 'día(s)', 'week' => 'semana(s)', 'year' => 'año(s)', default => 'mes(es)'
            },
            'assignee' => $plan->assignee?->name,
            'isActive' => $plan->is_active,
        ]);

        $inventory = InventoryItem::query()->with('supplier:id,name')->orderBy('name')->get()->map(fn (InventoryItem $item) => [
            'id' => $item->id,
            'sku' => $item->sku,
            'name' => $item->name,
            'category' => $item->category,
            'quantity' => (float) $item->quantity,
            'minimumQuantity' => (float) $item->minimum_quantity,
            'unit' => $item->unit,
            'unitCost' => (float) $item->unit_cost,
            'storageLocation' => $item->storage_location,
            'supplier' => $item->supplier?->name,
            'lowStock' => $item->quantity <= $item->minimum_quantity,
        ]);

        $members = $team->members()->get()->map(fn ($member) => [
            'id' => $member->id,
            'name' => $member->name,
            'email' => $member->email,
            'role' => $member->pivot->custom_role_id ? TeamRolePreset::find($member->pivot->custom_role_id)?->name : $member->pivot->role->label(),
            'roleValue' => $member->pivot->role->value,
            'customRoleId' => $member->pivot->custom_role_id,
            'initials' => collect(explode(' ', $member->name))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->join(''),
        ]);

        $todayStart = now()->startOfDay();
        $terminalStatuses = WorkOrderStatus::query()->where('is_terminal', true)->pluck('key')->all() ?: ['completed', 'cancelled'];
        $resolvedStatuses = WorkOrderStatus::query()->where('is_resolved', true)->pluck('key')->all() ?: ['completed'];
        $openOrders = WorkOrder::query()->whereNotIn('status', $terminalStatuses);
        $resolvedThisMonth = WorkOrder::query()->whereIn('status', $resolvedStatuses)->whereBetween('resolved_at', [now()->startOfMonth(), now()->endOfMonth()]);
        $resolvedWithSla = WorkOrder::query()->whereIn('status', $resolvedStatuses)->whereNotNull('due_at')->whereNotNull('resolved_at');
        $slaTotal = (clone $resolvedWithSla)->count();
        $slaOnTime = (clone $resolvedWithSla)->whereColumn('resolved_at', '<=', 'due_at')->count();
        $avgResolution = (clone $resolvedThisMonth)->get(['created_at', 'resolved_at'])->avg(fn (WorkOrder $order) => $order->created_at->diffInMinutes($order->resolved_at));

        $weekly = collect(range(6, 0))->map(function (int $daysAgo) use ($todayStart, $resolvedStatuses): array {
            $day = $todayStart->copy()->subDays($daysAgo);

            return [
                'label' => $day->format('d/m'),
                'orders' => WorkOrder::query()->whereDate('created_at', $day)->count(),
                'completed' => WorkOrder::query()->whereIn('status', $resolvedStatuses)->whereDate('resolved_at', $day)->count(),
            ];
        });

        $currentMonthSpend = WorkOrder::query()->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('actual_cost');

        return Inertia::render('Dashboard', [
            'activeView' => in_array($request->query('view'), ['work-orders', 'assets', 'maintenance', 'inventory', 'reports', 'team', 'billing'], true) ? $request->query('view') : 'overview',
            'organization' => ['id' => $team->id, 'name' => $team->name, 'slug' => $team->slug],
            'subscription' => $team->subscription()->first()?->only(['plan', 'status', 'trial_ends_at', 'current_period_ends_at']) ?? ['plan' => 'free', 'status' => 'trialing'],
            'statuses' => WorkOrderStatus::query()->orderBy('sort_order')->get(['id', 'name', 'key', 'color', 'is_terminal', 'is_resolved']),
            'stats' => [
                'openOrders' => $openOrders->count(),
                'overdueOrders' => (clone $openOrders)->whereNotNull('due_at')->where('due_at', '<', now())->count(),
                'slaPercent' => $slaTotal ? (int) round($slaOnTime / $slaTotal * 100) : 100,
                'avgResolutionHours' => round(($avgResolution ?? 0) / 60, 1),
                'monthlyCost' => (float) $currentMonthSpend,
                'assets' => Asset::query()->count(),
                'lowStock' => InventoryItem::query()->whereColumn('quantity', '<=', 'minimum_quantity')->count(),
                'maintenanceDue' => MaintenancePlan::query()->where('is_active', true)->whereDate('next_due_at', '<=', today()->addDays(7))->count(),
            ],
            'weekly' => $weekly,
            'orders' => $orders,
            'assets' => $assets,
            'maintenancePlans' => $maintenancePlans,
            'inventory' => $inventory,
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name', 'email', 'phone']),
            'locations' => Location::query()->orderBy('name')->get(['id', 'name', 'code', 'type', 'parent_id'])->map(fn (Location $location) => [
                'id' => $location->id,
                'name' => $location->name,
                'code' => $location->code,
                'type' => $location->type,
                'parentId' => $location->parent_id,
            ]),
            'technicians' => $team->members()->wherePivotIn('role', ['owner', 'admin', 'manager', 'technician', 'member'])->get(['users.id', 'users.name'])->map(fn ($person) => ['id' => $person->id, 'name' => $person->name]),
            'members' => $members,
            'customRoles' => $team->customRoles()->get(['id', 'name', 'permissions'])->map(fn (TeamRolePreset $role) => ['id' => $role->id, 'name' => $role->name, 'permissions' => $role->permissions]),
            'recentActivity' => ActivityLog::query()->with('user:id,name')->latest()->limit(8)->get()->map(fn (ActivityLog $log) => [
                'action' => $log->action,
                'properties' => $log->properties,
                'user' => $log->user?->name ?? 'Sistema',
                'createdAt' => $log->created_at?->toIso8601String(),
            ]),
            'stockMovements' => StockMovement::query()->with(['item:id,name,sku', 'workOrder:id,number'])->latest()->limit(8)->get()->map(fn (StockMovement $movement) => [
                'id' => $movement->id,
                'type' => $movement->type,
                'quantity' => (float) $movement->quantity,
                'item' => $movement->item?->name,
                'sku' => $movement->item?->sku,
                'workOrder' => $movement->workOrder?->number,
                'createdAt' => $movement->created_at?->toIso8601String(),
            ]),
            'permissions' => [
                'ordersCreate' => $request->user()->canOperate($team, 'orders.create'),
                'ordersUpdate' => $request->user()->canOperate($team, 'orders.update'),
                'assetsManage' => $request->user()->canOperate($team, 'assets.manage'),
                'maintenanceManage' => $request->user()->canOperate($team, 'maintenance.manage'),
                'inventoryManage' => $request->user()->canOperate($team, 'inventory.manage'),
                'teamManage' => $request->user()->canOperate($team, 'team.manage'),
            ],
            'pendingInvitations' => $pendingInvitations,
            'notifications' => $notifications,
        ]);
    }
}
