<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Activity,
    ArrowUpRight,
    Boxes,
    CalendarCheck,
    Check,
    ShieldCheck,
    Wrench,
} from '@lucide/vue';
import { home } from '@/routes';

defineProps<{ title?: string; description?: string }>();
</script>

<template>
    <div class="auth-experience">
        <aside class="auth-showcase">
            <div class="auth-showcase-glow" />
            <Link href="/" class="auth-brand" aria-label="NexusOps, inicio">
                <span class="brand-icon"><span /><span /><span /><span /></span>
                <span class="brand-word">nexus<span>ops</span></span>
            </Link>

            <div class="auth-showcase-copy">
                <span class="auth-eyebrow"
                    ><Activity :size="15" /> OPERACIONES CONECTADAS</span
                >
                <h1>Tu operación,<br />siempre en<br /><em>movimiento.</em></h1>
                <p>
                    Todo lo que mantiene tus instalaciones en marcha, reunido en
                    un solo espacio de trabajo.
                </p>
                <div class="auth-benefits">
                    <span
                        ><Check :size="15" /> Incidencias y órdenes bajo
                        control</span
                    >
                    <span
                        ><Check :size="15" /> Activos e historial siempre
                        accesibles</span
                    >
                    <span
                        ><Check :size="15" /> Tu equipo, coordinado en tiempo
                        real</span
                    >
                </div>
            </div>

            <div class="auth-preview-card">
                <div class="auth-preview-top">
                    <span class="auth-preview-icon"><Wrench :size="17" /></span
                    ><span
                        ><small>ORDEN PRIORITARIA</small
                        ><b>Revisión de climatización</b></span
                    ><i>EN CURSO</i>
                </div>
                <div class="auth-preview-bottom">
                    <span><Boxes :size="14" /> Torre Norte · Planta 3</span
                    ><span><CalendarCheck :size="14" /> Hoy, 10:30</span>
                </div>
            </div>
            <div class="auth-showcase-foot">
                <ShieldCheck :size="15" /> Espacio privado y seguro para tu
                organización
            </div>
            <div class="auth-decoration auth-decoration-one" />
            <div class="auth-decoration auth-decoration-two" />
        </aside>

        <main class="auth-main">
            <div class="auth-main-top">
                <span>¿Necesitas ayuda?</span
                ><a href="mailto:soporte@nexusops.app"
                    >Contactar con soporte <ArrowUpRight :size="14"
                /></a>
            </div>
            <section class="auth-form-card">
                <Link href="/" class="auth-mobile-brand"
                    ><span class="brand-icon"
                        ><span /><span /><span /><span /></span
                    ><span class="brand-word">nexus<span>ops</span></span></Link
                >
                <div class="auth-heading">
                    <span class="auth-heading-mark"
                        ><Activity :size="17" /></span
                    ><span class="auth-heading-label"
                        >TU ESPACIO DE TRABAJO</span
                    >
                    <h2>{{ title }}</h2>
                    <p>{{ description }}</p>
                </div>
                <slot />
                <div class="auth-privacy">
                    <ShieldCheck :size="14" /> Tus datos están protegidos y
                    aislados por organización.
                </div>
            </section>
            <footer class="auth-footer">
                <span>© 2026 NexusOps</span
                ><span>Operaciones con criterio.</span>
            </footer>
        </main>
    </div>
</template>
