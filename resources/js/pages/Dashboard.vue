<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Activity,
    ArrowDownToLine,
    ArrowRight,
    ArrowUpRight,
    Bell,
    Boxes,
    Building2,
    CalendarDays,
    CalendarCheck,
    CalendarClock,
    ChartNoAxesCombined,
    Check,
    CheckCircle,
    ChevronDown,
    ChevronRight,
    CircleDollarSign,
    ClipboardCheck,
    ClipboardList,
    Clock3,
    Download,
    Ellipsis,
    FileText,
    Filter,
    Gauge,
    LayoutDashboard,
    LogOut,
    MapPin,
    Menu,
    Package,
    Paperclip,
    Plus,
    QrCode,
    Search,
    Send,
    Settings2,
    ShieldCheck,
    SlidersHorizontal,
    Sparkles,
    TriangleAlert,
    Truck,
    UserRound,
    UsersRound,
    Wrench,
    X,
    RotateCcw,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { nexusEcho } from '@/echo';

type WorkOrder = {
    id: number;
    number: string;
    title: string;
    description: string | null;
    type: string;
    priority: string;
    status: string;
    dueAt: string | null;
    createdAt: string;
    resolvedAt: string | null;
    actualCost: number;
    asset: { id: number; name: string; code: string } | null;
    location: string | null;
    assignee: { id: number; name: string } | null;
    comments: { id: number; body: string; user: string; createdAt: string }[];
    attachments: { id: number; name: string }[];
    history: {
        action: string;
        detail: string | null;
        user: string;
        createdAt: string;
    }[];
};
type Asset = {
    id: number;
    code: string;
    name: string;
    category: string;
    status: string;
    criticality: string;
    location: string | null;
    nextMaintenanceAt: string | null;
    purchaseCost: number;
    qrCode: string | null;
    attachments: { id: number; name: string }[];
};
type Props = {
    activeView: string;
    organization: { id: number; name: string; slug: string };
    subscription: {
        plan: string;
        status: string;
        trial_ends_at?: string | null;
    };
    statuses: {
        id: number;
        name: string;
        key: string;
        color: string;
        is_terminal: boolean;
        is_resolved: boolean;
    }[];
    stats: {
        openOrders: number;
        overdueOrders: number;
        slaPercent: number;
        avgResolutionHours: number;
        monthlyCost: number;
        assets: number;
        lowStock: number;
        maintenanceDue: number;
    };
    weekly: { label: string; orders: number; completed: number }[];
    orders: WorkOrder[];
    assets: Asset[];
    maintenancePlans: {
        id: number;
        title: string;
        asset: string;
        assetCode: string;
        nextDueAt: string;
        frequency: string;
        assignee: string | null;
        isActive: boolean;
    }[];
    inventory: {
        id: number;
        sku: string;
        name: string;
        category: string;
        quantity: number;
        minimumQuantity: number;
        unit: string;
        unitCost: number;
        storageLocation: string | null;
        supplier: string | null;
        lowStock: boolean;
    }[];
    suppliers: {
        id: number;
        name: string;
        email: string | null;
        phone: string | null;
    }[];
    locations: {
        id: number;
        name: string;
        code: string | null;
        type: string;
        parentId: number | null;
    }[];
    technicians: { id: number; name: string }[];
    members: {
        id: number;
        name: string;
        email: string;
        role: string;
        roleValue: string;
        customRoleId: number | null;
        initials: string;
    }[];
    customRoles: { id: number; name: string; permissions: string[] }[];
    recentActivity: {
        action: string;
        properties: Record<string, string>;
        user: string;
        createdAt: string;
    }[];
    stockMovements: {
        id: number;
        type: string;
        quantity: number;
        item: string;
        sku: string;
        workOrder: string | null;
        createdAt: string;
    }[];
    notifications: {
        id: string;
        title: string;
        body: string;
        url: string;
        createdAt: string;
        unread: boolean;
    }[];
    permissions: {
        ordersCreate: boolean;
        ordersUpdate: boolean;
        assetsManage: boolean;
        maintenanceManage: boolean;
        inventoryManage: boolean;
        teamManage: boolean;
    };
};

const props = defineProps<Props>();
defineOptions({ layout: null as never });
const page = usePage<any>();
const base = computed(() => `/${props.organization.slug}`);
const viewUrl = (view: string) =>
    `${base.value}/dashboard${view === 'overview' ? '' : `?view=${view}`}`;
const activeView = computed(() => props.activeView);
const mobileMenu = ref(false);
const searchTerm = ref('');
const showSearch = ref(false);
const showNotifications = ref(false);
const showOrderModal = ref(false);
const showAssetModal = ref(false);
const showLocationModal = ref(false);
const showPlanModal = ref(false);
const showStockModal = ref(false);
const showRoleModal = ref(false);
const showSupplierModal = ref(false);
const showStatusModal = ref(false);
const selectedOrder = ref<WorkOrder | null>(null);
const selectedAsset = ref<Asset | null>(null);
const assetOrders = computed(() =>
    selectedAsset.value
        ? props.orders
              .filter((order) => order.asset?.id === selectedAsset.value?.id)
              .slice(0, 8)
        : [],
);
const selectedStockItem = ref<Props['inventory'][number] | null>(null);
const orderFilter = ref('all');
const boardView = ref(false);
const toastMessage = ref('');
let toastTimeout: ReturnType<typeof setTimeout> | undefined;

const orderForm = useForm({
    title: '',
    description: '',
    asset_id: null as number | null,
    location_id: null as number | null,
    assigned_to: null as number | null,
    type: 'corrective',
    priority: 'medium',
    due_at: '',
    estimated_cost: 0,
});
const assetForm = useForm({
    name: '',
    code: '',
    category: 'Climatización',
    location_id: null as number | null,
    manufacturer: '',
    model: '',
    criticality: 'medium',
    status: 'operational',
    installed_at: '',
    purchase_cost: 0,
    notes: '',
});
const locationForm = useForm({
    name: '',
    code: '',
    type: 'building',
    parent_id: null as number | null,
    address: '',
});
const planForm = useForm({
    title: '',
    asset_id: null as number | null,
    instructions: '',
    interval_value: 1,
    interval_unit: 'month',
    next_due_at: '',
    assigned_to: null as number | null,
});
const stockForm = useForm({
    type: 'out',
    quantity: 1,
    notes: '',
    work_order_id: null as number | null,
});
const roleForm = useForm({ name: '', permissions: [] as string[] });
const supplierForm = useForm({
    name: '',
    contact_name: '',
    email: '',
    phone: '',
});
const statusForm = useForm({
    name: '',
    color: 'blue',
    is_terminal: false,
    is_resolved: false,
});
const commentForm = useForm({ body: '', is_internal: true });
const rolePermissions = [
    { key: 'orders.view', label: 'Ver órdenes' },
    { key: 'orders.create', label: 'Crear órdenes' },
    { key: 'orders.update', label: 'Gestionar órdenes' },
    { key: 'assets.view', label: 'Ver activos' },
    { key: 'assets.manage', label: 'Gestionar activos' },
    { key: 'maintenance.view', label: 'Ver preventivos' },
    { key: 'maintenance.manage', label: 'Programar preventivos' },
    { key: 'inventory.view', label: 'Ver almacén' },
    { key: 'inventory.manage', label: 'Gestionar stock' },
    { key: 'reports.view', label: 'Ver informes' },
    { key: 'team.manage', label: 'Gestionar equipo' },
];

const pageTitle = computed(
    () =>
        ({
            overview: 'Vista general',
            'work-orders': 'Órdenes de trabajo',
            assets: 'Activos e instalaciones',
            maintenance: 'Mantenimiento preventivo',
            inventory: 'Inventario y recursos',
            reports: 'Informes y analítica',
            team: 'Equipo y permisos',
            billing: 'Plan y suscripción',
        })[activeView.value] ?? 'Vista general',
);
const dateHeading = new Intl.DateTimeFormat('es-ES', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
}).format(new Date());
const authUser = computed(
    () => page.props.auth?.user ?? { name: 'Alex Morgan', email: '' },
);
const initials = computed(() =>
    authUser.value.name
        .split(' ')
        .map((word: string) => word[0])
        .slice(0, 2)
        .join('')
        .toUpperCase(),
);
const peakDay = computed(() =>
    Math.max(1, ...props.weekly.map((day) => day.orders + day.completed)),
);
const totalOrders = computed(() => props.orders.length);
const filteredOrders = computed(() =>
    props.orders.filter((order) => {
        const matchesSearch =
            !searchTerm.value ||
            [order.number, order.title, order.asset?.name, order.assignee?.name]
                .join(' ')
                .toLowerCase()
                .includes(searchTerm.value.toLowerCase());
        const matchesFilter =
            orderFilter.value === 'all' ||
            (orderFilter.value === 'open' && order.status === 'open') ||
            (orderFilter.value === 'progress' &&
                order.status === 'in_progress') ||
            (orderFilter.value === 'hold' && order.status === 'on_hold') ||
            (orderFilter.value === 'done' && isResolved(order.status));
        return matchesSearch && matchesFilter;
    }),
);
const lowStockItems = computed(() =>
    props.inventory.filter((item) => item.lowStock),
);
const duePlans = computed(() =>
    props.maintenancePlans.filter((plan) => plan.isActive).slice(0, 5),
);
const overviewOrders = computed(() => props.orders.slice(0, 5));
const statusColumns = computed(() =>
    props.statuses.map((status) => ({
        status: status.key,
        title: status.name,
        tint: status.color,
        isTerminal: status.is_terminal,
    })),
);
const calendarCursor = ref(
    new Date(new Date().getFullYear(), new Date().getMonth(), 1),
);
const selectedCalendarDay = ref(calendarDateKey(new Date()));
const calendarMonthLabel = computed(() =>
    new Intl.DateTimeFormat('es-ES', { month: 'long', year: 'numeric' }).format(
        calendarCursor.value,
    ),
);
const calendarEvents = computed(() => [
    ...props.maintenancePlans
        .filter((plan) => plan.isActive)
        .map((plan) => ({
            date: plan.nextDueAt,
            title: plan.title,
            detail: plan.asset,
            type: 'preventive',
        })),
    ...props.orders
        .filter((order) => order.type === 'preventive' && order.dueAt)
        .map((order) => ({
            date: order.dueAt!.slice(0, 10),
            title: order.title,
            detail: order.number,
            type: 'order',
        })),
]);
const calendarCells = computed(() => {
    const first = new Date(
        calendarCursor.value.getFullYear(),
        calendarCursor.value.getMonth(),
        1,
    );
    const start = new Date(first);
    start.setDate(1 - ((first.getDay() + 6) % 7));
    return Array.from({ length: 42 }, (_, index) => {
        const date = new Date(start);
        date.setDate(start.getDate() + index);
        const key = calendarDateKey(date);
        return {
            key,
            day: date.getDate(),
            inMonth: date.getMonth() === calendarCursor.value.getMonth(),
            isToday: key === calendarDateKey(new Date()),
            events: calendarEvents.value.filter((event) => event.date === key),
        };
    });
});
const selectedCalendarEvents = computed(() =>
    calendarEvents.value.filter(
        (event) => event.date === selectedCalendarDay.value,
    ),
);
const navSections: {
    title: string;
    items: { label: string; view: string; icon: any; badge?: () => number }[];
}[] = [
    {
        title: 'Workspace',
        items: [
            { label: 'Resumen', view: 'overview', icon: LayoutDashboard },
            {
                label: 'Órdenes de trabajo',
                view: 'work-orders',
                icon: ClipboardList,
                badge: () => props.stats.openOrders,
            },
            { label: 'Activos', view: 'assets', icon: Boxes },
            {
                label: 'Preventivo',
                view: 'maintenance',
                icon: CalendarCheck,
                badge: () => props.stats.maintenanceDue,
            },
            {
                label: 'Inventario',
                view: 'inventory',
                icon: Package,
                badge: () => props.stats.lowStock,
            },
        ],
    },
    {
        title: 'Gestión',
        items: [
            { label: 'Informes', view: 'reports', icon: ChartNoAxesCombined },
            { label: 'Equipo', view: 'team', icon: UsersRound },
            { label: 'Plan y uso', view: 'billing', icon: CircleDollarSign },
        ],
    },
];

const money = (value: number) =>
    new Intl.NumberFormat('es-ES', {
        style: 'currency',
        currency: 'EUR',
        maximumFractionDigits: 0,
    }).format(value || 0);
const number = (value: number) =>
    new Intl.NumberFormat('es-ES').format(value || 0);
const shortDate = (value: string | null) =>
    value
        ? new Intl.DateTimeFormat('es-ES', {
              day: 'numeric',
              month: 'short',
          }).format(new Date(value))
        : 'Sin fecha';
const timeAgo = (value: string) => {
    const hours = Math.max(
        0,
        Math.floor((Date.now() - new Date(value).getTime()) / 3_600_000),
    );
    if (hours < 1) return 'Hace unos minutos';
    if (hours < 24) return `Hace ${hours} h`;
    const days = Math.floor(hours / 24);
    return `Hace ${days} d`;
};
const statusLabel = (status: string) =>
    props.statuses.find((item) => item.key === status)?.name ??
    {
        open: 'Abierta',
        in_progress: 'En curso',
        on_hold: 'En pausa',
        completed: 'Resuelta',
        cancelled: 'Cancelada',
    }[status] ??
    status;
const statusColor = (status: string) =>
    props.statuses.find((item) => item.key === status)?.color ?? 'slate';
const isTerminal = (status: string) =>
    props.statuses.find((item) => item.key === status)?.is_terminal ??
    ['completed', 'cancelled'].includes(status);
const isResolved = (status: string) =>
    props.statuses.find((item) => item.key === status)?.is_resolved ??
    status === 'completed';
const priorityLabel = (priority: string) =>
    ({ low: 'Baja', medium: 'Media', high: 'Alta', critical: 'Crítica' })[
        priority
    ] ?? priority;
const assetStatusLabel = (status: string) =>
    ({
        operational: 'Operativo',
        attention: 'Revisión',
        out_of_service: 'Fuera de servicio',
        retired: 'Retirado',
    })[status] ?? status;
const orderDescription = (order: WorkOrder) =>
    order.description || 'Sin descripción adicional';
const planName = computed(
    () =>
        ({ free: 'Free', pro: 'Pro', enterprise: 'Enterprise' })[
            props.subscription.plan
        ] ?? 'Free',
);

function calendarDateKey(date: Date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}
function calendarDateLabel(key: string) {
    const [year, month, day] = key.split('-').map(Number);
    return new Intl.DateTimeFormat('es-ES', {
        day: 'numeric',
        month: 'long',
    }).format(new Date(year, month - 1, day));
}
function shiftCalendarMonth(amount: number) {
    calendarCursor.value = new Date(
        calendarCursor.value.getFullYear(),
        calendarCursor.value.getMonth() + amount,
        1,
    );
    selectedCalendarDay.value = calendarDateKey(calendarCursor.value);
}
function notify(message: string) {
    toastMessage.value = message;
    clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => (toastMessage.value = ''), 3200);
}
function submitOrder() {
    orderForm.post(`${base.value}/orders`, {
        preserveScroll: true,
        onSuccess: () => {
            orderForm.reset();
            showOrderModal.value = false;
            notify('Orden creada y asignada.');
        },
    });
}
function submitAsset() {
    assetForm.post(`${base.value}/assets`, {
        preserveScroll: true,
        onSuccess: () => {
            assetForm.reset();
            showAssetModal.value = false;
            notify('Activo añadido correctamente.');
        },
    });
}
function submitLocation() {
    locationForm.post(`${base.value}/locations`, {
        preserveScroll: true,
        onSuccess: () => {
            locationForm.reset();
            showLocationModal.value = false;
            notify('Ubicación añadida.');
        },
    });
}
function updateAssetStatus(asset: Asset, status: string) {
    router.patch(
        `${base.value}/assets/${asset.id}`,
        { status },
        {
            preserveScroll: true,
            onSuccess: () => notify('Estado del activo actualizado.'),
        },
    );
}
function submitPlan() {
    planForm.post(`${base.value}/maintenance`, {
        preserveScroll: true,
        onSuccess: () => {
            planForm.reset();
            showPlanModal.value = false;
            notify('Plan preventivo programado.');
        },
    });
}
function openStock(item: Props['inventory'][number], type = 'out') {
    selectedStockItem.value = item;
    stockForm.reset();
    stockForm.type = type;
    showStockModal.value = true;
}
function submitStock() {
    if (!selectedStockItem.value) return;
    stockForm.post(
        `${base.value}/inventory/${selectedStockItem.value.id}/movements`,
        {
            preserveScroll: true,
            onSuccess: () => {
                showStockModal.value = false;
                notify(
                    stockForm.type === 'in'
                        ? 'Entrada registrada.'
                        : 'Salida registrada.',
                );
            },
        },
    );
}
function submitRole() {
    roleForm.permissions = [...roleForm.permissions];
    roleForm.post(`${base.value}/roles`, {
        preserveScroll: true,
        onSuccess: () => {
            roleForm.reset();
            showRoleModal.value = false;
            notify('Rol personalizado creado.');
        },
    });
}
function submitSupplier() {
    supplierForm.post(`${base.value}/suppliers`, {
        preserveScroll: true,
        onSuccess: () => {
            supplierForm.reset();
            showSupplierModal.value = false;
            notify('Proveedor añadido.');
        },
    });
}
function submitStatus() {
    if (statusForm.is_resolved) statusForm.is_terminal = true;
    statusForm.post(`${base.value}/work-order-statuses`, {
        preserveScroll: true,
        onSuccess: () => {
            statusForm.reset();
            showStatusModal.value = false;
            notify('Estado personalizado añadido.');
        },
    });
}
function submitComment() {
    if (!selectedOrder.value) return;
    commentForm.post(
        `${base.value}/orders/${selectedOrder.value.id}/comments`,
        {
            preserveScroll: true,
            onSuccess: () => {
                commentForm.reset();
                notify('Comentario añadido.');
            },
        },
    );
}
function changeStatus(order: WorkOrder, status: string) {
    router.patch(
        `${base.value}/orders/${order.id}`,
        { status },
        {
            preserveScroll: true,
            onSuccess: () => notify('Estado de la orden actualizado.'),
        },
    );
}
function changeMemberRole(member: Props['members'][number], event: Event) {
    const value = (event.target as HTMLSelectElement).value;
    const data = value.startsWith('custom:')
        ? { custom_role_id: Number(value.slice(7)) }
        : { role: value, custom_role_id: null };
    router.patch(`${base.value}/members/${member.id}/role`, data, {
        preserveScroll: true,
        onSuccess: () => notify('Permisos del miembro actualizados.'),
    });
}
function choosePlan(plan: string) {
    router.patch(
        `${base.value}/subscription`,
        { plan },
        {
            preserveScroll: true,
            onSuccess: () => notify(`Plan ${plan} seleccionado.`),
        },
    );
}
function uploadFile(event: Event, kind: 'orders' | 'assets', id: number) {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (!file) return;
    const form = useForm({ file });
    form.post(`${base.value}/${kind}/${id}/attachments`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => notify('Archivo adjuntado.'),
    });
    (event.target as HTMLInputElement).value = '';
}
function moveOrder(event: DragEvent, status: string) {
    const id = Number(event.dataTransfer?.getData('text/plain'));
    const order = props.orders.find((item) => item.id === id);
    if (order && order.status !== status) changeStatus(order, status);
}
function switchWorkspace(event: Event) {
    const slug = (event.target as HTMLSelectElement).value;
    if (!slug || slug === props.organization.slug) return;
    router.post(
        `/settings/teams/${slug}/switch`,
        {},
        { onSuccess: () => router.visit(`/${slug}/dashboard`) },
    );
}
function logout() {
    router.post('/logout');
}
function exportCsv(type: string) {
    window.location.href = `${base.value}/export/${type}`;
}
function exportPdf() {
    window.location.href = `${base.value}/reports/operations.pdf`;
}
function printAssetLabel() {
    window.print();
}
function scrollToLowStock() {
    document
        .getElementById('low-stock-table')
        ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}
function scrollToCalendar() {
    document
        .getElementById('intervention-calendar')
        ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}
function openNotification(notification: Props['notifications'][number]) {
    const visit = () => {
        showNotifications.value = false;
        router.visit(notification.url);
    };
    if (!notification.unread) return visit();
    router.patch(
        `${base.value}/notifications/read`,
        { ids: [notification.id] },
        { preserveScroll: true, onSuccess: visit },
    );
}

watch(
    () => props.activeView,
    () => {
        mobileMenu.value = false;
        searchTerm.value = '';
    },
);
watch(
    () => props.orders,
    (orders) => {
        if (selectedOrder.value)
            selectedOrder.value =
                orders.find((order) => order.id === selectedOrder.value?.id) ??
                null;
    },
);
watch(
    () => props.assets,
    (assets) => {
        if (selectedAsset.value)
            selectedAsset.value =
                assets.find((asset) => asset.id === selectedAsset.value?.id) ??
                null;
    },
);
onMounted(() => {
    const channel = nexusEcho?.private(`teams.${props.organization.id}`);
    channel
        ?.listen('.work-order.created', (event: { number: string }) => {
            notify(`Nueva orden ${event.number} en el workspace.`);
            router.reload({
                only: ['stats', 'orders', 'weekly', 'recentActivity'],
            });
        })
        .listen('.work-order.status-changed', (event: { number: string }) => {
            notify(`Se ha actualizado la orden ${event.number}.`);
            router.reload({
                only: ['stats', 'orders', 'weekly', 'recentActivity'],
            });
        });
});
onBeforeUnmount(() => nexusEcho?.leave(`teams.${props.organization.id}`));
</script>

<template>
    <Head :title="`${pageTitle} · NexusOps`" />
    <div class="nexus-shell" :class="{ 'mobile-menu-open': mobileMenu }">
        <div
            v-if="mobileMenu"
            class="sidebar-scrim"
            @click="mobileMenu = false"
        />
        <aside class="nexus-sidebar">
            <div class="brand-row">
                <Link
                    :href="viewUrl('overview')"
                    class="brand-mark"
                    aria-label="NexusOps, inicio"
                >
                    <span class="brand-icon"
                        ><span /><span /><span /><span
                    /></span>
                    <span class="brand-word">nexus<span>ops</span></span>
                </Link>
                <button
                    class="icon-button sidebar-close"
                    aria-label="Cerrar menú"
                    @click="mobileMenu = false"
                >
                    <X :size="18" />
                </button>
            </div>

            <label class="workspace-switcher">
                <span class="workspace-avatar"><Building2 :size="16" /></span>
                <span class="workspace-copy"
                    ><small>ORGANIZACIÓN</small
                    ><strong>{{ organization.name }}</strong></span
                >
                <ChevronDown :size="15" />
                <select
                    aria-label="Cambiar organización"
                    @change="switchWorkspace"
                >
                    <option :value="organization.slug" selected>
                        {{ organization.name }}
                    </option>
                    <option
                        v-for="team in $page.props.teams"
                        :key="team.id"
                        :value="team.slug"
                    >
                        {{ team.name }}
                    </option>
                </select>
            </label>

            <div class="sidebar-scroll">
                <nav
                    v-for="group in navSections"
                    :key="group.title"
                    class="nav-group"
                    :aria-label="group.title"
                >
                    <p class="nav-group-title">{{ group.title }}</p>
                    <Link
                        v-for="item in group.items"
                        :key="item.view"
                        :href="viewUrl(item.view)"
                        class="nav-item"
                        :class="{ active: activeView === item.view }"
                    >
                        <component
                            :is="item.icon"
                            :size="17"
                            :stroke-width="1.8"
                        />
                        <span>{{ item.label }}</span>
                        <span
                            v-if="item.badge?.()"
                            class="nav-count"
                            :class="{
                                alert:
                                    item.view === 'inventory' &&
                                    stats.lowStock > 0,
                            }"
                            >{{ item.badge() }}</span
                        >
                    </Link>
                </nav>

                <div class="sidebar-site-card">
                    <div class="site-card-top">
                        <span class="site-pulse" /> <span>OPERACIÓN ACTIVA</span
                        ><Ellipsis :size="16" />
                    </div>
                    <strong>Nova Center</strong>
                    <span class="site-location"
                        ><MapPin :size="13" /> Barcelona · 4 edificios</span
                    >
                    <div class="site-card-meter">
                        <span :style="{ width: `${stats.slaPercent}%` }" />
                    </div>
                    <div class="site-card-foot">
                        <span>Rendimiento SLA</span
                        ><b>{{ stats.slaPercent }}%</b>
                    </div>
                </div>
            </div>

            <div class="sidebar-bottom">
                <div class="plan-mini">
                    <div class="plan-mini-icon"><Sparkles :size="15" /></div>
                    <div>
                        <span>PLAN {{ planName.toUpperCase() }}</span
                        ><small>{{
                            subscription.trial_ends_at
                                ? 'Prueba activa'
                                : 'Plan de organización'
                        }}</small>
                    </div>
                    <Link
                        :href="viewUrl('billing')"
                        class="plan-mini-link"
                        aria-label="Ver plan"
                        ><ArrowUpRight :size="15"
                    /></Link>
                </div>
                <div class="user-mini">
                    <div class="user-avatar">{{ initials }}</div>
                    <div class="user-mini-copy">
                        <strong>{{ authUser.name }}</strong
                        ><span>{{ authUser.email }}</span>
                    </div>
                    <button
                        class="icon-button logout-button"
                        aria-label="Cerrar sesión"
                        title="Cerrar sesión"
                        @click="logout"
                    >
                        <LogOut :size="15" />
                    </button>
                </div>
            </div>
        </aside>

        <div class="nexus-main">
            <header class="topbar">
                <button
                    class="icon-button mobile-menu-button"
                    aria-label="Abrir menú"
                    @click="mobileMenu = true"
                >
                    <Menu :size="20" />
                </button>
                <div class="breadcrumbs">
                    <span>Workspace</span><ChevronRight :size="14" /><strong>{{
                        pageTitle
                    }}</strong>
                </div>
                <div class="topbar-actions">
                    <button
                        class="global-search"
                        @click="showSearch = !showSearch"
                    >
                        <Search :size="16" /><span>Buscar en NexusOps</span
                        ><kbd>⌘ K</kbd>
                    </button>
                    <button
                        class="icon-button topbar-bell"
                        aria-label="Notificaciones"
                        @click="showNotifications = !showNotifications"
                    >
                        <Bell :size="18" /><i
                            v-if="
                                notifications.some(
                                    (notification) => notification.unread,
                                )
                            "
                        />
                    </button>
                    <button class="topbar-avatar" aria-label="Abrir perfil">
                        {{ initials }}
                    </button>
                </div>
                <div v-if="showNotifications" class="notification-popover">
                    <div class="popover-title">
                        <strong>Notificaciones</strong
                        ><button @click="showNotifications = false">
                            <X :size="15" />
                        </button>
                    </div>
                    <button
                        v-for="notification in notifications"
                        :key="notification.id"
                        class="notification-entry"
                        :class="{ unread: notification.unread }"
                        @click="openNotification(notification)"
                    >
                        <span
                            class="notif-dot"
                            :class="
                                notification.title.includes('Mantenimiento')
                                    ? 'mint'
                                    : 'coral'
                            "
                        /><span
                            ><b>{{ notification.title }}</b
                            ><small
                                >{{ notification.body }} ·
                                {{ timeAgo(notification.createdAt) }}</small
                            ></span
                        >
                    </button>
                    <div
                        v-if="notifications.length === 0"
                        class="notification-empty"
                    >
                        No hay notificaciones para esta organización.
                    </div>
                    <button
                        class="notification-action"
                        @click="showNotifications = false"
                    >
                        Cerrar <ArrowRight :size="14" />
                    </button>
                </div>
            </header>

            <main class="page-area">
                <div
                    v-if="activeView === 'overview'"
                    class="page-content overview-page"
                >
                    <section class="page-heading-row">
                        <div>
                            <div class="page-kicker">
                                <span class="live-indicator" />
                                {{ dateHeading }}
                            </div>
                            <h1>
                                Buenos días, {{ authUser.name.split(' ')[0] }}
                                <span class="wave">✳</span>
                            </h1>
                            <p>
                                Esto es lo que está pasando en
                                {{ organization.name }} hoy.
                            </p>
                        </div>
                        <div class="heading-actions">
                            <button
                                class="button secondary-button"
                                @click="exportCsv('work-orders')"
                            >
                                <ArrowDownToLine :size="16" /> Exportar</button
                            ><button
                                v-if="permissions.ordersCreate"
                                class="button primary-button"
                                @click="showOrderModal = true"
                            >
                                <Plus :size="17" /> Nueva orden
                            </button>
                        </div>
                    </section>

                    <section
                        class="kpi-grid"
                        aria-label="Indicadores principales"
                    >
                        <article class="kpi-card">
                            <div class="kpi-top">
                                <span>Órdenes abiertas</span
                                ><span class="kpi-icon blue"
                                    ><ClipboardList :size="17"
                                /></span>
                            </div>
                            <div class="kpi-value-row">
                                <strong>{{ number(stats.openOrders) }}</strong
                                ><span class="kpi-trend positive"
                                    ><ArrowUpRight :size="14" /> 8,4%</span
                                >
                            </div>
                            <div class="kpi-foot">
                                <span class="kpi-microbars"
                                    ><i
                                        v-for="(height, index) in [
                                            12, 17, 14, 21, 18, 24, 19, 30, 23,
                                            28, 34, 29,
                                        ]"
                                        :key="index"
                                        :style="{
                                            height: `${height}px`,
                                        }" /></span
                                ><span>vs. mes anterior</span>
                            </div>
                        </article>
                        <article class="kpi-card">
                            <div class="kpi-top">
                                <span>SLA cumplido</span
                                ><span class="kpi-icon green"
                                    ><Gauge :size="17"
                                /></span>
                            </div>
                            <div class="kpi-value-row">
                                <strong
                                    >{{ stats.slaPercent
                                    }}<small>%</small></strong
                                ><span class="kpi-trend positive"
                                    ><ArrowUpRight :size="14" /> 2,1%</span
                                >
                            </div>
                            <div class="kpi-progress">
                                <span
                                    :style="{ width: `${stats.slaPercent}%` }"
                                />
                            </div>
                            <div class="kpi-foot kpi-foot-between">
                                <span>Objetivo mensual</span><b>90%</b>
                            </div>
                        </article>
                        <article class="kpi-card">
                            <div class="kpi-top">
                                <span>Tiempo de resolución</span
                                ><span class="kpi-icon amber"
                                    ><Clock3 :size="17"
                                /></span>
                            </div>
                            <div class="kpi-value-row">
                                <strong
                                    >{{ stats.avgResolutionHours
                                    }}<small>h</small></strong
                                ><span class="kpi-trend positive"
                                    ><ArrowDownToLine :size="14" /> 12%</span
                                >
                            </div>
                            <div class="kpi-foot">
                                <span class="foot-dot green-dot" />
                                <span>12% más rápido este mes</span>
                            </div>
                        </article>
                        <article class="kpi-card">
                            <div class="kpi-top">
                                <span>Coste del mes</span
                                ><span class="kpi-icon violet"
                                    ><CircleDollarSign :size="17"
                                /></span>
                            </div>
                            <div class="kpi-value-row">
                                <strong>{{ money(stats.monthlyCost) }}</strong
                                ><span class="kpi-trend negative"
                                    ><ArrowUpRight :size="14" /> 4,2%</span
                                >
                            </div>
                            <div class="kpi-foot">
                                <span>Presupuesto mensual</span
                                ><b class="budget-value">{{ money(18000) }}</b>
                            </div>
                        </article>
                    </section>

                    <section class="overview-grid">
                        <article class="panel performance-panel">
                            <div class="panel-heading">
                                <div>
                                    <div class="panel-title-line">
                                        <h2>Ritmo de trabajo</h2>
                                        <span class="live-tag"
                                            ><i /> ÚLTIMOS 7 DÍAS</span
                                        >
                                    </div>
                                    <p>Órdenes registradas y completadas</p>
                                </div>
                                <button
                                    class="icon-button subtle-action"
                                    aria-label="Más opciones"
                                >
                                    <Ellipsis :size="18" />
                                </button>
                            </div>
                            <div class="chart-legend">
                                <span
                                    ><i class="legend-square primary" /> Nuevas
                                    órdenes</span
                                ><span
                                    ><i class="legend-square secondary" />
                                    Resueltas</span
                                ><button>
                                    <span>Esta semana</span
                                    ><ChevronDown :size="14" />
                                </button>
                            </div>
                            <div class="bar-chart">
                                <div class="chart-y-axis">
                                    <span>20</span><span>15</span><span>10</span
                                    ><span>5</span><span>0</span>
                                </div>
                                <div class="chart-body">
                                    <div class="chart-guides">
                                        <i /><i /><i /><i /><i />
                                    </div>
                                    <div
                                        v-for="day in weekly"
                                        :key="day.label"
                                        class="chart-day"
                                    >
                                        <div class="bar-pair">
                                            <span
                                                class="chart-bar new-bar"
                                                :style="{
                                                    height: `${Math.max(8, (day.orders / peakDay) * 100)}%`,
                                                }"
                                            /><span
                                                class="chart-bar resolved-bar"
                                                :style="{
                                                    height: `${Math.max(8, (day.completed / peakDay) * 100)}%`,
                                                }"
                                            />
                                        </div>
                                        <small>{{ day.label }}</small>
                                    </div>
                                </div>
                            </div>
                        </article>

                        <article class="panel sla-panel">
                            <div class="panel-heading">
                                <div>
                                    <h2>Salud operativa</h2>
                                    <p>Estado de los servicios</p>
                                </div>
                                <span class="health-pill"
                                    ><i /> Todo en orden</span
                                >
                            </div>
                            <div class="health-main">
                                <div
                                    class="health-ring"
                                    :style="{
                                        '--ring': `${Math.min(stats.slaPercent, 100)}%`,
                                    }"
                                >
                                    <div>
                                        <b>{{ stats.slaPercent }}%</b
                                        ><span>salud global</span>
                                    </div>
                                </div>
                                <div class="health-summary">
                                    <strong>Buen ritmo esta semana</strong
                                    ><span
                                        >El equipo está cumpliendo los tiempos
                                        acordados.</span
                                    >
                                    <div class="health-mini-stat">
                                        <b>{{ stats.openOrders }}</b
                                        ><small>órdenes activas</small>
                                    </div>
                                </div>
                            </div>
                            <div class="health-breakdown">
                                <div>
                                    <span
                                        ><i class="health-dot green-dot" />
                                        Dentro del SLA</span
                                    ><b>{{ stats.slaPercent }}%</b>
                                </div>
                                <div>
                                    <span
                                        ><i class="health-dot coral-dot" />
                                        Fuera de plazo</span
                                    ><b>{{ stats.overdueOrders }}</b>
                                </div>
                                <div>
                                    <span
                                        ><i class="health-dot amber-dot" />
                                        Preventivos próximos</span
                                    ><b>{{ stats.maintenanceDue }}</b>
                                </div>
                            </div>
                        </article>
                    </section>

                    <section class="overview-grid lower-grid">
                        <article class="panel table-panel">
                            <div class="panel-heading">
                                <div>
                                    <div class="panel-title-line">
                                        <h2>Órdenes recientes</h2>
                                        <span class="table-count">{{
                                            totalOrders
                                        }}</span>
                                    </div>
                                    <p>Actividad reciente de tu equipo</p>
                                </div>
                                <Link
                                    :href="viewUrl('work-orders')"
                                    class="panel-link"
                                    >Ver todas <ArrowRight :size="14"
                                /></Link>
                            </div>
                            <div class="table-wrap">
                                <table class="data-table compact-table">
                                    <thead>
                                        <tr>
                                            <th>Orden</th>
                                            <th>Activo</th>
                                            <th>Prioridad</th>
                                            <th>Técnico</th>
                                            <th>Estado</th>
                                            <th />
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr
                                            v-for="order in overviewOrders"
                                            :key="order.id"
                                            @click="selectedOrder = order"
                                        >
                                            <td>
                                                <span class="order-number">{{
                                                    order.number
                                                }}</span
                                                ><b class="order-title">{{
                                                    order.title
                                                }}</b>
                                            </td>
                                            <td>
                                                <span class="asset-cell">{{
                                                    order.asset?.name ??
                                                    order.location ??
                                                    'Sin ubicación'
                                                }}</span>
                                            </td>
                                            <td>
                                                <span
                                                    class="priority-pill"
                                                    :class="order.priority"
                                                    ><i />{{
                                                        priorityLabel(
                                                            order.priority,
                                                        )
                                                    }}</span
                                                >
                                            </td>
                                            <td>
                                                <span class="table-person"
                                                    ><span
                                                        class="person-avatar"
                                                        >{{
                                                            order.assignee?.name
                                                                ?.split(' ')
                                                                .map(
                                                                    (n) => n[0],
                                                                )
                                                                .join('') ?? '—'
                                                        }}</span
                                                    >{{
                                                        order.assignee?.name ??
                                                        'Sin asignar'
                                                    }}</span
                                                >
                                            </td>
                                            <td>
                                                <span
                                                    class="status-pill"
                                                    :class="[
                                                        order.status,
                                                        statusColor(
                                                            order.status,
                                                        ),
                                                    ]"
                                                    >{{
                                                        statusLabel(
                                                            order.status,
                                                        )
                                                    }}</span
                                                >
                                            </td>
                                            <td>
                                                <button
                                                    class="icon-button row-menu"
                                                    aria-label="Ver orden"
                                                >
                                                    <ArrowUpRight :size="15" />
                                                </button>
                                            </td>
                                        </tr>
                                        <tr v-if="overviewOrders.length === 0">
                                            <td colspan="6" class="empty-row">
                                                Todavía no hay órdenes. Crea la
                                                primera para empezar.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </article>

                        <article class="panel maintenance-panel">
                            <div class="panel-heading">
                                <div>
                                    <div class="panel-title-line">
                                        <h2>Próximos preventivos</h2>
                                        <span class="calendar-count">{{
                                            stats.maintenanceDue
                                        }}</span>
                                    </div>
                                    <p>Mantenimiento programado</p>
                                </div>
                                <Link
                                    :href="viewUrl('maintenance')"
                                    class="panel-link icon-only-link"
                                    aria-label="Ver mantenimiento"
                                    ><ArrowRight :size="16"
                                /></Link>
                            </div>
                            <div v-if="duePlans.length" class="upcoming-list">
                                <div
                                    v-for="plan in duePlans"
                                    :key="plan.id"
                                    class="upcoming-item"
                                >
                                    <div class="upcoming-date">
                                        <b>{{
                                            new Date(plan.nextDueAt).getDate()
                                        }}</b
                                        ><span>{{
                                            new Intl.DateTimeFormat('es-ES', {
                                                month: 'short',
                                            })
                                                .format(
                                                    new Date(plan.nextDueAt),
                                                )
                                                .replace('.', '')
                                        }}</span>
                                    </div>
                                    <div class="upcoming-copy">
                                        <b>{{ plan.title }}</b
                                        ><span
                                            >{{ plan.asset }} ·
                                            {{ plan.assetCode }}</span
                                        ><small
                                            ><CalendarClock :size="12" /> Cada
                                            {{ plan.frequency }}</small
                                        >
                                    </div>
                                    <span
                                        class="upcoming-state"
                                        :class="
                                            new Date(plan.nextDueAt) <
                                            new Date()
                                                ? 'late'
                                                : ''
                                        "
                                        >{{
                                            new Date(plan.nextDueAt) <
                                            new Date()
                                                ? 'Atrasado'
                                                : 'Programado'
                                        }}</span
                                    >
                                </div>
                            </div>
                            <div v-else class="empty-state small-empty">
                                <CalendarCheck :size="21" /><b>Agenda al día</b
                                ><span>No hay preventivos pendientes.</span>
                            </div>
                            <button
                                v-if="permissions.maintenanceManage"
                                class="add-maintenance"
                                @click="showPlanModal = true"
                            >
                                <Plus :size="15" /> Programar mantenimiento
                            </button>
                        </article>
                    </section>

                    <section class="bottom-note">
                        <div class="note-icon"><Sparkles :size="15" /></div>
                        <span
                            ><b>Un pequeño recordatorio:</b>
                            {{ stats.lowStock }} referencias necesitan
                            reposición y hay {{ stats.overdueOrders }} órdenes
                            fuera de plazo.</span
                        ><Link
                            :href="
                                viewUrl(
                                    stats.lowStock
                                        ? 'inventory'
                                        : 'work-orders',
                                )
                            "
                            >Revisar <ArrowRight :size="14"
                        /></Link>
                    </section>
                </div>

                <div
                    v-else-if="activeView === 'work-orders'"
                    class="page-content module-page"
                >
                    <section class="page-heading-row module-heading">
                        <div>
                            <div class="page-kicker">
                                <span class="kicker-square"
                                    ><ClipboardList :size="13"
                                /></span>
                                OPERACIONES ·
                                {{ number(stats.openOrders) }} ACTIVAS
                            </div>
                            <h1>Órdenes de trabajo</h1>
                            <p>
                                Centraliza las incidencias, prioridades y tareas
                                de mantenimiento de tu equipo.
                            </p>
                        </div>
                        <div class="heading-actions">
                            <button
                                class="button secondary-button"
                                @click="boardView = !boardView"
                            >
                                <SlidersHorizontal :size="15" />
                                {{
                                    boardView
                                        ? 'Vista de lista'
                                        : 'Vista Kanban'
                                }}</button
                            ><button
                                v-if="permissions.ordersCreate"
                                class="button primary-button"
                                @click="showOrderModal = true"
                            >
                                <Plus :size="17" /> Crear orden
                            </button>
                        </div>
                    </section>
                    <div class="module-toolbar">
                        <div class="filter-tabs">
                            <button
                                v-for="tab in [
                                    { id: 'all', label: 'Todas' },
                                    { id: 'open', label: 'Abiertas' },
                                    { id: 'progress', label: 'En curso' },
                                    { id: 'hold', label: 'En pausa' },
                                    { id: 'done', label: 'Resueltas' },
                                ]"
                                :key="tab.id"
                                :class="{ selected: orderFilter === tab.id }"
                                @click="orderFilter = tab.id"
                            >
                                {{ tab.label }}
                                <span>{{
                                    tab.id === 'all'
                                        ? totalOrders
                                        : filteredOrders.length
                                }}</span>
                            </button>
                        </div>
                        <div class="toolbar-search">
                            <Search :size="15" /><input
                                v-model="searchTerm"
                                placeholder="Buscar orden, activo o técnico"
                            /><button aria-label="Filtrar">
                                <Filter :size="15" />
                            </button>
                        </div>
                    </div>
                    <div v-if="!boardView" class="panel module-table-panel">
                        <div class="table-wrap">
                            <table class="data-table orders-table">
                                <thead>
                                    <tr>
                                        <th>
                                            <input
                                                type="checkbox"
                                                aria-label="Seleccionar todo"
                                            />
                                        </th>
                                        <th>Orden de trabajo</th>
                                        <th>Activo / ubicación</th>
                                        <th>Prioridad</th>
                                        <th>Técnico</th>
                                        <th>Vencimiento</th>
                                        <th>Estado</th>
                                        <th />
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="order in filteredOrders"
                                        :key="order.id"
                                        @click="selectedOrder = order"
                                    >
                                        <td>
                                            <input
                                                type="checkbox"
                                                :aria-label="`Seleccionar ${order.number}`"
                                                @click.stop
                                            />
                                        </td>
                                        <td>
                                            <div class="order-ident">
                                                <span
                                                    class="order-type-icon"
                                                    :class="order.type"
                                                    ><Wrench
                                                        v-if="
                                                            order.type ===
                                                            'corrective'
                                                        "
                                                        :size="
                                                            15
                                                        " /><CalendarCheck
                                                        v-else
                                                        :size="15" /></span
                                                ><span
                                                    ><b>{{ order.title }}</b
                                                    ><small
                                                        >{{ order.number }} ·
                                                        {{
                                                            shortDate(
                                                                order.createdAt,
                                                            )
                                                        }}</small
                                                    ></span
                                                >
                                            </div>
                                        </td>
                                        <td>
                                            <b class="cell-main">{{
                                                order.asset?.name ??
                                                order.location ??
                                                'Sin ubicación'
                                            }}</b
                                            ><small class="cell-sub">{{
                                                order.asset?.code ?? '—'
                                            }}</small>
                                        </td>
                                        <td>
                                            <span
                                                class="priority-pill"
                                                :class="order.priority"
                                                ><i />{{
                                                    priorityLabel(
                                                        order.priority,
                                                    )
                                                }}</span
                                            >
                                        </td>
                                        <td>
                                            <span class="table-person"
                                                ><span class="person-avatar">{{
                                                    order.assignee?.name
                                                        ?.split(' ')
                                                        .map((n) => n[0])
                                                        .join('') ?? '—'
                                                }}</span
                                                >{{
                                                    order.assignee?.name ??
                                                    'Sin asignar'
                                                }}</span
                                            >
                                        </td>
                                        <td>
                                            <span
                                                class="due-date"
                                                :class="{
                                                    overdue:
                                                        order.dueAt &&
                                                        new Date(order.dueAt) <
                                                            new Date() &&
                                                        !isTerminal(
                                                            order.status,
                                                        ),
                                                }"
                                                ><CalendarClock :size="14" />{{
                                                    shortDate(order.dueAt)
                                                }}</span
                                            >
                                        </td>
                                        <td>
                                            <select
                                                v-if="permissions.ordersUpdate"
                                                class="status-select"
                                                :class="[
                                                    order.status,
                                                    statusColor(order.status),
                                                ]"
                                                :value="order.status"
                                                @click.stop
                                                @change="
                                                    changeStatus(
                                                        order,
                                                        (
                                                            $event.target as HTMLSelectElement
                                                        ).value,
                                                    )
                                                "
                                            >
                                                <option
                                                    v-for="status in statuses"
                                                    :key="status.id"
                                                    :value="status.key"
                                                >
                                                    {{ status.name }}
                                                </option></select
                                            ><span
                                                v-else
                                                class="status-pill"
                                                :class="[
                                                    order.status,
                                                    statusColor(order.status),
                                                ]"
                                                >{{
                                                    statusLabel(order.status)
                                                }}</span
                                            >
                                        </td>
                                        <td>
                                            <button
                                                class="icon-button row-menu"
                                                aria-label="Ver detalle"
                                            >
                                                <ArrowUpRight :size="15" />
                                            </button>
                                        </td>
                                    </tr>
                                    <tr v-if="filteredOrders.length === 0">
                                        <td colspan="8" class="empty-row">
                                            No hay órdenes que coincidan con
                                            esta búsqueda.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="table-pagination">
                            <span
                                >Mostrando <b>{{ filteredOrders.length }}</b> de
                                <b>{{ totalOrders }}</b> órdenes</span
                            >
                            <div>
                                <button disabled>Anterior</button
                                ><button class="page-current">1</button
                                ><button disabled>Siguiente</button>
                            </div>
                        </div>
                    </div>
                    <div v-else class="kanban-grid">
                        <section
                            v-for="column in statusColumns"
                            :key="column.status"
                            class="kanban-column"
                            @dragover.prevent
                            @drop="moveOrder($event, column.status)"
                        >
                            <div class="kanban-heading">
                                <span
                                    class="kanban-dot"
                                    :class="column.tint"
                                /><b>{{ column.title }}</b
                                ><span>{{
                                    filteredOrders.filter(
                                        (order) =>
                                            order.status === column.status,
                                    ).length
                                }}</span
                                ><button><Plus :size="14" /></button>
                            </div>
                            <article
                                v-for="order in filteredOrders.filter(
                                    (item) => item.status === column.status,
                                )"
                                :key="order.id"
                                draggable="true"
                                class="kanban-card"
                                @dragstart="
                                    (event) =>
                                        event.dataTransfer?.setData(
                                            'text/plain',
                                            String(order.id),
                                        )
                                "
                                @click="selectedOrder = order"
                            >
                                <div class="kanban-card-top">
                                    <span class="order-number">{{
                                        order.number
                                    }}</span
                                    ><span
                                        class="priority-pill"
                                        :class="order.priority"
                                        ><i
                                    /></span>
                                </div>
                                <h3>{{ order.title }}</h3>
                                <p>
                                    {{
                                        order.asset?.name ??
                                        order.location ??
                                        'Sin ubicación'
                                    }}
                                </p>
                                <div class="kanban-card-foot">
                                    <span class="table-person"
                                        ><span class="person-avatar">{{
                                            order.assignee?.name
                                                ?.split(' ')
                                                .map((n) => n[0])
                                                .join('') ?? '?'
                                        }}</span
                                        >{{
                                            order.assignee?.name ??
                                            'Sin asignar'
                                        }}</span
                                    ><span class="due-date"
                                        ><CalendarClock :size="13" />{{
                                            shortDate(order.dueAt)
                                        }}</span
                                    >
                                </div>
                            </article>
                            <button
                                v-if="
                                    column.status === statuses[0]?.key &&
                                    permissions.ordersCreate
                                "
                                class="kanban-add"
                                @click="showOrderModal = true"
                            >
                                <Plus :size="14" /> Añadir orden
                            </button>
                        </section>
                    </div>
                </div>

                <div
                    v-else-if="activeView === 'assets'"
                    class="page-content module-page"
                >
                    <section class="page-heading-row module-heading">
                        <div>
                            <div class="page-kicker">
                                <span class="kicker-square"
                                    ><Boxes :size="13"
                                /></span>
                                ACTIVOS ·
                                {{ number(assets.length) }} REGISTRADOS
                            </div>
                            <h1>Activos e instalaciones</h1>
                            <p>
                                Un registro vivo de tus equipos, ubicaciones e
                                historial operativo.
                            </p>
                        </div>
                        <div class="heading-actions">
                            <button
                                class="button secondary-button"
                                @click="exportCsv('assets')"
                            >
                                <Download :size="15" /> Exportar</button
                            ><button
                                v-if="permissions.assetsManage"
                                class="button secondary-button"
                                @click="showLocationModal = true"
                            >
                                <MapPin :size="15" /> Ubicación</button
                            ><button
                                v-if="permissions.assetsManage"
                                class="button primary-button"
                                @click="showAssetModal = true"
                            >
                                <Plus :size="17" /> Añadir activo
                            </button>
                        </div>
                    </section>
                    <div class="asset-summary-row">
                        <div class="asset-summary-card">
                            <span class="asset-summary-icon green"
                                ><CheckCircle :size="16" /></span
                            ><span
                                ><small>Operativos</small
                                ><b>{{
                                    assets.filter(
                                        (a) => a.status === 'operational',
                                    ).length
                                }}</b></span
                            >
                        </div>
                        <div class="asset-summary-card">
                            <span class="asset-summary-icon amber"
                                ><TriangleAlert :size="16" /></span
                            ><span
                                ><small>Requieren atención</small
                                ><b>{{
                                    assets.filter(
                                        (a) =>
                                            a.status === 'attention' ||
                                            a.status === 'out_of_service',
                                    ).length
                                }}</b></span
                            >
                        </div>
                        <div class="asset-summary-card">
                            <span class="asset-summary-icon blue"
                                ><MapPin :size="16" /></span
                            ><span
                                ><small>Ubicaciones</small
                                ><b>{{ locations.length }}</b></span
                            >
                        </div>
                        <div class="asset-summary-card">
                            <span class="asset-summary-icon violet"
                                ><QrCode :size="16" /></span
                            ><span
                                ><small>Con código QR</small
                                ><b>{{
                                    assets.filter((a) => a.qrCode).length
                                }}</b></span
                            >
                        </div>
                    </div>
                    <div class="module-toolbar asset-toolbar">
                        <div class="toolbar-search">
                            <Search :size="15" /><input
                                v-model="searchTerm"
                                placeholder="Buscar por nombre, código o categoría"
                            /><button><Filter :size="15" /></button>
                        </div>
                        <span class="toolbar-hint"
                            >{{ assets.length }} activos · ordenados por
                            código</span
                        >
                    </div>
                    <div class="panel module-table-panel">
                        <div class="table-wrap">
                            <table class="data-table asset-table">
                                <thead>
                                    <tr>
                                        <th>Activo</th>
                                        <th>Categoría</th>
                                        <th>Ubicación</th>
                                        <th>Estado</th>
                                        <th>Criticidad</th>
                                        <th>Próximo preventivo</th>
                                        <th>QR</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="asset in assets.filter((item) =>
                                            [
                                                item.name,
                                                item.code,
                                                item.category,
                                            ]
                                                .join(' ')
                                                .toLowerCase()
                                                .includes(
                                                    searchTerm.toLowerCase(),
                                                ),
                                        )"
                                        :key="asset.id"
                                        @click="selectedAsset = asset"
                                    >
                                        <td>
                                            <div class="asset-ident">
                                                <span
                                                    class="asset-symbol"
                                                    :class="
                                                        asset.category
                                                            .toLowerCase()
                                                            .includes('clima')
                                                            ? 'aircon'
                                                            : ''
                                                    "
                                                    ><Building2
                                                        :size="17" /></span
                                                ><span
                                                    ><b>{{ asset.name }}</b
                                                    ><small>{{
                                                        asset.code
                                                    }}</small></span
                                                >
                                            </div>
                                        </td>
                                        <td>
                                            <span class="category-chip">{{
                                                asset.category
                                            }}</span>
                                        </td>
                                        <td>
                                            <span class="asset-location"
                                                ><MapPin :size="13" />{{
                                                    asset.location ??
                                                    'Sin ubicación'
                                                }}</span
                                            >
                                        </td>
                                        <td>
                                            <span
                                                class="asset-status"
                                                :class="asset.status"
                                                ><i />{{
                                                    assetStatusLabel(
                                                        asset.status,
                                                    )
                                                }}</span
                                            >
                                        </td>
                                        <td>
                                            <span
                                                class="criticality"
                                                :class="asset.criticality"
                                                >{{
                                                    priorityLabel(
                                                        asset.criticality,
                                                    )
                                                }}</span
                                            >
                                        </td>
                                        <td>
                                            <span class="asset-next">{{
                                                shortDate(
                                                    asset.nextMaintenanceAt,
                                                )
                                            }}</span>
                                        </td>
                                        <td>
                                            <button
                                                class="qr-open"
                                                aria-label="Abrir QR"
                                                @click.stop="
                                                    selectedAsset = asset
                                                "
                                            >
                                                <QrCode :size="17" />
                                            </button>
                                        </td>
                                    </tr>
                                    <tr v-if="assets.length === 0">
                                        <td colspan="7" class="empty-row">
                                            Todavía no hay activos registrados.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="asset-locations-row">
                        <div>
                            <MapPin :size="15" /><span
                                ><b>Mapa de ubicaciones</b
                                ><small
                                    >{{
                                        locations.filter(
                                            (l) => l.type === 'building',
                                        ).length
                                    }}
                                    edificios y
                                    {{
                                        locations.filter(
                                            (l) => l.type === 'floor',
                                        ).length
                                    }}
                                    plantas registradas</small
                                ></span
                            >
                        </div>
                        <button
                            v-if="permissions.assetsManage"
                            class="button secondary-button"
                            @click="showLocationModal = true"
                        >
                            Añadir ubicación <Plus :size="14" />
                        </button>
                    </div>
                </div>

                <div
                    v-else-if="activeView === 'maintenance'"
                    class="page-content module-page"
                >
                    <section class="page-heading-row module-heading">
                        <div>
                            <div class="page-kicker">
                                <span class="kicker-square"
                                    ><CalendarCheck :size="13"
                                /></span>
                                MANTENIMIENTO · CALENDARIO DE INTERVENCIONES
                            </div>
                            <h1>Prevención antes que averías.</h1>
                            <p>
                                Programa tareas recurrentes y deja que NexusOps
                                genere las órdenes por ti.
                            </p>
                        </div>
                        <div class="heading-actions">
                            <button
                                class="button secondary-button"
                                @click="scrollToCalendar()"
                            >
                                <CalendarClock :size="15" /> Calendario</button
                            ><button
                                v-if="permissions.maintenanceManage"
                                class="button primary-button"
                                @click="showPlanModal = true"
                            >
                                <Plus :size="17" /> Nuevo plan
                            </button>
                        </div>
                    </section>
                    <div class="maintenance-overview">
                        <div class="maintenance-highlight">
                            <div>
                                <span class="highlight-label"
                                    ><i /> PLANIFICACIÓN AUTOMÁTICA</span
                                >
                                <h2>
                                    El cuidado continuo<br />de cada activo.
                                </h2>
                                <p>
                                    Las órdenes preventivas se crean
                                    automáticamente al llegar la fecha
                                    programada. El equipo recibe una
                                    notificación y el historial del activo queda
                                    actualizado.
                                </p>
                                <div class="highlight-points">
                                    <span
                                        ><Check :size="14" /> Generación
                                        automática</span
                                    ><span
                                        ><Check :size="14" /> Alertas de
                                        vencimiento</span
                                    >
                                </div>
                            </div>
                            <div
                                id="intervention-calendar"
                                class="calendar-art"
                            >
                                <div class="calendar-art-top">
                                    <CalendarDays :size="17" /><span>{{
                                        calendarMonthLabel
                                    }}</span
                                    ><button
                                        aria-label="Mes anterior"
                                        @click="shiftCalendarMonth(-1)"
                                    >
                                        ‹</button
                                    ><button
                                        aria-label="Mes siguiente"
                                        @click="shiftCalendarMonth(1)"
                                    >
                                        ›
                                    </button>
                                </div>
                                <div class="calendar-days">
                                    <small
                                        v-for="weekday in [
                                            'L',
                                            'M',
                                            'X',
                                            'J',
                                            'V',
                                            'S',
                                            'D',
                                        ]"
                                        :key="weekday"
                                        >{{ weekday }}</small
                                    ><button
                                        v-for="cell in calendarCells"
                                        :key="cell.key"
                                        :aria-label="
                                            calendarDateLabel(cell.key)
                                        "
                                        :class="{
                                            muted: !cell.inMonth,
                                            today: cell.isToday,
                                            task: cell.events.length > 0,
                                            selected:
                                                selectedCalendarDay ===
                                                cell.key,
                                        }"
                                        @click="selectedCalendarDay = cell.key"
                                    >
                                        {{ cell.day
                                        }}<i v-if="cell.events.length" />
                                    </button>
                                </div>
                                <div class="calendar-legend">
                                    <i /> Intervención <span>·</span
                                    ><i class="today-legend" /> Hoy
                                </div>
                                <div class="calendar-selected">
                                    <b>{{
                                        calendarDateLabel(selectedCalendarDay)
                                    }}</b
                                    ><span v-if="selectedCalendarEvents.length"
                                        >{{
                                            selectedCalendarEvents.length
                                        }}
                                        intervención{{
                                            selectedCalendarEvents.length === 1
                                                ? ''
                                                : 'es'
                                        }}</span
                                    ><span v-else
                                        >Sin intervenciones programadas</span
                                    ><small
                                        v-for="event in selectedCalendarEvents.slice(
                                            0,
                                            2,
                                        )"
                                        :key="event.title"
                                        >{{ event.title }}</small
                                    >
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="maintenance-stat-cards">
                        <div>
                            <span class="maintenance-stat-icon blue"
                                ><CalendarCheck :size="16" /></span
                            ><span
                                ><small>Planes activos</small
                                ><b>{{
                                    maintenancePlans.filter(
                                        (plan) => plan.isActive,
                                    ).length
                                }}</b></span
                            ><em>+2 este mes</em>
                        </div>
                        <div>
                            <span class="maintenance-stat-icon coral"
                                ><TriangleAlert :size="16" /></span
                            ><span
                                ><small>Próximos 7 días</small
                                ><b>{{ stats.maintenanceDue }}</b></span
                            ><em class="urgent-text"
                                >{{
                                    maintenancePlans.filter(
                                        (plan) =>
                                            new Date(plan.nextDueAt) <
                                            new Date(),
                                    ).length
                                }}
                                atrasados</em
                            >
                        </div>
                        <div>
                            <span class="maintenance-stat-icon green"
                                ><ClipboardCheck :size="16" /></span
                            ><span
                                ><small>Completados este mes</small
                                ><b>{{
                                    orders.filter(
                                        (order) =>
                                            order.type === 'preventive' &&
                                            isResolved(order.status),
                                    ).length
                                }}</b></span
                            ><em>Este mes</em>
                        </div>
                    </div>
                    <article class="panel maintenance-table-panel">
                        <div class="panel-heading">
                            <div>
                                <h2>Planes programados</h2>
                                <p>
                                    Frecuencia, responsable y próxima
                                    intervención
                                </p>
                            </div>
                            <button
                                class="button secondary-button compact-button"
                                @click="exportCsv('work-orders')"
                            >
                                <Download :size="14" /> Exportar
                            </button>
                        </div>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Plan</th>
                                        <th>Activo</th>
                                        <th>Frecuencia</th>
                                        <th>Responsable</th>
                                        <th>Próxima fecha</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="plan in maintenancePlans"
                                        :key="plan.id"
                                    >
                                        <td>
                                            <span class="plan-table-name"
                                                ><span class="plan-calendar"
                                                    ><CalendarClock
                                                        :size="15" /></span
                                                ><b>{{ plan.title }}</b></span
                                            >
                                        </td>
                                        <td>
                                            <b class="cell-main">{{
                                                plan.asset
                                            }}</b
                                            ><small class="cell-sub">{{
                                                plan.assetCode
                                            }}</small>
                                        </td>
                                        <td>
                                            <span class="frequency-pill"
                                                ><RotateCcw :size="13" /> Cada
                                                {{ plan.frequency }}</span
                                            >
                                        </td>
                                        <td>
                                            <span class="table-person"
                                                ><span class="person-avatar">{{
                                                    plan.assignee
                                                        ?.split(' ')
                                                        .map((n) => n[0])
                                                        .join('') ?? '—'
                                                }}</span
                                                >{{
                                                    plan.assignee ??
                                                    'Sin asignar'
                                                }}</span
                                            >
                                        </td>
                                        <td>
                                            <span
                                                class="asset-next"
                                                :class="{
                                                    overdue:
                                                        new Date(
                                                            plan.nextDueAt,
                                                        ) < new Date(),
                                                }"
                                                >{{
                                                    shortDate(plan.nextDueAt)
                                                }}</span
                                            >
                                        </td>
                                        <td>
                                            <span
                                                class="status-pill"
                                                :class="
                                                    plan.isActive
                                                        ? 'active'
                                                        : 'on_hold'
                                                "
                                                >{{
                                                    plan.isActive
                                                        ? 'Activo'
                                                        : 'Pausado'
                                                }}</span
                                            >
                                        </td>
                                    </tr>
                                    <tr v-if="maintenancePlans.length === 0">
                                        <td colspan="6" class="empty-row">
                                            Aún no hay planes preventivos
                                            programados.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </article>
                </div>

                <div
                    v-else-if="activeView === 'inventory'"
                    class="page-content module-page"
                >
                    <section class="page-heading-row module-heading">
                        <div>
                            <div class="page-kicker">
                                <span class="kicker-square"
                                    ><Package :size="13"
                                /></span>
                                ALMACÉN ·
                                {{ number(inventory.length) }} REFERENCIAS
                            </div>
                            <h1>Inventario y recursos</h1>
                            <p>
                                Controla existencias, movimientos y materiales
                                utilizados en cada intervención.
                            </p>
                        </div>
                        <div class="heading-actions">
                            <button
                                class="button secondary-button"
                                @click="exportCsv('inventory')"
                            >
                                <Download :size="15" /> Exportar CSV</button
                            ><button
                                v-if="permissions.inventoryManage"
                                class="button primary-button"
                                @click="openStock(inventory[0], 'in')"
                                :disabled="!inventory.length"
                            >
                                <Plus :size="17" /> Registrar entrada
                            </button>
                        </div>
                    </section>
                    <div class="inventory-stat-row">
                        <div>
                            <span class="inventory-stat-icon"
                                ><Boxes :size="16" /></span
                            ><span
                                ><small>Referencias</small
                                ><b>{{ inventory.length }}</b></span
                            >
                        </div>
                        <div>
                            <span class="inventory-stat-icon green"
                                ><CircleDollarSign :size="16" /></span
                            ><span
                                ><small>Valor del stock</small
                                ><b>{{
                                    money(
                                        inventory.reduce(
                                            (sum, item) =>
                                                sum +
                                                item.quantity * item.unitCost,
                                            0,
                                        ),
                                    )
                                }}</b></span
                            >
                        </div>
                        <div>
                            <span class="inventory-stat-icon coral"
                                ><TriangleAlert :size="16" /></span
                            ><span
                                ><small>Stock bajo</small
                                ><b>{{ lowStockItems.length }}</b></span
                            ><Link :href="`#low-stock`">Revisar</Link>
                        </div>
                        <div>
                            <span class="inventory-stat-icon violet"
                                ><Truck :size="16" /></span
                            ><span
                                ><small>Proveedores</small
                                ><b>{{ suppliers.length }}</b></span
                            ><button
                                v-if="permissions.inventoryManage"
                                class="inline-add"
                                @click="showSupplierModal = true"
                            >
                                Añadir
                            </button>
                        </div>
                    </div>
                    <div
                        v-if="lowStockItems.length"
                        id="low-stock"
                        class="stock-alert"
                    >
                        <span class="stock-alert-icon"
                            ><TriangleAlert :size="17" /></span
                        ><span
                            ><b
                                >{{ lowStockItems.length }} referencias por
                                debajo del mínimo</b
                            ><small
                                >{{
                                    lowStockItems
                                        .slice(0, 3)
                                        .map((item) => item.name)
                                        .join(' · ')
                                }}{{
                                    lowStockItems.length > 3 ? ' · …' : ''
                                }}</small
                            ></span
                        ><button
                            @click="
                                searchTerm = '';
                                scrollToLowStock();
                            "
                        >
                            Ver referencias <ArrowRight :size="14" />
                        </button>
                    </div>
                    <article
                        id="low-stock-table"
                        class="panel inventory-table-panel"
                    >
                        <div class="panel-heading">
                            <div>
                                <h2>Materiales y piezas</h2>
                                <p>Stock disponible y umbral de reposición</p>
                            </div>
                            <div class="toolbar-search compact-search">
                                <Search :size="15" /><input
                                    v-model="searchTerm"
                                    placeholder="Buscar pieza o SKU"
                                /><button><Filter :size="15" /></button>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table class="data-table inventory-table">
                                <thead>
                                    <tr>
                                        <th>Artículo</th>
                                        <th>SKU</th>
                                        <th>Almacén</th>
                                        <th>Disponible</th>
                                        <th>Nivel mínimo</th>
                                        <th>Coste / ud.</th>
                                        <th>Proveedor</th>
                                        <th />
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="item in inventory.filter(
                                            (item) =>
                                                [
                                                    item.name,
                                                    item.sku,
                                                    item.category,
                                                ]
                                                    .join(' ')
                                                    .toLowerCase()
                                                    .includes(
                                                        searchTerm.toLowerCase(),
                                                    ),
                                        )"
                                        :key="item.id"
                                    >
                                        <td>
                                            <div class="inventory-product">
                                                <span class="product-icon"
                                                    ><Package
                                                        :size="16" /></span
                                                ><span
                                                    ><b>{{ item.name }}</b
                                                    ><small>{{
                                                        item.category
                                                    }}</small></span
                                                >
                                            </div>
                                        </td>
                                        <td>
                                            <span class="sku-text">{{
                                                item.sku
                                            }}</span>
                                        </td>
                                        <td>
                                            <span class="warehouse-label"
                                                ><MapPin :size="13" />{{
                                                    item.storageLocation ?? '—'
                                                }}</span
                                            >
                                        </td>
                                        <td>
                                            <div class="quantity-cell">
                                                <b
                                                    :class="{
                                                        low: item.lowStock,
                                                    }"
                                                    >{{
                                                        number(item.quantity)
                                                    }}</b
                                                ><span>{{ item.unit }}</span>
                                                <div class="quantity-meter">
                                                    <i
                                                        :class="{
                                                            low: item.lowStock,
                                                        }"
                                                        :style="{
                                                            width: `${Math.min(100, item.minimumQuantity ? (item.quantity / item.minimumQuantity) * 50 : 85)}%`,
                                                        }"
                                                    />
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="minimum-cell"
                                                >{{
                                                    number(item.minimumQuantity)
                                                }}
                                                {{ item.unit }}</span
                                            >
                                        </td>
                                        <td>
                                            <b class="cost-cell">{{
                                                money(item.unitCost)
                                            }}</b>
                                        </td>
                                        <td>
                                            <span class="supplier-name">{{
                                                item.supplier ?? 'Sin proveedor'
                                            }}</span>
                                        </td>
                                        <td>
                                            <button
                                                v-if="
                                                    permissions.inventoryManage
                                                "
                                                class="button small-secondary"
                                                @click="openStock(item, 'out')"
                                            >
                                                <ArrowUpRight :size="13" />
                                                Movimiento
                                            </button>
                                        </td>
                                    </tr>
                                    <tr v-if="inventory.length === 0">
                                        <td colspan="8" class="empty-row">
                                            Aún no hay referencias en tu
                                            almacén.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </article>
                    <article class="panel movement-panel">
                        <div class="panel-heading">
                            <div>
                                <h2>Movimientos recientes</h2>
                                <p>Últimas entradas y salidas registradas</p>
                            </div>
                            <Link :href="viewUrl('reports')" class="panel-link"
                                >Ver histórico <ArrowRight :size="14"
                            /></Link>
                        </div>
                        <div class="movement-list">
                            <div
                                v-for="movement in stockMovements"
                                :key="movement.id"
                                class="movement-row"
                            >
                                <span
                                    class="movement-direction"
                                    :class="movement.type"
                                    ><ArrowDownToLine
                                        v-if="movement.type === 'in'"
                                        :size="15" /><ArrowUpRight
                                        v-else
                                        :size="15" /></span
                                ><span class="movement-desc"
                                    ><b>{{ movement.item }}</b
                                    ><small
                                        >{{ movement.sku
                                        }}<template v-if="movement.workOrder">
                                            · {{ movement.workOrder }}</template
                                        ></small
                                    ></span
                                ><span
                                    class="movement-qty"
                                    :class="movement.type"
                                    >{{ movement.type === 'in' ? '+' : '−'
                                    }}{{ number(movement.quantity) }}</span
                                ><span class="movement-time">{{
                                    timeAgo(movement.createdAt)
                                }}</span>
                            </div>
                            <div
                                v-if="stockMovements.length === 0"
                                class="empty-state small-empty"
                            >
                                <Package :size="20" /><span
                                    >Los movimientos de stock aparecerán
                                    aquí.</span
                                >
                            </div>
                        </div>
                    </article>
                </div>

                <div
                    v-else-if="activeView === 'reports'"
                    class="page-content module-page"
                >
                    <section class="page-heading-row module-heading">
                        <div>
                            <div class="page-kicker">
                                <span class="kicker-square"
                                    ><ChartNoAxesCombined :size="13"
                                /></span>
                                ANALÍTICA · DATOS EN TIEMPO REAL
                            </div>
                            <h1>Datos que mueven decisiones.</h1>
                            <p>
                                Un resumen claro de la salud operativa, el
                                rendimiento y los costes.
                            </p>
                        </div>
                        <div class="heading-actions">
                            <button
                                class="button secondary-button"
                                @click="exportCsv('work-orders')"
                            >
                                <ArrowDownToLine :size="15" /> Órdenes CSV</button
                            ><button
                                class="button primary-button"
                                @click="exportPdf"
                            >
                                <FileText :size="15" /> Descargar PDF
                            </button>
                        </div>
                    </section>
                    <div class="report-kpi-grid">
                        <article class="report-card">
                            <span class="report-label">ÓRDENES RESUELTAS</span
                            ><b>{{
                                orders.filter((order) =>
                                    isResolved(order.status),
                                ).length
                            }}</b
                            ><small
                                ><span class="report-trend">↑ 8,4%</span> frente
                                al mes anterior</small
                            >
                            <div class="report-spark">
                                <i
                                    v-for="(h, i) in [
                                        28, 43, 36, 55, 42, 64, 50, 72, 61, 80,
                                        67, 92,
                                    ]"
                                    :key="i"
                                    :style="{ height: `${h}%` }"
                                />
                            </div>
                        </article>
                        <article class="report-card">
                            <span class="report-label">CUMPLIMIENTO SLA</span
                            ><b>{{ stats.slaPercent }}<small>%</small></b
                            ><small
                                ><span class="report-trend">↑ 2,1%</span> sobre
                                el último mes</small
                            >
                            <div class="report-ring-small">
                                <span>{{ stats.slaPercent }}%</span>
                            </div>
                        </article>
                        <article class="report-card">
                            <span class="report-label">TIEMPO MEDIO</span
                            ><b
                                >{{ stats.avgResolutionHours
                                }}<small>h</small></b
                            ><small
                                ><span class="report-trend">↓ 12%</span> tiempo
                                de resolución</small
                            ><span class="report-clock"
                                ><Clock3 :size="35"
                            /></span>
                        </article>
                        <article class="report-card">
                            <span class="report-label"
                                >COSTE DE MANTENIMIENTO</span
                            ><b>{{ money(stats.monthlyCost) }}</b
                            ><small>Presupuesto: {{ money(18000) }}</small>
                            <div class="budget-track">
                                <span
                                    :style="{
                                        width: `${Math.min(100, (stats.monthlyCost / 18000) * 100)}%`,
                                    }"
                                />
                            </div>
                        </article>
                    </div>
                    <div class="reports-grid">
                        <article class="panel report-chart-panel">
                            <div class="panel-heading">
                                <div>
                                    <h2>Volumen semanal</h2>
                                    <p>Actividad de las órdenes por día</p>
                                </div>
                                <button class="period-select">
                                    Últimos 7 días <ChevronDown :size="14" />
                                </button>
                            </div>
                            <div class="chart-legend">
                                <span
                                    ><i class="legend-square primary" />
                                    Registradas</span
                                ><span
                                    ><i class="legend-square secondary" />
                                    Resueltas</span
                                >
                            </div>
                            <div class="report-bars">
                                <div
                                    v-for="day in weekly"
                                    :key="day.label"
                                    class="report-bar-day"
                                >
                                    <div class="report-bar-stack">
                                        <i
                                            class="report-bar-a"
                                            :style="{
                                                height: `${Math.max(day.orders ? 8 : 3, (day.orders / peakDay) * 100)}%`,
                                            }"
                                        /><i
                                            class="report-bar-b"
                                            :style="{
                                                height: `${Math.max(day.completed ? 8 : 3, (day.completed / peakDay) * 100)}%`,
                                            }"
                                        />
                                    </div>
                                    <small>{{ day.label }}</small>
                                </div>
                            </div>
                        </article>
                        <article class="panel breakdown-panel">
                            <div class="panel-heading">
                                <div>
                                    <h2>Órdenes por prioridad</h2>
                                    <p>Distribución actual</p>
                                </div>
                                <button class="icon-button subtle-action">
                                    <Ellipsis :size="18" />
                                </button>
                            </div>
                            <div class="priority-breakdown">
                                <div
                                    v-for="item in [
                                        {
                                            key: 'critical',
                                            label: 'Crítica',
                                            color: 'critical',
                                        },
                                        {
                                            key: 'high',
                                            label: 'Alta',
                                            color: 'high',
                                        },
                                        {
                                            key: 'medium',
                                            label: 'Media',
                                            color: 'medium',
                                        },
                                        {
                                            key: 'low',
                                            label: 'Baja',
                                            color: 'low',
                                        },
                                    ]"
                                    :key="item.key"
                                >
                                    <div>
                                        <span
                                            class="priority-pill"
                                            :class="item.key"
                                            ><i />{{ item.label }}</span
                                        ><b>{{
                                            orders.filter(
                                                (order) =>
                                                    order.priority ===
                                                        item.key &&
                                                    !isTerminal(order.status),
                                            ).length
                                        }}</b>
                                    </div>
                                    <span class="breakdown-track"
                                        ><i
                                            :class="item.color"
                                            :style="{
                                                width: `${orders.length ? (orders.filter((order) => order.priority === item.key).length / orders.length) * 100 : 0}%`,
                                            }"
                                    /></span>
                                </div>
                            </div>
                        </article>
                    </div>
                    <article class="panel report-assets-panel">
                        <div class="panel-heading">
                            <div>
                                <h2>Activos con más incidencias</h2>
                                <p>Equipos que requieren mayor atención</p>
                            </div>
                            <Link :href="viewUrl('assets')" class="panel-link"
                                >Ver activos <ArrowRight :size="14"
                            /></Link>
                        </div>
                        <div class="top-assets-list">
                            <div
                                v-for="asset in assets.slice(0, 5)"
                                :key="asset.id"
                            >
                                <span class="top-asset-rank">{{
                                    String(assets.indexOf(asset) + 1).padStart(
                                        2,
                                        '0',
                                    )
                                }}</span
                                ><span class="top-asset-name"
                                    ><b>{{ asset.name }}</b
                                    ><small
                                        >{{ asset.code }} ·
                                        {{ asset.location }}</small
                                    ></span
                                ><span
                                    class="asset-status"
                                    :class="asset.status"
                                    ><i />{{
                                        assetStatusLabel(asset.status)
                                    }}</span
                                >
                                <div class="asset-issue-meter">
                                    <i
                                        :style="{
                                            width: `${Math.max(18, orders.filter((order) => order.asset?.id === asset.id).length * 18)}%`,
                                        }"
                                    />
                                </div>
                                <b
                                    >{{
                                        orders.filter(
                                            (order) =>
                                                order.asset?.id === asset.id,
                                        ).length
                                    }}
                                    OTs</b
                                >
                            </div>
                            <div v-if="assets.length === 0" class="empty-row">
                                Añade activos para generar este informe.
                            </div>
                        </div>
                    </article>
                </div>

                <div
                    v-else-if="activeView === 'team'"
                    class="page-content module-page"
                >
                    <section class="page-heading-row module-heading">
                        <div>
                            <div class="page-kicker">
                                <span class="kicker-square"
                                    ><UsersRound :size="13"
                                /></span>
                                ORGANIZACIÓN · {{ members.length }} MIEMBROS
                            </div>
                            <h1>Un equipo, bien coordinado.</h1>
                            <p>
                                Administra las personas, roles y permisos de
                                {{ organization.name }}.
                            </p>
                        </div>
                        <div class="heading-actions">
                            <Link
                                href="/settings/teams"
                                class="button secondary-button"
                                ><Settings2 :size="15" /> Invitaciones</Link
                            ><button
                                v-if="permissions.teamManage"
                                class="button primary-button"
                                @click="showRoleModal = true"
                            >
                                <Plus :size="17" /> Crear rol
                            </button>
                        </div>
                    </section>
                    <div class="team-overview-cards">
                        <div>
                            <span class="team-overview-icon"
                                ><UsersRound :size="17" /></span
                            ><span
                                ><small>Miembros activos</small
                                ><b>{{ members.length }}</b></span
                            ><em>de {{ members.length }} plazas</em>
                        </div>
                        <div>
                            <span class="team-overview-icon green"
                                ><ShieldCheck :size="17" /></span
                            ><span
                                ><small>Roles disponibles</small
                                ><b>{{ 6 + customRoles.length }}</b></span
                            ><em>{{ customRoles.length }} personalizados</em>
                        </div>
                        <div>
                            <span class="team-overview-icon amber"
                                ><ClipboardList :size="17" /></span
                            ><span
                                ><small>Órdenes asignadas</small
                                ><b>{{
                                    orders.filter((order) => order.assignee)
                                        .length
                                }}</b></span
                            ><em>en el workspace</em>
                        </div>
                    </div>
                    <article class="panel team-members-panel">
                        <div class="panel-heading">
                            <div>
                                <h2>Miembros de la organización</h2>
                                <p>
                                    Los cambios de rol se aplican al instante en
                                    todos los módulos.
                                </p>
                            </div>
                            <Link href="/settings/teams" class="panel-link"
                                >Invitar personas <ArrowRight :size="14"
                            /></Link>
                        </div>
                        <div class="table-wrap">
                            <table class="data-table team-table">
                                <thead>
                                    <tr>
                                        <th>Miembro</th>
                                        <th>Acceso</th>
                                        <th>Órdenes activas</th>
                                        <th>Actividad</th>
                                        <th />
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="member in members"
                                        :key="member.id"
                                    >
                                        <td>
                                            <div class="team-person">
                                                <span
                                                    class="member-avatar"
                                                    :class="member.roleValue"
                                                    >{{ member.initials }}</span
                                                ><span
                                                    ><b>{{ member.name }}</b
                                                    ><small>{{
                                                        member.email
                                                    }}</small></span
                                                >
                                            </div>
                                        </td>
                                        <td>
                                            <select
                                                v-if="
                                                    permissions.teamManage &&
                                                    member.roleValue !== 'owner'
                                                "
                                                class="role-select"
                                                :value="
                                                    member.customRoleId
                                                        ? `custom:${member.customRoleId}`
                                                        : member.roleValue
                                                "
                                                @change="
                                                    changeMemberRole(
                                                        member,
                                                        $event,
                                                    )
                                                "
                                            >
                                                <option value="admin">
                                                    Administrador
                                                </option>
                                                <option value="manager">
                                                    Manager
                                                </option>
                                                <option value="technician">
                                                    Técnico
                                                </option>
                                                <option value="member">
                                                    Colaborador
                                                </option>
                                                <option value="viewer">
                                                    Solo lectura
                                                </option>
                                                <optgroup
                                                    v-if="customRoles.length"
                                                    label="Roles personalizados"
                                                >
                                                    <option
                                                        v-for="role in customRoles"
                                                        :key="role.id"
                                                        :value="`custom:${role.id}`"
                                                    >
                                                        {{ role.name }}
                                                    </option>
                                                </optgroup></select
                                            ><span
                                                v-else
                                                class="member-role-pill"
                                                >{{ member.role }}</span
                                            >
                                        </td>
                                        <td>
                                            <span class="active-orders-count"
                                                >{{
                                                    orders.filter(
                                                        (order) =>
                                                            order.assignee
                                                                ?.id ===
                                                                member.id &&
                                                            !isTerminal(
                                                                order.status,
                                                            ),
                                                    ).length
                                                }}
                                                órdenes</span
                                            >
                                        </td>
                                        <td>
                                            <span class="member-active"
                                                ><i /> Activo</span
                                            >
                                        </td>
                                        <td>
                                            <button
                                                class="icon-button row-menu"
                                            >
                                                <Ellipsis :size="16" />
                                            </button>
                                        </td>
                                    </tr>
                                    <tr v-if="members.length === 0">
                                        <td colspan="5" class="empty-row">
                                            Invita a tu equipo para empezar a
                                            colaborar.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </article>
                    <div class="team-bottom-grid">
                        <article class="panel role-catalog">
                            <div class="panel-heading">
                                <div>
                                    <h2>Roles y permisos</h2>
                                    <p>
                                        Controla qué puede ver y hacer cada
                                        perfil.
                                    </p>
                                </div>
                                <ShieldCheck :size="18" class="muted-icon" />
                            </div>
                            <div class="role-catalog-list">
                                <div>
                                    <span class="role-square owner">O</span
                                    ><span
                                        ><b>Propietario</b
                                        ><small
                                            >Acceso completo, facturación y
                                            organización.</small
                                        ></span
                                    ><i>11 permisos</i>
                                </div>
                                <div>
                                    <span class="role-square manager">M</span
                                    ><span
                                        ><b>Manager</b
                                        ><small
                                            >Operaciones, activos, almacén e
                                            informes.</small
                                        ></span
                                    ><i>10 permisos</i>
                                </div>
                                <div>
                                    <span class="role-square tech">T</span
                                    ><span
                                        ><b>Técnico</b
                                        ><small
                                            >Órdenes, activos y tareas de
                                            mantenimiento.</small
                                        ></span
                                    ><i>6 permisos</i>
                                </div>
                                <div>
                                    <span class="role-square custom">+</span
                                    ><span
                                        ><b>{{
                                            customRoles.length
                                                ? customRoles[0].name
                                                : 'Colaborador'
                                        }}</b
                                        ><small>{{
                                            customRoles.length
                                                ? customRoles[0].permissions
                                                      .length +
                                                  ' permisos personalizados.'
                                                : 'Acceso operativo limitado por defecto.'
                                        }}</small></span
                                    ><i
                                        >{{
                                            customRoles.length
                                                ? customRoles[0].permissions
                                                      .length
                                                : 4
                                        }}
                                        permisos</i
                                    >
                                </div>
                            </div>
                            <button
                                v-if="permissions.teamManage"
                                class="text-action"
                                @click="showRoleModal = true"
                            >
                                Configurar roles <ArrowRight :size="14" />
                            </button>
                        </article>
                        <article class="panel organization-card">
                            <div class="panel-heading">
                                <div>
                                    <h2>Tu organización</h2>
                                    <p>Espacio de trabajo activo</p>
                                </div>
                                <button
                                    class="icon-button subtle-action"
                                    aria-label="Editar organización"
                                    @click="
                                        notify(
                                            'La configuración de organización está en ajustes.',
                                        )
                                    "
                                >
                                    <Settings2 :size="17" />
                                </button>
                            </div>
                            <div class="org-profile">
                                <span class="org-profile-icon"
                                    ><Building2 :size="22"
                                /></span>
                                <div>
                                    <b>{{ organization.name }}</b
                                    ><small
                                        >{{
                                            organization.slug
                                        }}.nexusops.app</small
                                    >
                                </div>
                            </div>
                            <div class="org-detail">
                                <span>Ubicaciones</span
                                ><b
                                    >{{
                                        locations.filter(
                                            (location) =>
                                                location.type === 'building',
                                        ).length
                                    }}
                                    edificios · {{ assets.length }} activos</b
                                >
                            </div>
                            <div class="org-detail">
                                <span>Plan contratado</span
                                ><b class="org-plan"
                                    >{{ planName }} <i />
                                    {{
                                        subscription.status === 'trialing'
                                            ? 'Prueba activa'
                                            : 'Activo'
                                    }}</b
                                >
                            </div>
                            <Link
                                :href="viewUrl('billing')"
                                class="organization-link"
                                >Ver detalles del plan <ArrowRight :size="14"
                            /></Link>
                        </article>
                    </div>
                    <article class="panel workflow-panel">
                        <div class="panel-heading">
                            <div>
                                <h2>Flujo de órdenes</h2>
                                <p>
                                    Estados y cierres definidos para este
                                    workspace.
                                </p>
                            </div>
                            <button
                                v-if="permissions.teamManage"
                                class="button secondary-button compact-button"
                                @click="showStatusModal = true"
                            >
                                <Plus :size="14" /> Añadir estado
                            </button>
                        </div>
                        <div class="workflow-status-list">
                            <div v-for="status in statuses" :key="status.id">
                                <span
                                    class="workflow-dot"
                                    :class="status.color"
                                /><b>{{ status.name }}</b
                                ><small>{{
                                    status.is_resolved
                                        ? 'Resuelta'
                                        : status.is_terminal
                                          ? 'Final'
                                          : 'En curso'
                                }}</small>
                            </div>
                        </div>
                    </article>
                </div>

                <div
                    v-else-if="activeView === 'billing'"
                    class="page-content module-page"
                >
                    <section class="page-heading-row module-heading">
                        <div>
                            <div class="page-kicker">
                                <span class="kicker-square"
                                    ><CircleDollarSign :size="13"
                                /></span>
                                SUSCRIPCIÓN · USO DEL WORKSPACE
                            </div>
                            <h1>Un plan para cada etapa.</h1>
                            <p>
                                Amplía NexusOps a medida que crecen tus
                                instalaciones y tu equipo.
                            </p>
                        </div>
                        <div class="heading-actions">
                            <span class="billing-status"
                                ><i />
                                {{
                                    subscription.status === 'trialing'
                                        ? 'Prueba activa'
                                        : 'Plan activo'
                                }}</span
                            >
                        </div>
                    </section>
                    <div class="billing-current">
                        <div class="billing-current-top">
                            <span class="plan-tag"
                                ><Sparkles :size="13" /> PLAN ACTUAL</span
                            ><span class="billing-spark"
                                ><Sparkles :size="21"
                            /></span>
                        </div>
                        <div class="billing-current-info">
                            <div>
                                <h2>{{ planName }}</h2>
                                <p>
                                    Tu organización está en el plan
                                    {{ planName }}.
                                </p>
                            </div>
                            <span class="billing-price"
                                >{{
                                    subscription.plan === 'free'
                                        ? 'Gratis'
                                        : subscription.plan === 'pro'
                                          ? '49 €'
                                          : 'A medida'
                                }}<small>{{
                                    subscription.plan === 'enterprise'
                                        ? ''
                                        : '/ mes'
                                }}</small></span
                            >
                        </div>
                        <div class="billing-usage">
                            <div>
                                <span>Activos registrados</span
                                ><b
                                    >{{ assets.length }}
                                    <small
                                        >/
                                        {{
                                            subscription.plan === 'free'
                                                ? '100'
                                                : subscription.plan === 'pro'
                                                  ? '5.000'
                                                  : '∞'
                                        }}</small
                                    ></b
                                ><i
                                    ><em
                                        :style="{
                                            width: `${Math.min(100, (assets.length / (subscription.plan === 'free' ? 100 : 5000)) * 100)}%`,
                                        }"
                                /></i>
                            </div>
                            <div>
                                <span>Miembros del equipo</span
                                ><b
                                    >{{ members.length }}
                                    <small
                                        >/
                                        {{
                                            subscription.plan === 'free'
                                                ? '3'
                                                : subscription.plan === 'pro'
                                                  ? '50'
                                                  : '∞'
                                        }}</small
                                    ></b
                                ><i
                                    ><em
                                        :style="{
                                            width: `${Math.min(100, (members.length / (subscription.plan === 'free' ? 3 : 50)) * 100)}%`,
                                        }"
                                /></i>
                            </div>
                            <div>
                                <span>Órdenes este mes</span
                                ><b
                                    >{{ orders.length }}
                                    <small
                                        >/
                                        {{
                                            subscription.plan === 'free'
                                                ? '100'
                                                : subscription.plan === 'pro'
                                                  ? '∞'
                                                  : '∞'
                                        }}</small
                                    ></b
                                ><i
                                    ><em
                                        :style="{
                                            width: `${subscription.plan === 'free' ? Math.min(100, orders.length) : 18}%`,
                                        }"
                                /></i>
                            </div>
                        </div>
                        <div class="billing-foot">
                            <span
                                ><Check :size="14" /> Sin tarjeta de crédito
                                durante la prueba</span
                            ><span
                                ><ShieldCheck :size="14" /> Datos protegidos por
                                organización</span
                            >
                        </div>
                    </div>
                    <div class="plan-heading">
                        <div>
                            <h2>Elige tu próximo paso</h2>
                            <p>Cambia de plan cuando quieras.</p>
                        </div>
                        <span>Mensual · Cancelación flexible</span>
                    </div>
                    <div class="pricing-grid">
                        <article
                            class="pricing-card"
                            :class="{ current: subscription.plan === 'free' }"
                        >
                            <span class="pricing-eyebrow">PARA EMPEZAR</span>
                            <h3>Free</h3>
                            <p>
                                Para equipos pequeños que ordenan sus
                                operaciones.
                            </p>
                            <div class="pricing-price">
                                0 € <small>/ mes</small>
                            </div>
                            <button
                                class="button secondary-button full-button"
                                :disabled="subscription.plan === 'free'"
                                @click="choosePlan('free')"
                            >
                                {{
                                    subscription.plan === 'free'
                                        ? 'Plan actual'
                                        : 'Cambiar a Free'
                                }}
                            </button>
                            <div class="pricing-divider" />
                            <span
                                v-for="feature in [
                                    'Hasta 100 activos',
                                    '3 miembros de equipo',
                                    'Órdenes de trabajo ilimitadas',
                                    'Mantenimiento preventivo básico',
                                    'Informes CSV',
                                ]"
                                :key="feature"
                                class="pricing-feature"
                                ><Check :size="14" /> {{ feature }}</span
                            >
                        </article>
                        <article
                            class="pricing-card featured-plan"
                            :class="{ current: subscription.plan === 'pro' }"
                        >
                            <span class="pricing-recommended"
                                ><Sparkles :size="12" /> MÁS POPULAR</span
                            ><span class="pricing-eyebrow"
                                >PARA EQUIPOS EN CRECIMIENTO</span
                            >
                            <h3>Pro</h3>
                            <p>Operaciones conectadas en varias ubicaciones.</p>
                            <div class="pricing-price">
                                49 € <small>/ mes</small>
                            </div>
                            <button
                                class="button primary-button full-button"
                                :disabled="subscription.plan === 'pro'"
                                @click="choosePlan('pro')"
                            >
                                {{
                                    subscription.plan === 'pro'
                                        ? 'Plan actual'
                                        : 'Probar Pro 14 días'
                                }}
                                <ArrowRight
                                    v-if="subscription.plan !== 'pro'"
                                    :size="15"
                                />
                            </button>
                            <div class="pricing-divider" />
                            <span
                                v-for="feature in [
                                    'Hasta 5.000 activos',
                                    '50 miembros de equipo',
                                    'Órdenes y SLA avanzados',
                                    'Preventivos automáticos',
                                    'Informes y costes completos',
                                    'Notificaciones en tiempo real',
                                ]"
                                :key="feature"
                                class="pricing-feature"
                                ><Check :size="14" /> {{ feature }}</span
                            >
                        </article>
                        <article
                            class="pricing-card"
                            :class="{
                                current: subscription.plan === 'enterprise',
                            }"
                        >
                            <span class="pricing-eyebrow"
                                >PARA GRANDES OPERACIONES</span
                            >
                            <h3>Enterprise</h3>
                            <p>Control, seguridad y soporte a escala.</p>
                            <div class="pricing-price">A medida</div>
                            <button
                                class="button secondary-button full-button"
                                :disabled="subscription.plan === 'enterprise'"
                                @click="choosePlan('enterprise')"
                            >
                                {{
                                    subscription.plan === 'enterprise'
                                        ? 'Plan actual'
                                        : 'Contactar con ventas'
                                }}
                            </button>
                            <div class="pricing-divider" />
                            <span
                                v-for="feature in [
                                    'Activos y usuarios ilimitados',
                                    'Organizaciones múltiples',
                                    'Permisos personalizados',
                                    'SLA y soporte prioritario',
                                    'Integraciones y API',
                                    'Auditoría avanzada',
                                ]"
                                :key="feature"
                                class="pricing-feature"
                                ><Check :size="14" /> {{ feature }}</span
                            >
                        </article>
                    </div>
                    <p class="billing-disclaimer">
                        Los cambios de plan se guardan en el espacio de trabajo.
                        La integración de cobros se puede conectar con Stripe
                        antes de activar pagos.
                    </p>
                </div>

                <footer class="app-footer">
                    <span>© 2025–2026 NexusOps</span
                    ><span><i /> Todos los sistemas operativos</span
                    ><a href="mailto:soporte@nexusops.app"
                        >Centro de ayuda <ArrowUpRight :size="12"
                    /></a>
                </footer>
            </main>
        </div>

        <Transition name="modal"
            ><div
                v-if="showOrderModal"
                class="modal-backdrop"
                @click.self="showOrderModal = false"
            >
                <form
                    class="modal-card modal-wide"
                    @submit.prevent="submitOrder"
                >
                    <div class="modal-header">
                        <span class="modal-icon blue"
                            ><ClipboardList :size="19"
                        /></span>
                        <div>
                            <h2>Nueva orden de trabajo</h2>
                            <p>
                                Registra una incidencia o intervención para el
                                equipo.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="icon-button"
                            @click="showOrderModal = false"
                        >
                            <X :size="18" />
                        </button>
                    </div>
                    <div class="modal-body form-grid">
                        <label class="field full-field"
                            ><span>Título de la orden <b>*</b></span
                            ><input
                                v-model="orderForm.title"
                                placeholder="Ej. Revisar equipo de climatización"
                            /><small
                                v-if="orderForm.errors.title"
                                class="field-error"
                                >{{ orderForm.errors.title }}</small
                            ></label
                        ><label class="field full-field"
                            ><span>Descripción</span
                            ><textarea
                                v-model="orderForm.description"
                                rows="3"
                                placeholder="Añade detalles para el técnico…"
                            /></label
                        ><label class="field"
                            ><span>Activo asociado</span
                            ><select v-model.number="orderForm.asset_id">
                                <option :value="null">
                                    Selecciona un activo
                                </option>
                                <option
                                    v-for="asset in assets"
                                    :key="asset.id"
                                    :value="asset.id"
                                >
                                    {{ asset.code }} · {{ asset.name }}
                                </option>
                            </select></label
                        ><label class="field"
                            ><span>Ubicación</span
                            ><select v-model.number="orderForm.location_id">
                                <option :value="null">Sin ubicación</option>
                                <option
                                    v-for="location in locations"
                                    :key="location.id"
                                    :value="location.id"
                                >
                                    {{ location.name }}
                                </option>
                            </select></label
                        ><label class="field"
                            ><span>Asignar a</span
                            ><select v-model.number="orderForm.assigned_to">
                                <option :value="null">Sin asignar</option>
                                <option
                                    v-for="person in technicians"
                                    :key="person.id"
                                    :value="person.id"
                                >
                                    {{ person.name }}
                                </option>
                            </select></label
                        ><label class="field"
                            ><span>Fecha límite</span
                            ><input
                                v-model="orderForm.due_at"
                                type="datetime-local" /></label
                        ><label class="field"
                            ><span>Tipo de orden</span
                            ><select v-model="orderForm.type">
                                <option value="corrective">Correctiva</option>
                                <option value="preventive">Preventiva</option>
                                <option value="inspection">Inspección</option>
                                <option value="improvement">Mejora</option>
                            </select></label
                        ><label class="field"
                            ><span>Prioridad</span
                            ><select v-model="orderForm.priority">
                                <option value="low">Baja</option>
                                <option value="medium">Media</option>
                                <option value="high">Alta</option>
                                <option value="critical">Crítica</option>
                            </select></label
                        ><label class="field"
                            ><span>Coste estimado (€)</span
                            ><input
                                v-model.number="orderForm.estimated_cost"
                                type="number"
                                min="0"
                                step="0.01"
                        /></label>
                    </div>
                    <div class="modal-footer">
                        <button
                            type="button"
                            class="button secondary-button"
                            @click="showOrderModal = false"
                        >
                            Cancelar</button
                        ><button
                            type="submit"
                            class="button primary-button"
                            :disabled="orderForm.processing"
                        >
                            <Plus :size="15" /> Crear orden
                        </button>
                    </div>
                </form>
            </div></Transition
        >

        <Transition name="modal"
            ><div
                v-if="showLocationModal"
                class="modal-backdrop"
                @click.self="showLocationModal = false"
            >
                <form class="modal-card" @submit.prevent="submitLocation">
                    <div class="modal-header">
                        <span class="modal-icon blue"
                            ><MapPin :size="19"
                        /></span>
                        <div>
                            <h2>Nueva ubicación</h2>
                            <p>
                                Organiza edificios, plantas y espacios del
                                workspace.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="icon-button"
                            @click="showLocationModal = false"
                        >
                            <X :size="18" />
                        </button>
                    </div>
                    <div class="modal-body form-grid">
                        <label class="field full-field"
                            ><span>Nombre <b>*</b></span
                            ><input
                                v-model="locationForm.name"
                                placeholder="Ej. Edificio Norte" /></label
                        ><label class="field"
                            ><span>Tipo</span
                            ><select v-model="locationForm.type">
                                <option value="building">Edificio</option>
                                <option value="floor">Planta</option>
                                <option value="room">Habitación</option>
                                <option value="site">Instalación</option>
                            </select></label
                        ><label class="field"
                            ><span>Código</span
                            ><input
                                v-model="locationForm.code"
                                placeholder="Ej. N-01" /></label
                        ><label class="field full-field"
                            ><span>Ubicación superior</span
                            ><select v-model.number="locationForm.parent_id">
                                <option :value="null">
                                    Sin ubicación superior
                                </option>
                                <option
                                    v-for="location in locations"
                                    :key="location.id"
                                    :value="location.id"
                                >
                                    {{ location.name }}
                                </option>
                            </select></label
                        ><label class="field full-field"
                            ><span>Dirección</span
                            ><input
                                v-model="locationForm.address"
                                placeholder="Dirección o referencia" /></label
                        ><small
                            v-if="
                                locationForm.errors.name ||
                                locationForm.errors.code
                            "
                            class="field-error full-field"
                            >{{
                                locationForm.errors.name ||
                                locationForm.errors.code
                            }}</small
                        >
                    </div>
                    <div class="modal-footer">
                        <button
                            type="button"
                            class="button secondary-button"
                            @click="showLocationModal = false"
                        >
                            Cancelar</button
                        ><button
                            type="submit"
                            class="button primary-button"
                            :disabled="locationForm.processing"
                        >
                            <MapPin :size="15" /> Guardar ubicación
                        </button>
                    </div>
                </form>
            </div></Transition
        >

        <Transition name="modal"
            ><div
                v-if="showAssetModal"
                class="modal-backdrop"
                @click.self="showAssetModal = false"
            >
                <form
                    class="modal-card modal-wide"
                    @submit.prevent="submitAsset"
                >
                    <div class="modal-header">
                        <span class="modal-icon green"
                            ><Boxes :size="19"
                        /></span>
                        <div>
                            <h2>Añadir activo</h2>
                            <p>
                                Incorpora un equipo al registro de la
                                organización.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="icon-button"
                            @click="showAssetModal = false"
                        >
                            <X :size="18" />
                        </button>
                    </div>
                    <div class="modal-body form-grid">
                        <label class="field"
                            ><span>Nombre del activo <b>*</b></span
                            ><input
                                v-model="assetForm.name"
                                placeholder="Ej. Bomba hidráulica B-04" /></label
                        ><label class="field"
                            ><span>Código identificador</span
                            ><input
                                v-model="assetForm.code"
                                placeholder="Automático si se deja vacío" /></label
                        ><label class="field"
                            ><span>Categoría</span
                            ><select v-model="assetForm.category">
                                <option>Climatización</option>
                                <option>Electricidad</option>
                                <option>Seguridad</option>
                                <option>Elevación</option>
                                <option>Fontanería</option>
                                <option>General</option>
                            </select></label
                        ><label class="field"
                            ><span>Ubicación</span
                            ><select v-model.number="assetForm.location_id">
                                <option :value="null">
                                    Selecciona una ubicación
                                </option>
                                <option
                                    v-for="location in locations"
                                    :key="location.id"
                                    :value="location.id"
                                >
                                    {{ location.name }}
                                </option>
                            </select></label
                        ><label class="field"
                            ><span>Fabricante</span
                            ><input
                                v-model="assetForm.manufacturer"
                                placeholder="Fabricante" /></label
                        ><label class="field"
                            ><span>Modelo</span
                            ><input
                                v-model="assetForm.model"
                                placeholder="Modelo o referencia" /></label
                        ><label class="field"
                            ><span>Criticidad</span
                            ><select v-model="assetForm.criticality">
                                <option value="low">Baja</option>
                                <option value="medium">Media</option>
                                <option value="high">Alta</option>
                                <option value="critical">Crítica</option>
                            </select></label
                        ><label class="field"
                            ><span>Estado</span
                            ><select v-model="assetForm.status">
                                <option value="operational">Operativo</option>
                                <option value="attention">Revisión</option>
                                <option value="out_of_service">
                                    Fuera de servicio
                                </option>
                            </select></label
                        ><label class="field"
                            ><span>Fecha de instalación</span
                            ><input
                                v-model="assetForm.installed_at"
                                type="date" /></label
                        ><label class="field"
                            ><span>Coste de adquisición (€)</span
                            ><input
                                v-model.number="assetForm.purchase_cost"
                                type="number"
                                min="0"
                                step="0.01" /></label
                        ><label class="field full-field"
                            ><span>Notas</span
                            ><textarea
                                v-model="assetForm.notes"
                                rows="2"
                                placeholder="Información adicional del equipo"
                            />
                        </label>
                    </div>
                    <div class="modal-footer">
                        <button
                            type="button"
                            class="button secondary-button"
                            @click="showAssetModal = false"
                        >
                            Cancelar</button
                        ><button
                            type="submit"
                            class="button primary-button"
                            :disabled="assetForm.processing"
                        >
                            <Plus :size="15" /> Guardar activo
                        </button>
                    </div>
                </form>
            </div></Transition
        >

        <Transition name="modal"
            ><div
                v-if="showPlanModal"
                class="modal-backdrop"
                @click.self="showPlanModal = false"
            >
                <form class="modal-card" @submit.prevent="submitPlan">
                    <div class="modal-header">
                        <span class="modal-icon green"
                            ><CalendarCheck :size="19"
                        /></span>
                        <div>
                            <h2>Programar preventivo</h2>
                            <p>
                                NexusOps generará una orden en cada vencimiento.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="icon-button"
                            @click="showPlanModal = false"
                        >
                            <X :size="18" />
                        </button>
                    </div>
                    <div class="modal-body form-grid">
                        <label class="field full-field"
                            ><span>Nombre del plan <b>*</b></span
                            ><input
                                v-model="planForm.title"
                                placeholder="Ej. Revisión trimestral HVAC" /></label
                        ><label class="field full-field"
                            ><span>Activo <b>*</b></span
                            ><select v-model.number="planForm.asset_id">
                                <option :value="null">
                                    Selecciona un activo
                                </option>
                                <option
                                    v-for="asset in assets"
                                    :key="asset.id"
                                    :value="asset.id"
                                >
                                    {{ asset.code }} · {{ asset.name }}
                                </option>
                            </select></label
                        ><label class="field"
                            ><span>Frecuencia</span
                            ><input
                                v-model.number="planForm.interval_value"
                                type="number"
                                min="1" /></label
                        ><label class="field"
                            ><span>Intervalo</span
                            ><select v-model="planForm.interval_unit">
                                <option value="day">Días</option>
                                <option value="week">Semanas</option>
                                <option value="month">Meses</option>
                                <option value="year">Años</option>
                            </select></label
                        ><label class="field"
                            ><span>Próxima intervención <b>*</b></span
                            ><input
                                v-model="planForm.next_due_at"
                                type="date" /></label
                        ><label class="field"
                            ><span>Responsable</span
                            ><select v-model.number="planForm.assigned_to">
                                <option :value="null">Sin asignar</option>
                                <option
                                    v-for="person in technicians"
                                    :key="person.id"
                                    :value="person.id"
                                >
                                    {{ person.name }}
                                </option>
                            </select></label
                        ><label class="field full-field"
                            ><span>Instrucciones de trabajo</span
                            ><textarea
                                v-model="planForm.instructions"
                                rows="3"
                                placeholder="Checklist e instrucciones para el técnico"
                            />
                        </label>
                    </div>
                    <div class="modal-footer">
                        <button
                            type="button"
                            class="button secondary-button"
                            @click="showPlanModal = false"
                        >
                            Cancelar</button
                        ><button
                            class="button primary-button"
                            type="submit"
                            :disabled="planForm.processing"
                        >
                            <CalendarCheck :size="15" /> Programar plan
                        </button>
                    </div>
                </form>
            </div></Transition
        >

        <Transition name="modal"
            ><div
                v-if="showStockModal"
                class="modal-backdrop"
                @click.self="showStockModal = false"
            >
                <form class="modal-card" @submit.prevent="submitStock">
                    <div class="modal-header">
                        <span class="modal-icon amber"
                            ><Package :size="19"
                        /></span>
                        <div>
                            <h2>
                                {{
                                    stockForm.type === 'in'
                                        ? 'Registrar entrada'
                                        : 'Registrar salida'
                                }}
                            </h2>
                            <p>
                                {{ selectedStockItem?.name }} ·
                                {{ selectedStockItem?.sku }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="icon-button"
                            @click="showStockModal = false"
                        >
                            <X :size="18" />
                        </button>
                    </div>
                    <div class="stock-current">
                        <span>Disponible ahora</span
                        ><b
                            >{{ number(selectedStockItem?.quantity ?? 0) }}
                            {{ selectedStockItem?.unit }}</b
                        >
                    </div>
                    <div class="modal-body form-grid">
                        <label class="field"
                            ><span>Movimiento</span
                            ><select v-model="stockForm.type">
                                <option value="in">Entrada de material</option>
                                <option value="out">Salida de material</option>
                            </select></label
                        ><label class="field"
                            ><span>Cantidad <b>*</b></span
                            ><input
                                v-model.number="stockForm.quantity"
                                type="number"
                                min="0.01"
                                step="0.01" /></label
                        ><label class="field full-field"
                            ><span>Vincular a una orden (opcional)</span
                            ><select v-model.number="stockForm.work_order_id">
                                <option :value="null">
                                    Sin orden asociada
                                </option>
                                <option
                                    v-for="order in orders.filter(
                                        (o) => !isTerminal(o.status),
                                    )"
                                    :key="order.id"
                                    :value="order.id"
                                >
                                    {{ order.number }} · {{ order.title }}
                                </option>
                            </select></label
                        ><label class="field full-field"
                            ><span>Nota</span
                            ><textarea
                                v-model="stockForm.notes"
                                rows="2"
                                placeholder="Motivo del movimiento"
                            />
                        </label>
                        <div
                            v-if="stockForm.errors.quantity"
                            class="field-error full-field"
                        >
                            {{ stockForm.errors.quantity }}
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button
                            type="button"
                            class="button secondary-button"
                            @click="showStockModal = false"
                        >
                            Cancelar</button
                        ><button
                            type="submit"
                            class="button primary-button"
                            :disabled="stockForm.processing"
                        >
                            <Check :size="15" /> Guardar movimiento
                        </button>
                    </div>
                </form>
            </div></Transition
        >

        <Transition name="modal"
            ><div
                v-if="showRoleModal"
                class="modal-backdrop"
                @click.self="showRoleModal = false"
            >
                <form class="modal-card" @submit.prevent="submitRole">
                    <div class="modal-header">
                        <span class="modal-icon violet"
                            ><ShieldCheck :size="19"
                        /></span>
                        <div>
                            <h2>Crear rol personalizado</h2>
                            <p>Elige permisos para este perfil de trabajo.</p>
                        </div>
                        <button
                            type="button"
                            class="icon-button"
                            @click="showRoleModal = false"
                        >
                            <X :size="18" />
                        </button>
                    </div>
                    <div class="modal-body">
                        <label class="field full-field"
                            ><span>Nombre del rol <b>*</b></span
                            ><input
                                v-model="roleForm.name"
                                placeholder="Ej. Coordinador de instalaciones"
                        /></label>
                        <div class="permission-list">
                            <span class="permission-list-title"
                                >PERMISOS DISPONIBLES</span
                            ><label
                                v-for="permission in rolePermissions"
                                :key="permission.key"
                                class="permission-option"
                                ><input
                                    v-model="roleForm.permissions"
                                    type="checkbox"
                                    :value="permission.key"
                                /><span class="permission-check"
                                    ><Check :size="12" /></span
                                ><span>{{ permission.label }}</span></label
                            >
                        </div>
                        <small
                            v-if="
                                roleForm.errors.name ||
                                roleForm.errors.permissions
                            "
                            class="field-error"
                            >{{
                                roleForm.errors.name ||
                                roleForm.errors.permissions
                            }}</small
                        >
                    </div>
                    <div class="modal-footer">
                        <button
                            type="button"
                            class="button secondary-button"
                            @click="showRoleModal = false"
                        >
                            Cancelar</button
                        ><button
                            type="submit"
                            class="button primary-button"
                            :disabled="roleForm.processing"
                        >
                            <Plus :size="15" /> Crear rol
                        </button>
                    </div>
                </form>
            </div></Transition
        >

        <Transition name="modal"
            ><div
                v-if="showStatusModal"
                class="modal-backdrop"
                @click.self="showStatusModal = false"
            >
                <form class="modal-card" @submit.prevent="submitStatus">
                    <div class="modal-header">
                        <span class="modal-icon violet"
                            ><SlidersHorizontal :size="19"
                        /></span>
                        <div>
                            <h2>Añadir estado de orden</h2>
                            <p>
                                Define un paso adicional del proceso de trabajo.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="icon-button"
                            @click="showStatusModal = false"
                        >
                            <X :size="18" />
                        </button>
                    </div>
                    <div class="modal-body form-grid">
                        <label class="field full-field"
                            ><span>Nombre del estado <b>*</b></span
                            ><input
                                v-model="statusForm.name"
                                placeholder="Ej. Esperando proveedor" /></label
                        ><label class="field full-field"
                            ><span>Color</span
                            ><select v-model="statusForm.color">
                                <option value="blue">Azul</option>
                                <option value="mint">Verde menta</option>
                                <option value="amber">Ámbar</option>
                                <option value="green">Verde</option>
                                <option value="coral">Coral</option>
                                <option value="violet">Violeta</option>
                                <option value="slate">Gris</option>
                            </select></label
                        ><label class="workflow-checkbox"
                            ><input
                                v-model="statusForm.is_terminal"
                                type="checkbox"
                            /><span>El estado cierra la orden</span></label
                        ><label class="workflow-checkbox"
                            ><input
                                v-model="statusForm.is_resolved"
                                type="checkbox"
                            /><span>Cuenta como resuelta</span></label
                        ><small
                            v-if="
                                statusForm.errors.name ||
                                statusForm.errors.color
                            "
                            class="field-error full-field"
                            >{{
                                statusForm.errors.name ||
                                statusForm.errors.color
                            }}</small
                        >
                    </div>
                    <div class="modal-footer">
                        <button
                            type="button"
                            class="button secondary-button"
                            @click="showStatusModal = false"
                        >
                            Cancelar</button
                        ><button
                            type="submit"
                            class="button primary-button"
                            :disabled="statusForm.processing"
                        >
                            <Plus :size="15" /> Añadir estado
                        </button>
                    </div>
                </form>
            </div></Transition
        >

        <Transition name="modal"
            ><div
                v-if="showSupplierModal"
                class="modal-backdrop"
                @click.self="showSupplierModal = false"
            >
                <form class="modal-card" @submit.prevent="submitSupplier">
                    <div class="modal-header">
                        <span class="modal-icon blue"
                            ><Building2 :size="19"
                        /></span>
                        <div>
                            <h2>Añadir proveedor</h2>
                            <p>
                                Guarda los datos para relacionarlos con el
                                stock.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="icon-button"
                            @click="showSupplierModal = false"
                        >
                            <X :size="18" />
                        </button>
                    </div>
                    <div class="modal-body form-grid">
                        <label class="field full-field"
                            ><span>Nombre de empresa <b>*</b></span
                            ><input
                                v-model="supplierForm.name"
                                placeholder="Ej. Suministros técnicos BCN" /></label
                        ><label class="field"
                            ><span>Persona de contacto</span
                            ><input
                                v-model="supplierForm.contact_name"
                                placeholder="Nombre y apellidos" /></label
                        ><label class="field"
                            ><span>Email</span
                            ><input
                                v-model="supplierForm.email"
                                type="email"
                                placeholder="compras@empresa.es" /></label
                        ><label class="field full-field"
                            ><span>Teléfono</span
                            ><input
                                v-model="supplierForm.phone"
                                placeholder="+34 600 000 000"
                        /></label>
                    </div>
                    <div class="modal-footer">
                        <button
                            type="button"
                            class="button secondary-button"
                            @click="showSupplierModal = false"
                        >
                            Cancelar</button
                        ><button
                            class="button primary-button"
                            type="submit"
                            :disabled="supplierForm.processing"
                        >
                            <Plus :size="15" /> Añadir proveedor
                        </button>
                    </div>
                </form>
            </div></Transition
        >

        <Transition name="drawer"
            ><aside v-if="selectedOrder" class="detail-drawer">
                <div class="drawer-overlay" @click="selectedOrder = null" />
                <div class="drawer-panel">
                    <div class="drawer-header">
                        <div>
                            <span class="order-number">{{
                                selectedOrder.number
                            }}</span>
                            <h2>{{ selectedOrder.title }}</h2>
                        </div>
                        <button
                            class="icon-button"
                            @click="selectedOrder = null"
                        >
                            <X :size="18" />
                        </button>
                    </div>
                    <div class="drawer-scroll">
                        <div class="drawer-status-row">
                            <span
                                class="priority-pill"
                                :class="selectedOrder.priority"
                                ><i />{{
                                    priorityLabel(selectedOrder.priority)
                                }}</span
                            ><span
                                class="status-pill"
                                :class="[
                                    selectedOrder.status,
                                    statusColor(selectedOrder.status),
                                ]"
                                >{{ statusLabel(selectedOrder.status) }}</span
                            ><span class="type-tag">{{
                                selectedOrder.type === 'preventive'
                                    ? 'Preventiva'
                                    : 'Correctiva'
                            }}</span>
                        </div>
                        <p class="drawer-description">
                            {{ orderDescription(selectedOrder) }}
                        </p>
                        <div class="drawer-details">
                            <div>
                                <span>Activo</span
                                ><b>{{ selectedOrder.asset?.name ?? '—' }}</b>
                            </div>
                            <div>
                                <span>Ubicación</span
                                ><b>{{ selectedOrder.location ?? '—' }}</b>
                            </div>
                            <div>
                                <span>Asignada a</span
                                ><b>{{
                                    selectedOrder.assignee?.name ??
                                    'Sin asignar'
                                }}</b>
                            </div>
                            <div>
                                <span>Fecha límite</span
                                ><b>{{ shortDate(selectedOrder.dueAt) }}</b>
                            </div>
                            <div>
                                <span>Creada</span
                                ><b>{{ shortDate(selectedOrder.createdAt) }}</b>
                            </div>
                            <div>
                                <span>Coste registrado</span
                                ><b>{{ money(selectedOrder.actualCost) }}</b>
                            </div>
                        </div>
                        <div class="drawer-section">
                            <div class="drawer-section-head">
                                <h3>Archivos adjuntos</h3>
                                <label class="file-add"
                                    ><Paperclip :size="14" /> Adjuntar<input
                                        type="file"
                                        accept=".pdf,.png,.jpg,.jpeg,.webp,.csv,.txt,.doc,.docx,.xls,.xlsx"
                                        @change="
                                            uploadFile(
                                                $event,
                                                'orders',
                                                selectedOrder.id,
                                            )
                                        "
                                /></label>
                            </div>
                            <a
                                v-for="file in selectedOrder.attachments"
                                :key="file.id"
                                class="attachment-row"
                                :href="`${base}/attachments/${file.id}`"
                                ><FileText :size="15" /><span>{{
                                    file.name
                                }}</span
                                ><Download :size="14"
                            /></a>
                            <p
                                v-if="!selectedOrder.attachments.length"
                                class="empty-inline"
                            >
                                Todavía no hay archivos adjuntos.
                            </p>
                        </div>
                        <div class="drawer-section">
                            <div class="drawer-section-head">
                                <h3>Comentarios internos</h3>
                                <span>{{ selectedOrder.comments.length }}</span>
                            </div>
                            <div class="comment-list">
                                <div
                                    v-for="comment in selectedOrder.comments"
                                    :key="comment.id"
                                    class="comment"
                                >
                                    <span class="comment-avatar">{{
                                        comment.user
                                            ?.split(' ')
                                            .map((n) => n[0])
                                            .join('') ?? 'S'
                                    }}</span>
                                    <div>
                                        <div class="comment-meta">
                                            <b>{{
                                                comment.user ?? 'Sistema'
                                            }}</b
                                            ><small>{{
                                                timeAgo(comment.createdAt)
                                            }}</small>
                                        </div>
                                        <p>{{ comment.body }}</p>
                                    </div>
                                </div>
                                <p
                                    v-if="!selectedOrder.comments.length"
                                    class="empty-inline"
                                >
                                    Añade contexto para el equipo que realizará
                                    el trabajo.
                                </p>
                            </div>
                            <form
                                v-if="permissions.ordersUpdate"
                                class="comment-composer"
                                @submit.prevent="submitComment"
                            >
                                <textarea
                                    v-model="commentForm.body"
                                    placeholder="Escribe un comentario interno…"
                                    rows="2"
                                /><button
                                    :disabled="
                                        !commentForm.body ||
                                        commentForm.processing
                                    "
                                    aria-label="Enviar comentario"
                                >
                                    <Send :size="15" />
                                </button>
                            </form>
                        </div>
                        <div class="drawer-section history-section">
                            <div class="drawer-section-head">
                                <h3>Historial de actividad</h3>
                                <span
                                    >{{
                                        selectedOrder.history.length
                                    }}
                                    eventos</span
                                >
                            </div>
                            <div
                                v-if="selectedOrder.history.length"
                                class="history-list"
                            >
                                <div
                                    v-for="(
                                        entry, index
                                    ) in selectedOrder.history"
                                    :key="index"
                                    class="history-entry"
                                >
                                    <i /><span
                                        ><b>{{ entry.action }}</b
                                        ><small
                                            >{{ entry.detail || entry.user }} ·
                                            {{
                                                timeAgo(entry.createdAt)
                                            }}</small
                                        ></span
                                    >
                                </div>
                            </div>
                            <p v-else class="empty-inline">
                                Los cambios de estado y asignación aparecerán
                                aquí.
                            </p>
                        </div>
                    </div>
                    <div class="drawer-footer">
                        <button
                            class="button secondary-button"
                            @click="
                                notify(
                                    'Orden ' +
                                        selectedOrder.number +
                                        ' copiada al portapapeles.',
                                )
                            "
                        >
                            <ClipboardList :size="15" /> Copiar referencia</button
                        ><select
                            v-if="permissions.ordersUpdate"
                            class="status-select"
                            :class="[
                                selectedOrder.status,
                                statusColor(selectedOrder.status),
                            ]"
                            :value="selectedOrder.status"
                            @change="
                                changeStatus(
                                    selectedOrder,
                                    ($event.target as HTMLSelectElement).value,
                                )
                            "
                        >
                            <option
                                v-for="status in statuses"
                                :key="status.id"
                                :value="status.key"
                            >
                                {{ status.name }}
                            </option>
                        </select>
                    </div>
                </div>
            </aside></Transition
        >

        <Transition name="modal"
            ><div
                v-if="selectedAsset"
                class="modal-backdrop"
                @click.self="selectedAsset = null"
            >
                <div class="modal-card asset-detail-modal">
                    <div class="modal-header">
                        <span class="modal-icon green"
                            ><Boxes :size="19"
                        /></span>
                        <div>
                            <h2>{{ selectedAsset.name }}</h2>
                            <p>
                                {{ selectedAsset.code }} ·
                                {{ selectedAsset.category }}
                            </p>
                        </div>
                        <button
                            class="icon-button"
                            @click="selectedAsset = null"
                        >
                            <X :size="18" />
                        </button>
                    </div>
                    <div class="asset-detail-content">
                        <div class="qr-card">
                            <img
                                :src="`${base}/assets/${selectedAsset.id}/qr.svg`"
                                :alt="`Código QR de ${selectedAsset.name}`"
                            /><span>Escanea para identificar el equipo</span
                            ><small>{{ selectedAsset.code }}</small
                            ><button @click="printAssetLabel">
                                <Download :size="13" /> Imprimir etiqueta
                            </button>
                        </div>
                        <div class="asset-detail-data">
                            <div>
                                <span>Estado</span
                                ><select
                                    v-if="permissions.assetsManage"
                                    class="asset-state-select"
                                    :class="selectedAsset.status"
                                    :value="selectedAsset.status"
                                    @change="
                                        updateAssetStatus(
                                            selectedAsset,
                                            ($event.target as HTMLSelectElement)
                                                .value,
                                        )
                                    "
                                >
                                    <option value="operational">
                                        Operativo
                                    </option>
                                    <option value="attention">Revisión</option>
                                    <option value="out_of_service">
                                        Fuera de servicio
                                    </option>
                                    <option value="retired">
                                        Retirado
                                    </option></select
                                ><b
                                    v-else
                                    class="asset-status"
                                    :class="selectedAsset.status"
                                    ><i />{{
                                        assetStatusLabel(selectedAsset.status)
                                    }}</b
                                >
                            </div>
                            <div>
                                <span>Ubicación</span
                                ><b>{{
                                    selectedAsset.location ?? 'Sin ubicación'
                                }}</b>
                            </div>
                            <div>
                                <span>Criticidad</span
                                ><b>{{
                                    priorityLabel(selectedAsset.criticality)
                                }}</b>
                            </div>
                            <div>
                                <span>Próximo preventivo</span
                                ><b>{{
                                    shortDate(selectedAsset.nextMaintenanceAt)
                                }}</b>
                            </div>
                            <div>
                                <span>Coste de adquisición</span
                                ><b>{{ money(selectedAsset.purchaseCost) }}</b>
                            </div>
                            <div class="asset-files">
                                <span>Documentos</span
                                ><label class="file-add"
                                    ><Paperclip :size="14" /> Adjuntar<input
                                        type="file"
                                        @change="
                                            uploadFile(
                                                $event,
                                                'assets',
                                                selectedAsset.id,
                                            )
                                        " /></label
                                ><a
                                    v-for="file in selectedAsset.attachments"
                                    :key="file.id"
                                    :href="`${base}/attachments/${file.id}`"
                                    ><FileText :size="13" />{{ file.name }}</a
                                >
                            </div>
                        </div>
                        <div class="asset-history">
                            <div>
                                <span>Historial de mantenimiento</span
                                ><small
                                    >{{ assetOrders.length }} órdenes
                                    vinculadas</small
                                >
                            </div>
                            <div
                                v-if="assetOrders.length"
                                class="asset-history-list"
                            >
                                <button
                                    v-for="order in assetOrders"
                                    :key="order.id"
                                    @click="
                                        selectedAsset = null;
                                        selectedOrder = order;
                                    "
                                >
                                    <span
                                        ><b>{{ order.title }}</b
                                        ><small
                                            >{{ order.number }} ·
                                            {{
                                                shortDate(order.createdAt)
                                            }}</small
                                        ></span
                                    ><span
                                        class="status-pill"
                                        :class="[
                                            order.status,
                                            statusColor(order.status),
                                        ]"
                                        >{{ statusLabel(order.status) }}</span
                                    >
                                </button>
                            </div>
                            <p v-else class="empty-inline">
                                Todavía no hay intervenciones asociadas a este
                                activo.
                            </p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button
                            class="button secondary-button"
                            @click="selectedAsset = null"
                        >
                            Cerrar ficha</button
                        ><button
                            v-if="permissions.ordersCreate"
                            class="button primary-button"
                            @click="
                                orderForm.asset_id = selectedAsset.id;
                                selectedAsset = null;
                                showOrderModal = true;
                            "
                        >
                            <Plus :size="15" /> Crear orden
                        </button>
                    </div>
                </div>
            </div></Transition
        >

        <Transition name="modal"
            ><div
                v-if="showSearch"
                class="modal-backdrop search-backdrop"
                @click.self="showSearch = false"
            >
                <div class="command-palette">
                    <div class="command-search">
                        <Search :size="19" /><input
                            v-model="searchTerm"
                            autofocus
                            placeholder="Busca órdenes y activos…"
                            @keydown.esc="showSearch = false"
                        /><kbd>ESC</kbd>
                    </div>
                    <div class="command-results">
                        <span class="command-label">NAVEGACIÓN</span
                        ><Link
                            v-for="section in navSections.flatMap(
                                (group) => group.items,
                            )"
                            :key="section.view"
                            :href="viewUrl(section.view)"
                            @click="showSearch = false"
                            ><component :is="section.icon" :size="16" />
                            {{ section.label }}
                            <span>Ir <ArrowRight :size="13" /></span></Link
                        ><template v-if="searchTerm"
                            ><span class="command-label">ÓRDENES</span
                            ><button
                                v-for="order in filteredOrders.slice(0, 5)"
                                :key="order.id"
                                @click="
                                    selectedOrder = order;
                                    showSearch = false;
                                "
                            >
                                <ClipboardList :size="16" /><span
                                    >{{ order.number }} ·
                                    {{ order.title }}</span
                                ><span>{{ statusLabel(order.status) }}</span>
                            </button></template
                        >
                    </div>
                    <div class="command-foot">
                        <span>↑↓ para navegar</span
                        ><span>↵ para seleccionar</span
                        ><span>ESC para cerrar</span>
                    </div>
                </div>
            </div></Transition
        >
        <Transition name="toast"
            ><div v-if="toastMessage" class="toast-message">
                <span><Check :size="15" /></span>{{ toastMessage }}
            </div></Transition
        >
    </div>
</template>
