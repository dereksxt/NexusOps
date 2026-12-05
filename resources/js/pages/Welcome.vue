<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Activity,
    ArrowDownRight,
    ArrowRight,
    ArrowUpRight,
    Boxes,
    Building2,
    CalendarCheck,
    ChartNoAxesCombined,
    Check,
    ClipboardList,
    Clock3,
    Package,
    Settings2,
    ShieldCheck,
    Sparkles,
    UsersRound,
    Wrench,
} from '@lucide/vue';
import { computed } from 'vue';

defineOptions({ layout: null as never });
const page = usePage<any>();
const startUrl = computed(() =>
    page.props.currentTeam
        ? `/${page.props.currentTeam.slug}/dashboard`
        : '/register',
);
const loggedIn = computed(() => !!page.props.auth?.user);
</script>

<template>
    <Head title="NexusOps · Operaciones bajo control">
        <meta
            name="description"
            content="La plataforma de operaciones y mantenimiento para gestionar activos, incidencias, equipos y recursos en un único espacio."
        />
    </Head>
    <div class="marketing-shell">
        <header class="marketing-header">
            <Link href="/" class="brand-mark"
                ><span class="brand-icon"><span /><span /><span /><span /></span
                ><span class="brand-word">nexus<span>ops</span></span></Link
            >
            <nav>
                <a href="#plataforma">Plataforma</a
                ><a href="#funciones">Funcionalidades</a
                ><a href="#planes">Planes</a>
            </nav>
            <div class="marketing-header-actions">
                <Link v-if="!loggedIn" href="/login" class="login-link"
                    >Iniciar sesión</Link
                ><Link :href="startUrl" class="button primary-button"
                    >{{ loggedIn ? 'Ir al workspace' : 'Probar gratis' }}
                    <ArrowUpRight :size="15"
                /></Link>
            </div>
        </header>

        <main>
            <section id="plataforma" class="marketing-hero">
                <div class="hero-grid" />
                <div class="marketing-hero-copy">
                    <div class="marketing-eyebrow">
                        <span /><Sparkles :size="13" /> EL CENTRO DE CONTROL DE
                        TUS INSTALACIONES
                    </div>
                    <h1>
                        Las operaciones<br />funcionan mejor<br /><em
                            >cuando están conectadas.</em
                        >
                    </h1>
                    <p>
                        Activos, técnicos, incidencias y preventivos en un solo
                        lugar. NexusOps ayuda a tu equipo a adelantarse a los
                        problemas y mantener cada espacio en marcha.
                    </p>
                    <div class="marketing-hero-actions">
                        <Link :href="startUrl" class="button primary-button"
                            >{{
                                loggedIn ? 'Abrir mi espacio' : 'Empieza gratis'
                            }}
                            <ArrowRight :size="16" /></Link
                        ><a href="#funciones" class="explore-link"
                            >Explorar plataforma <ArrowDownRight :size="15"
                        /></a>
                    </div>
                    <div class="marketing-proof">
                        <span
                            ><ShieldCheck :size="15" /> Espacios privados por
                            organización</span
                        ><i /><span>Sin tarjeta de crédito</span><i /><span
                            >Configuración en minutos</span
                        >
                    </div>
                </div>
                <div class="marketing-preview">
                    <div class="preview-window">
                        <div class="preview-topbar">
                            <div class="preview-brand">
                                <span class="mini-brand-mark">N</span
                                ><b>Nexus<span>Ops</span></b>
                            </div>
                            <div class="preview-tabs">
                                <span class="selected">Resumen</span
                                ><span>Órdenes</span><span>Activos</span>
                            </div>
                            <span class="preview-avatar">AM</span>
                        </div>
                        <div class="preview-content">
                            <div class="preview-heading">
                                <span
                                    ><small>MIÉRCOLES, 25 NOVIEMBRE</small
                                    ><b>Vista general</b></span
                                ><span class="preview-new"
                                    ><i /> OPERACIÓN ACTIVA</span
                                >
                            </div>
                            <div class="preview-metrics">
                                <div>
                                    <span>Órdenes abiertas</span><b>24</b
                                    ><small class="preview-up"
                                        ><ArrowUpRight :size="11" /> 8,4%</small
                                    ><i class="mini-chart"
                                        ><span
                                            v-for="height in [
                                                8, 12, 9, 15, 11, 17, 13, 20,
                                                16, 23,
                                            ]"
                                            :key="height"
                                            :style="{ height: `${height}px` }"
                                    /></i>
                                </div>
                                <div>
                                    <span>SLA cumplido</span><b>94%</b
                                    ><small class="preview-up"
                                        ><ArrowUpRight :size="11" /> 2,1%</small
                                    >
                                    <div class="preview-progress"><i /></div>
                                </div>
                                <div>
                                    <span>Tiempo medio</span
                                    ><b>2,4<small>h</small></b
                                    ><small class="preview-down"
                                        ><ArrowDownRight :size="11" />
                                        12%</small
                                    ><i class="preview-clock"
                                        ><Clock3 :size="28"
                                    /></i>
                                </div>
                            </div>
                            <div class="preview-lower">
                                <div class="preview-chart">
                                    <div>
                                        <b>Ritmo de trabajo</b
                                        ><small
                                            >Órdenes registradas y
                                            completadas</small
                                        >
                                    </div>
                                    <div class="preview-legend">
                                        <span><i /> Nuevas</span
                                        ><span><i /> Resueltas</span>
                                    </div>
                                    <div class="preview-bars">
                                        <div
                                            v-for="(bars, index) in [
                                                [30, 21],
                                                [50, 31],
                                                [38, 27],
                                                [64, 44],
                                                [48, 37],
                                                [80, 56],
                                                [60, 49],
                                            ]"
                                            :key="index"
                                        >
                                            <i
                                                :style="{
                                                    height: `${bars[0]}px`,
                                                }"
                                            /><i
                                                :style="{
                                                    height: `${bars[1]}px`,
                                                }"
                                            />
                                        </div>
                                    </div>
                                    <div class="preview-axis">
                                        <span>19 nov</span><span>21 nov</span
                                        ><span>23 nov</span><span>25 nov</span>
                                    </div>
                                </div>
                                <div class="preview-work">
                                    <div class="preview-work-head">
                                        <b>Órdenes recientes</b
                                        ><span
                                            >Ver todas <ArrowRight :size="10"
                                        /></span>
                                    </div>
                                    <div
                                        v-for="row in [
                                            {
                                                tag: 'NX-2511-087',
                                                name: 'Revisar sistema HVAC · Planta 2',
                                                status: 'En curso',
                                                color: 'mint',
                                            },
                                            {
                                                tag: 'NX-2511-086',
                                                name: 'Fuga de agua · Aseos norte',
                                                status: 'Prioridad alta',
                                                color: 'coral',
                                            },
                                            {
                                                tag: 'NX-2511-085',
                                                name: 'Inspección cuadro eléctrico',
                                                status: 'Programada',
                                                color: 'blue',
                                            },
                                        ]"
                                        :key="row.tag"
                                        class="preview-work-row"
                                    >
                                        <span
                                            class="preview-work-icon"
                                            :class="row.color"
                                            ><Wrench :size="12" /></span
                                        ><span
                                            ><small>{{ row.tag }}</small
                                            ><b>{{ row.name }}</b></span
                                        ><i :class="row.color">{{
                                            row.status
                                        }}</i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="preview-float-card">
                        <span class="float-icon"
                            ><CalendarCheck :size="15" /></span
                        ><span
                            ><b>Preventivo generado</b
                            ><small
                                >Compresor · Torre A · hace 4 min</small
                            ></span
                        ><Check :size="14" />
                    </div>
                    <div class="preview-orbit orbit-one" />
                    <div class="preview-orbit orbit-two" />
                </div>
                <div class="hero-bottom-note">
                    <span>DISEÑADO PARA OPERACIONES REALES</span
                    ><span
                        >Edificios <i>·</i> Oficinas <i>·</i> Retail
                        <i>·</i> Industria</span
                    >
                </div>
            </section>

            <section class="marketing-intro">
                <div class="marketing-section-tag">
                    <span>01</span> LA OPERACIÓN, EN UN SOLO LUGAR
                </div>
                <div class="marketing-intro-body">
                    <h2>
                        Menos apagar fuegos.<br /><em
                            >Más tiempo para mejorar.</em
                        >
                    </h2>
                    <div>
                        <p>
                            Cuando el equipo, las instalaciones y el trabajo
                            viven en sistemas separados, las incidencias se
                            pierden. NexusOps conecta la información y la
                            convierte en trabajo claro, medible y trazable.
                        </p>
                        <div class="intro-stat-row">
                            <span
                                ><b>360°</b
                                ><small>de visibilidad operativa</small></span
                            ><span
                                ><b>1 espacio</b
                                ><small>para cada organización</small></span
                            ><span
                                ><b>Siempre</b
                                ><small>al día y bajo control</small></span
                            >
                        </div>
                    </div>
                </div>
            </section>

            <section id="funciones" class="marketing-features">
                <div class="marketing-section-tag">
                    <span>02</span> UNA PLATAFORMA COMPLETA
                </div>
                <div class="feature-heading">
                    <div>
                        <h2>
                            Todo lo que hace<br />que un lugar
                            <em>funcione.</em>
                        </h2>
                    </div>
                    <p>
                        Desde el primer aviso hasta el informe mensual: cada
                        persona sabe qué toca, dónde y cuándo.
                    </p>
                </div>
                <div class="feature-grid">
                    <article class="feature-card feature-wide">
                        <div class="feature-card-copy">
                            <span class="feature-icon green"
                                ><ClipboardList :size="18" /></span
                            ><small>TRABAJO DIARIO</small>
                            <h3>
                                Del aviso a la<br />resolución, sin perderse.
                            </h3>
                            <p>
                                Ordena las incidencias por prioridad, asigna a
                                cada técnico y sigue el avance en lista o
                                Kanban. Comentarios, SLA, archivos e historial
                                incluidos.
                            </p>
                            <Link :href="startUrl"
                                >Explorar órdenes <ArrowRight :size="14"
                            /></Link>
                        </div>
                        <div class="feature-order-art">
                            <div class="order-art-head">
                                <span>ORDEN DE TRABAJO</span
                                ><span class="art-status">EN CURSO</span>
                            </div>
                            <div class="art-order-id">
                                NX-2511-087 <span>· 25 nov, 09:42</span>
                            </div>
                            <h4>Inspección sistema HVAC</h4>
                            <div class="art-asset">
                                <span><Wrench :size="13" /></span
                                ><b>Unidad de climatización</b
                                ><small>Torre A · Planta 2</small>
                            </div>
                            <div class="art-assignee">
                                <span class="art-avatar">LS</span
                                ><span
                                    ><b>Lucía Serrano</b
                                    ><small>Técnica asignada</small></span
                                ><span class="art-priority">ALTA</span>
                            </div>
                            <div class="art-progress"><i /></div>
                            <div class="art-progress-label">
                                <span>En intervención</span><b>68%</b>
                            </div>
                        </div>
                    </article>
                    <article class="feature-card">
                        <span class="feature-icon blue"
                            ><Boxes :size="18" /></span
                        ><small>ACTIVOS Y ESPACIOS</small>
                        <h3>Cada activo tiene<br />su propia historia.</h3>
                        <p>
                            Equipos, ubicaciones, documentación, ciclo de vida y
                            códigos QR en un registro único.
                        </p>
                        <div class="feature-mini-list">
                            <span
                                ><Check :size="13" /> Historial de
                                intervenciones</span
                            ><span
                                ><Check :size="13" /> Edificios, plantas y
                                salas</span
                            >
                        </div>
                    </article>
                    <article class="feature-card">
                        <span class="feature-icon amber"
                            ><CalendarCheck :size="18" /></span
                        ><small>MANTENIMIENTO PREVENTIVO</small>
                        <h3>Anticípate a la<br />siguiente avería.</h3>
                        <p>
                            Define intervalos, recibe avisos y genera órdenes
                            automáticamente antes de que el equipo falle.
                        </p>
                        <div class="feature-mini-list">
                            <span
                                ><Check :size="13" /> Calendario de
                                intervenciones</span
                            ><span
                                ><Check :size="13" /> Tareas recurrentes</span
                            >
                        </div>
                    </article>
                    <article class="feature-card">
                        <span class="feature-icon violet"
                            ><Package :size="18" /></span
                        ><small>INVENTARIO Y RECURSOS</small>
                        <h3>Material disponible<br />cuando hace falta.</h3>
                        <p>
                            Movimientos de stock conectados a las órdenes,
                            proveedores y alertas de nivel mínimo.
                        </p>
                        <div class="feature-mini-list">
                            <span
                                ><Check :size="13" /> Entradas y consumos
                                trazables</span
                            ><span
                                ><Check :size="13" /> Alertas de
                                reposición</span
                            >
                        </div>
                    </article>
                    <article class="feature-card">
                        <span class="feature-icon coral"
                            ><ChartNoAxesCombined :size="18" /></span
                        ><small>ANALÍTICA CLARA</small>
                        <h3>Decide con datos<br />de tu operación.</h3>
                        <p>
                            Visualiza el cumplimiento de SLA, los costes, las
                            averías repetidas y la carga de trabajo.
                        </p>
                        <div class="feature-mini-list">
                            <span
                                ><Check :size="13" /> Métricas por equipo y
                                activo</span
                            ><span><Check :size="13" /> Exportación CSV</span>
                        </div>
                    </article>
                </div>
            </section>

            <section class="marketing-trust">
                <div class="trust-copy">
                    <div class="marketing-section-tag">
                        <span>03</span> PENSADO PARA EQUIPOS
                    </div>
                    <h2>Una empresa.<br /><em>Un espacio de trabajo.</em></h2>
                    <p>
                        Organiza varias compañías con sus propios datos,
                        personas, ubicaciones y permisos. Invita al equipo y
                        define los roles que encajan con su forma de trabajar.
                    </p>
                    <div class="trust-checks">
                        <span
                            ><ShieldCheck :size="16" /> Datos aislados por
                            organización</span
                        ><span
                            ><UsersRound :size="16" /> Invitaciones por correo
                            electrónico</span
                        ><span
                            ><Settings2 :size="16" /> Roles predefinidos y
                            personalizados</span
                        >
                    </div>
                    <Link :href="startUrl" class="button primary-button"
                        >Conocer NexusOps <ArrowRight :size="15"
                    /></Link>
                </div>
                <div class="trust-visual">
                    <div class="trust-card trust-card-back">
                        <div class="trust-card-label">
                            EQUIPO DE MANTENIMIENTO
                        </div>
                        <div class="trust-team-list">
                            <span
                                ><i class="trust-avatar a1">LS</i> Lucía Serrano
                                <b>Técnica</b></span
                            ><span
                                ><i class="trust-avatar a2">MV</i> Marcos Vidal
                                <b>Técnico</b></span
                            ><span
                                ><i class="trust-avatar a3">AC</i> Ana Costa
                                <b>Manager</b></span
                            >
                        </div>
                    </div>
                    <div class="trust-card trust-card-front">
                        <div class="trust-org-head">
                            <span class="trust-org-icon"
                                ><Building2 :size="20" /></span
                            ><span
                                ><b>Nova Center</b
                                ><small>ORGANIZACIÓN ACTIVA</small></span
                            ><i><Check :size="14" /></i>
                        </div>
                        <div class="trust-org-stats">
                            <span><small>Activos</small><b>248</b></span
                            ><span><small>Miembros</small><b>12</b></span
                            ><span><small>Ubicaciones</small><b>4</b></span>
                        </div>
                        <div class="trust-role-note">
                            <ShieldCheck :size="15" /><span
                                ><b>Permisos bajo control</b
                                ><small
                                    >Cada rol ve lo que necesita.</small
                                ></span
                            ><ArrowUpRight :size="14" />
                        </div>
                    </div>
                    <div class="trust-seal">
                        <ShieldCheck :size="18" /><span
                            >DATOS SEPARADOS<br /><b>POR ORGANIZACIÓN</b></span
                        >
                    </div>
                </div>
            </section>

            <section id="planes" class="marketing-cta">
                <div class="cta-grid" />
                <span class="cta-orb"><Activity :size="24" /></span>
                <div class="marketing-section-tag">
                    <span>04</span> EMPIEZA POR TU OPERACIÓN
                </div>
                <h2>Todo bajo control.<br /><em>Desde el primer día.</em></h2>
                <p>
                    Activa tu espacio, añade a tu equipo y empieza a trabajar
                    con una visión completa de tus instalaciones.
                </p>
                <div class="marketing-hero-actions">
                    <Link :href="startUrl" class="button primary-button"
                        >{{
                            loggedIn
                                ? 'Ir al workspace'
                                : 'Crear mi espacio gratis'
                        }}
                        <ArrowRight :size="16" /></Link
                    ><Link v-if="!loggedIn" href="/login" class="explore-link"
                        >Ya tengo una cuenta <ArrowUpRight :size="14"
                    /></Link>
                </div>
                <div class="cta-foot">
                    <span><Check :size="13" /> Empieza gratis</span
                    ><span><Check :size="13" /> Sin tarjeta</span
                    ><span><Check :size="13" /> Cancela cuando quieras</span>
                </div>
            </section>
        </main>

        <footer class="marketing-footer">
            <Link href="/" class="brand-mark"
                ><span class="brand-icon"><span /><span /><span /><span /></span
                ><span class="brand-word">nexus<span>ops</span></span></Link
            ><span>© 2026 NexusOps · Operaciones con criterio.</span>
            <div>
                <a href="#plataforma">Plataforma</a
                ><a href="#funciones">Funcionalidades</a
                ><a href="mailto:soporte@nexusops.app">Contacto</a>
            </div>
        </footer>
    </div>
</template>
