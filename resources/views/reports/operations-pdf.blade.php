<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Informe de operaciones · {{ $team->name }}</title>
    <style>
        @page { margin: 27px 31px; }
        * { box-sizing: border-box; }
        body { color: #20372a; font: 10px DejaVu Sans, sans-serif; }
        .header { display: table; width: 100%; padding-bottom: 17px; border-bottom: 1px solid #dfe8e1; }
        .brand, .meta { display: table-cell; vertical-align: bottom; }
        .brand-mark { display: inline-block; width: 20px; height: 20px; margin-right: 7px; border-radius: 6px; background: #276b49; color: #fff; font-size: 13px; font-weight: bold; line-height: 20px; text-align: center; }
        .brand-name { color: #193829; font-size: 19px; font-weight: bold; letter-spacing: -1px; }
        .brand-name span { color: #599267; font-weight: normal; }
        .kicker { margin-top: 7px; color: #73877a; font-size: 8px; font-weight: bold; letter-spacing: 1.3px; text-transform: uppercase; }
        .meta { color: #84938a; font-size: 8px; line-height: 1.8; text-align: right; }
        h1 { margin: 18px 0 4px; color: #193829; font-size: 23px; letter-spacing: -.8px; }
        .subtitle { margin: 0; color: #819086; font-size: 9px; }
        .metrics { display: table; width: 100%; margin: 19px 0 18px; border-spacing: 8px 0; }
        .metric { display: table-cell; width: 25%; padding: 11px 12px; border: 1px solid #e5ece6; border-radius: 7px; background: #fbfcfb; }
        .metric small { display: block; color: #89988e; font-size: 8px; }
        .metric strong { display: block; margin-top: 5px; color: #294b36; font-size: 18px; }
        .metric strong span { font-size: 10px; }
        .section-title { margin: 0 0 9px; color: #334c3b; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th { padding: 8px 6px; border-bottom: 1px solid #dfe8e1; color: #87958c; font-size: 7px; letter-spacing: .5px; text-align: left; text-transform: uppercase; }
        td { padding: 8px 6px; border-bottom: 1px solid #edf1ed; color: #5e6d62; font-size: 8px; vertical-align: middle; }
        .number { color: #6c9073; font-size: 7px; font-weight: bold; }
        .title { display: block; margin-top: 3px; color: #3d5144; font-size: 8px; font-weight: bold; }
        .pill { display: inline-block; padding: 3px 5px; border-radius: 4px; background: #edf5ef; color: #5d8a66; font-size: 7px; }
        .priority-high, .priority-critical { background: #fbefeb; color: #b96c5b; }
        .priority-medium { background: #faf4e8; color: #a58445; }
        .priority-low { background: #eff5ef; color: #67866d; }
        .footer { position: fixed; right: 0; bottom: -8px; left: 0; padding-top: 8px; border-top: 1px solid #e7ede7; color: #98a49b; font-size: 7px; }
        .footer .right { float: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">
            <span class="brand-mark">N</span><span class="brand-name">nexus<span>ops</span></span>
            <div class="kicker">Informe de operaciones · {{ $team->name }}</div>
        </div>
        <div class="meta">Generado el {{ $generatedAt->locale('es')->translatedFormat('d F Y · H:i') }}<br>Período: {{ $generatedAt->locale('es')->translatedFormat('F Y') }}<br>Workspace privado de {{ $team->name }}</div>
    </div>
    <h1>Resumen operativo</h1>
    <p class="subtitle">Estado actual de los activos, órdenes de trabajo e inventario de la organización.</p>

    <div class="metrics">
        <div class="metric"><small>Órdenes activas</small><strong>{{ $openOrders }}</strong></div>
        <div class="metric"><small>Cumplimiento de SLA</small><strong>{{ $sla }}<span>%</span></strong></div>
        <div class="metric"><small>Activos registrados</small><strong>{{ $assets }}</strong></div>
        <div class="metric"><small>Coste del mes</small><strong>{{ number_format((float) $monthlyCost, 0, ',', '.') }}<span> €</span></strong></div>
    </div>

    <h2 class="section-title">Órdenes de trabajo recientes</h2>
    <table>
        <thead><tr><th>Orden</th><th>Activo</th><th>Prioridad</th><th>Estado</th><th>Técnico asignado</th><th>Fecha límite</th><th>Coste</th></tr></thead>
        <tbody>
            @forelse($orders as $order)
                <tr>
                    <td><span class="number">{{ $order->number }}</span><span class="title">{{ $order->title }}</span></td>
                    <td>{{ $order->asset?->name ?? 'Sin activo asociado' }}</td>
                    <td><span class="pill priority-{{ $order->priority }}">{{ ucfirst($order->priority) }}</span></td>
                    <td><span class="pill">{{ match ($order->status) { 'open' => 'Abierta', 'in_progress' => 'En curso', 'on_hold' => 'En pausa', 'completed' => 'Resuelta', 'cancelled' => 'Cancelada', default => ucfirst($order->status) } }}</span></td>
                    <td>{{ $order->assignee?->name ?? 'Sin asignar' }}</td>
                    <td>{{ $order->due_at?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ number_format((float) $order->actual_cost, 2, ',', '.') }} €</td>
                </tr>
            @empty
                <tr><td colspan="7">Todavía no hay órdenes de trabajo registradas.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer"><span>NexusOps · Gestión de operaciones y mantenimiento</span><span class="right">Documento interno · {{ $team->name }}</span></div>
</body>
</html>
