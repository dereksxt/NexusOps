<?php

namespace App\Http\Controllers;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use App\Events\WorkOrderCreated;
use App\Events\WorkOrderStatusChanged;
use App\Models\Asset;
use App\Models\ActivityLog;
use App\Models\Attachment;
use App\Models\InventoryItem;
use App\Models\Location;
use App\Models\MaintenancePlan;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\TeamRolePreset;
use App\Models\TeamSubscription;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderStatus;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationsController extends Controller
{
    public function storeWorkOrder(Request $request): RedirectResponse
    {
        $team = $request->user()->currentTeam;
        $this->authorize('create', [WorkOrder::class, $team]);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:6000'],
            'asset_id' => ['nullable', Rule::exists('assets', 'id')->where('team_id', $team->id)],
            'location_id' => ['nullable', Rule::exists('locations', 'id')->where('team_id', $team->id)],
            'assigned_to' => ['nullable', Rule::exists('team_members', 'user_id')->where('team_id', $team->id)],
            'type' => ['required', Rule::in(['corrective', 'preventive', 'inspection', 'improvement'])],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'due_at' => ['nullable', 'date'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $order = WorkOrder::create([
            ...$data,
            'team_id' => $team->id,
            'reported_by' => $request->user()->id,
            'number' => 'NX-'.now()->format('ymd').'-'.Str::upper(Str::random(4)),
            'status' => 'open',
            'sla_minutes' => match ($data['priority']) { 'critical' => 60, 'high' => 240, 'medium' => 1440, default => 4320 },
        ]);

        WorkOrderCreated::dispatch($order);

        return back()->with('success', 'Orden de trabajo creada.');
    }

    public function updateWorkOrder(Request $request, string $current_team, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorize('update', $workOrder);

        $data = $request->validate([
            'status' => ['required', Rule::exists('work_order_statuses', 'key')->where('team_id', $workOrder->team_id)],
            'assigned_to' => ['nullable', Rule::exists('team_members', 'user_id')->where('team_id', $workOrder->team_id)],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])],
        ]);
        $nextStatus = WorkOrderStatus::query()->where('key', $data['status'])->firstOrFail();
        $previousStatus = $workOrder->status;
        $workOrder->fill($data);
        $dirty = $workOrder->getDirty();
        $original = $workOrder->getOriginal();
        if ($data['status'] === 'in_progress' && ! $workOrder->started_at) {
            $workOrder->started_at = now();
        }
        if ($nextStatus->is_resolved) {
            $workOrder->resolved_at = now();
        }
        if (! $nextStatus->is_resolved) {
            $workOrder->resolved_at = null;
        }
        $workOrder->save();

        $otherChanges = collect($dirty)
            ->except('status')
            ->mapWithKeys(fn ($value, $key) => [$key => ['from' => $original[$key] ?? null, 'to' => $value]])
            ->all();
        if ($otherChanges !== []) {
            ActivityLog::create([
                'team_id' => $workOrder->team_id,
                'user_id' => $request->user()->id,
                'subject_type' => $workOrder::class,
                'subject_id' => $workOrder->id,
                'action' => 'work_order.updated',
                'properties' => ['changes' => $otherChanges],
            ]);
        }

        if ($previousStatus !== $workOrder->status) {
            WorkOrderStatusChanged::dispatch($workOrder, $previousStatus);
        }

        return back()->with('success', 'Orden actualizada.');
    }

    public function storeWorkOrderStatus(Request $request): RedirectResponse
    {
        $team = $request->user()->currentTeam;
        abort_unless($request->user()->canOperate($team, 'team.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'color' => ['required', Rule::in(['blue', 'mint', 'amber', 'green', 'coral', 'violet', 'slate'])],
            'is_terminal' => ['required', 'boolean'],
            'is_resolved' => ['required', 'boolean'],
        ]);
        abort_if($data['is_resolved'] && ! $data['is_terminal'], 422, 'Un estado resuelto debe ser terminal.');
        $key = Str::slug($data['name'], '_');
        abort_if(WorkOrderStatus::query()->where('key', $key)->exists(), 422, 'Ya existe un estado con ese nombre.');

        WorkOrderStatus::create([
            ...$data,
            'team_id' => $team->id,
            'key' => $key,
            'sort_order' => (WorkOrderStatus::query()->max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('success', 'Estado personalizado añadido.');
    }

    public function addComment(Request $request, string $current_team, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorize('update', $workOrder);
        $data = $request->validate(['body' => ['required', 'string', 'max:4000'], 'is_internal' => ['sometimes', 'boolean']]);
        $workOrder->comments()->create([
            'team_id' => $workOrder->team_id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'is_internal' => $data['is_internal'] ?? true,
        ]);

        return back()->with('success', 'Comentario añadido.');
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $team = $request->user()->currentTeam;
        $this->authorize('create', [Asset::class, $team]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'code' => ['nullable', 'string', 'max:40'],
            'category' => ['required', 'string', 'max:80'],
            'location_id' => ['nullable', Rule::exists('locations', 'id')->where('team_id', $team->id)],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:120'],
            'criticality' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'status' => ['required', Rule::in(['operational', 'attention', 'out_of_service', 'retired'])],
            'installed_at' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
        $data['team_id'] = $team->id;
        $data['code'] = $data['code'] ?: 'AST-'.Str::upper(Str::random(5));

        try {
            $asset = Asset::create($data);
            $asset->forceFill(['qr_code' => route('assets.qr', ['current_team' => $team->slug, 'asset' => $asset->id])])->save();
        } catch (QueryException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'unique')) {
                return back()->withErrors(['code' => 'Este código ya existe en la organización.'])->withInput();
            }
            throw $exception;
        }

        return back()->with('success', 'Activo añadido al inventario.');
    }

    public function updateAsset(Request $request, string $current_team, Asset $asset): RedirectResponse
    {
        $this->authorize('update', $asset);
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['operational', 'attention', 'out_of_service', 'retired'])],
            'criticality' => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])],
            'next_maintenance_at' => ['nullable', 'date'],
            'warranty_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ]);
        $asset->update($data);

        return back()->with('success', 'Ficha de activo actualizada.');
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        $team = $request->user()->currentTeam;
        abort_unless($request->user()->canOperate($team, 'assets.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => ['nullable', 'string', 'max:40'],
            'type' => ['required', Rule::in(['building', 'floor', 'room', 'site'])],
            'parent_id' => ['nullable', Rule::exists('locations', 'id')->where('team_id', $team->id)],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        Location::create([...$data, 'team_id' => $team->id]);

        return back()->with('success', 'Ubicación añadida a la organización.');
    }

    public function storeMaintenancePlan(Request $request): RedirectResponse
    {
        $team = $request->user()->currentTeam;
        abort_unless($request->user()->canOperate($team, 'maintenance.manage'), 403);
        $data = $request->validate([
            'asset_id' => ['required', Rule::exists('assets', 'id')->where('team_id', $team->id)],
            'title' => ['required', 'string', 'max:180'],
            'instructions' => ['nullable', 'string', 'max:3000'],
            'interval_value' => ['required', 'integer', 'min:1', 'max:365'],
            'interval_unit' => ['required', Rule::in(['day', 'week', 'month', 'year'])],
            'next_due_at' => ['required', 'date'],
            'assigned_to' => ['nullable', Rule::exists('team_members', 'user_id')->where('team_id', $team->id)],
        ]);
        MaintenancePlan::create([...$data, 'team_id' => $team->id, 'is_active' => true]);

        return back()->with('success', 'Plan preventivo programado.');
    }

    public function moveStock(Request $request, string $current_team, InventoryItem $inventoryItem): RedirectResponse
    {
        $team = $request->user()->currentTeam;
        abort_unless($request->user()->canOperate($team, 'inventory.manage'), 403);
        $data = $request->validate([
            'type' => ['required', Rule::in(['in', 'out'])],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'work_order_id' => ['nullable', Rule::exists('work_orders', 'id')->where('team_id', $team->id)],
        ]);

        DB::transaction(function () use ($data, $inventoryItem, $request, $team): void {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($inventoryItem->id);
            $quantity = (float) $data['quantity'];
            if ($data['type'] === 'out' && $quantity > (float) $item->quantity) {
                abort(422, 'No hay existencias suficientes para esa salida.');
            }
            $item->quantity = $data['type'] === 'in' ? $item->quantity + $quantity : $item->quantity - $quantity;
            $item->save();
            StockMovement::create([
                'team_id' => $team->id,
                'inventory_item_id' => $item->id,
                'work_order_id' => $data['work_order_id'] ?? null,
                'user_id' => $request->user()->id,
                'type' => $data['type'],
                'quantity' => $quantity,
                'notes' => $data['notes'] ?? null,
            ]);

            if (($data['type'] === 'out') && ! empty($data['work_order_id'])) {
                $order = WorkOrder::query()->findOrFail($data['work_order_id']);
                DB::table('work_order_materials')->insert([
                    'team_id' => $team->id,
                    'work_order_id' => $order->id,
                    'inventory_item_id' => $item->id,
                    'quantity' => $quantity,
                    'unit_cost' => $item->unit_cost,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $order->increment('actual_cost', $quantity * (float) $item->unit_cost);
            }
        });

        return back()->with('success', $data['type'] === 'in' ? 'Entrada de stock registrada.' : 'Salida de stock registrada.');
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $team = $request->user()->currentTeam;
        abort_unless($request->user()->canOperate($team, 'inventory.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);
        Supplier::create([...$data, 'team_id' => $team->id]);

        return back()->with('success', 'Proveedor añadido.');
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $team = $request->user()->currentTeam;
        abort_unless($request->user()->canOperate($team, 'team.manage'), 403);
        $allowed = ['orders.view', 'orders.create', 'orders.update', 'assets.view', 'assets.manage', 'maintenance.view', 'maintenance.manage', 'inventory.view', 'inventory.manage', 'reports.view', 'team.manage'];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('team_roles', 'name')->where('team_id', $team->id)],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', Rule::in($allowed)],
        ]);
        TeamRolePreset::create([...$data, 'team_id' => $team->id]);

        return back()->with('success', 'Rol personalizado creado.');
    }

    public function assignRole(Request $request, string $current_team, User $member): RedirectResponse
    {
        $team = $request->user()->currentTeam;
        abort_unless($request->user()->canOperate($team, 'team.manage'), 403);
        abort_unless($member->belongsToTeam($team), 404);
        $data = $request->validate([
            'role' => ['nullable', Rule::in(['admin', 'manager', 'member', 'technician', 'viewer'])],
            'custom_role_id' => ['nullable', Rule::exists('team_roles', 'id')->where('team_id', $team->id)],
        ]);
        abort_if($member->teamRole($team)?->value === 'owner', 422, 'No puedes modificar el rol del propietario.');
        $team->members()->updateExistingPivot($member->id, [
            'role' => $data['custom_role_id'] ? 'member' : ($data['role'] ?? 'member'),
            'custom_role_id' => $data['custom_role_id'] ?? null,
        ]);

        return back()->with('success', 'Permisos del miembro actualizados.');
    }

    public function updateSubscription(Request $request): RedirectResponse
    {
        $team = $request->user()->currentTeam;
        abort_unless($request->user()->canOperate($team, 'team.manage'), 403);
        $data = $request->validate(['plan' => ['required', Rule::in(['free', 'pro', 'enterprise'])]]);
        $team->subscription()->updateOrCreate([], [
            'plan' => $data['plan'],
            'status' => $data['plan'] === 'free' ? 'active' : 'trialing',
            'trial_ends_at' => $data['plan'] === 'free' ? null : now()->addDays(14),
            'current_period_ends_at' => now()->addMonth(),
        ]);

        return back()->with('success', 'Plan actualizado.');
    }

    public function markNotificationsRead(Request $request, string $current_team): RedirectResponse
    {
        $team = $request->user()->currentTeam;
        $data = $request->validate(['ids' => ['required', 'array', 'min:1'], 'ids.*' => ['required', 'uuid']]);

        $request->user()->unreadNotifications()->whereIn('id', $data['ids'])->get()
            ->filter(fn ($notification) => (int) ($notification->data['team_id'] ?? 0) === $team->id)
            ->each->markAsRead();

        return back()->with('success', 'Notificación marcada como leída.');
    }

    public function uploadWorkOrderAttachment(Request $request, string $current_team, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorize('update', $workOrder);
        return $this->storeAttachment($request, $workOrder);
    }

    public function uploadAssetAttachment(Request $request, string $current_team, Asset $asset): RedirectResponse
    {
        $this->authorize('update', $asset);
        return $this->storeAttachment($request, $asset);
    }

    public function downloadAttachment(string $current_team, Attachment $attachment)
    {
        $permission = $attachment->attachable_type === WorkOrder::class ? 'orders.view' : 'assets.view';
        abort_unless(request()->user()->canOperate(request()->user()->currentTeam, $permission), 403);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }

    public function assetQr(Request $request, string $current_team, Asset $asset)
    {
        abort_unless($request->user()->canOperate($request->user()->currentTeam, 'assets.view'), 403);
        $result = (new Builder(
            writer: new SvgWriter(),
            data: $asset->qr_code ?: route('assets.qr', ['current_team' => $request->user()->currentTeam->slug, 'asset' => $asset->id]),
            size: 280,
            margin: 12,
        ))->build();

        return response($result->getString())->header('Content-Type', $result->getMimeType());
    }

    private function storeAttachment(Request $request, WorkOrder|Asset $record): RedirectResponse
    {
        $data = $request->validate(['file' => ['required', 'file', 'max:15360', 'mimes:pdf,png,jpg,jpeg,webp,csv,txt,doc,docx,xls,xlsx']]);
        $file = $data['file'];
        $path = $file->store('teams/'.$record->team_id.'/attachments', 'local');
        Attachment::create([
            'team_id' => $record->team_id,
            'attachable_type' => $record::class,
            'attachable_id' => $record->id,
            'uploaded_by' => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        return back()->with('success', 'Archivo adjuntado correctamente.');
    }

    public function export(Request $request, string $current_team, string $type): StreamedResponse
    {
        $team = $request->user()->currentTeam;
        abort_unless($request->user()->canOperate($team, 'reports.view'), 403);
        abort_unless(in_array($type, ['work-orders', 'assets', 'inventory'], true), 404);

        return response()->streamDownload(function () use ($type): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            if ($type === 'work-orders') {
                fputcsv($output, ['Número', 'Título', 'Tipo', 'Prioridad', 'Estado', 'Activo', 'Técnico', 'Vencimiento', 'Coste'], ';');
                WorkOrder::query()->with(['asset', 'assignee'])->orderBy('number')->each(fn (WorkOrder $order) => fputcsv($output, [
                    $this->safeCell($order->number), $this->safeCell($order->title), $order->type, $order->priority, $order->status,
                    $this->safeCell($order->asset?->name), $this->safeCell($order->assignee?->name), $order->due_at?->toDateString(), $order->actual_cost,
                ], ';'));
            } elseif ($type === 'assets') {
                fputcsv($output, ['Código', 'Activo', 'Categoría', 'Ubicación', 'Estado', 'Criticidad', 'Coste'], ';');
                Asset::query()->with('location')->orderBy('code')->each(fn (Asset $asset) => fputcsv($output, [
                    $this->safeCell($asset->code), $this->safeCell($asset->name), $this->safeCell($asset->category), $this->safeCell($asset->location?->name), $asset->status, $asset->criticality, $asset->purchase_cost,
                ], ';'));
            } else {
                fputcsv($output, ['SKU', 'Artículo', 'Categoría', 'Cantidad', 'Mínimo', 'Unidad', 'Coste unidad', 'Almacén'], ';');
                InventoryItem::query()->orderBy('sku')->each(fn (InventoryItem $item) => fputcsv($output, [
                    $this->safeCell($item->sku), $this->safeCell($item->name), $this->safeCell($item->category), $item->quantity, $item->minimum_quantity, $item->unit, $item->unit_cost, $this->safeCell($item->storage_location),
                ], ';'));
            }
            fclose($output);
        }, 'nexusops-'.$type.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request)
    {
        $team = $request->user()->currentTeam;
        abort_unless($request->user()->canOperate($team, 'reports.view'), 403);

        $orders = WorkOrder::query()->with(['asset:id,name,code', 'assignee:id,name'])->latest()->limit(80)->get();
        $resolvedStatuses = WorkOrderStatus::query()->where('is_resolved', true)->pluck('key')->all() ?: ['completed'];
        $terminalStatuses = WorkOrderStatus::query()->where('is_terminal', true)->pluck('key')->all() ?: ['completed', 'cancelled'];
        $resolved = WorkOrder::query()->whereIn('status', $resolvedStatuses)->whereNotNull('resolved_at')->whereNotNull('due_at');
        $totalSla = (clone $resolved)->count();
        $sla = $totalSla ? (int) round((clone $resolved)->whereColumn('resolved_at', '<=', 'due_at')->count() / $totalSla * 100) : 100;

        return Pdf::loadView('reports.operations-pdf', [
            'team' => $team,
            'orders' => $orders,
            'assets' => Asset::query()->count(),
            'openOrders' => WorkOrder::query()->whereNotIn('status', $terminalStatuses)->count(),
            'monthlyCost' => WorkOrder::query()->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('actual_cost'),
            'lowStock' => InventoryItem::query()->whereColumn('quantity', '<=', 'minimum_quantity')->count(),
            'sla' => $sla,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape')->download('nexusops-informe-'.now()->format('Y-m-d').'.pdf');
    }

    private function safeCell(?string $value): string
    {
        return is_string($value) && preg_match('/^[=+@-]/', $value) ? "\t{$value}" : ($value ?? '');
    }
}
