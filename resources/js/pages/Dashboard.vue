<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Clock,
    Headphones,
    MonitorSpeaker,
    Timer,
    Tv,
    UserX,
} from '@lucide/vue';
import { computed } from 'vue';
import StatusBadge from '@/components/atendimento/StatusBadge.vue';
import { dashboard, painelPublico } from '@/routes';
import { index as painelAtendimento } from '@/routes/painel-atendimento';

type Chamada = {
    id: number;
    tipo: string;
    hora: string;
    senha: {
        codigo: string;
        nivel_label: string;
        grupo_atendimento?: { nome: string } | null;
    };
    guiche: { nome: string };
};

const props = defineProps<{
    metricas: {
        aguardando: number;
        chamadas: number;
        emAtendimento: number;
        finalizadas: number;
        ausentes: number;
        canceladas: number;
        guichesAtivos: number;
        tmeMinutos: number;
        tmaMinutos: number;
        taxaAusencia: number;
    };
    porNivel: {
        nivel: number;
        label: string;
        total: number;
        aguardando: number;
        tme_minutos: number;
    }[];
    porHora: { hora: string; total: number }[];
    produtividadeGuiches: {
        id: number;
        nome: string;
        status: string;
        finalizados: number;
        ausentes: number;
        em_atendimento: number;
        tma_minutos: number;
    }[];
    ultimasChamadas: Chamada[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const cards = computed(() => [
    {
        label: 'Aguardando',
        value: props.metricas.aguardando,
        icon: Clock,
        suffix: '',
    },
    {
        label: 'Em atendimento',
        value: props.metricas.emAtendimento,
        icon: Headphones,
        suffix: '',
    },
    {
        label: 'Finalizadas hoje',
        value: props.metricas.finalizadas,
        icon: CheckCircle2,
        suffix: '',
    },
    {
        label: 'Guichês ativos',
        value: props.metricas.guichesAtivos,
        icon: MonitorSpeaker,
        suffix: '',
    },
    {
        label: 'TME (espera)',
        value: props.metricas.tmeMinutos,
        icon: Timer,
        suffix: ' min',
    },
    {
        label: 'TMA (atendimento)',
        value: props.metricas.tmaMinutos,
        icon: Timer,
        suffix: ' min',
    },
    {
        label: 'Ausentes',
        value: props.metricas.ausentes,
        icon: UserX,
        suffix: '',
    },
    {
        label: 'Taxa de ausência',
        value: props.metricas.taxaAusencia,
        icon: UserX,
        suffix: '%',
    },
]);

const maxHora = computed(() =>
    Math.max(1, ...props.porHora.map((h) => h.total)),
);
</script>

<template>
    <Head title="Dashboard" />

    <div class="grid gap-4 p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Visão operacional de hoje
                </h1>
                <p class="text-sm text-muted-foreground">
                    Indicadores de fila, SLA de espera, produtividade e
                    prioridades legais.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link
                    :href="painelAtendimento()"
                    class="inline-flex h-9 items-center gap-2 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                >
                    <Headphones class="size-4" />
                    Ir para atendimento
                </Link>
                <Link
                    :href="painelPublico()"
                    class="inline-flex h-9 items-center gap-2 rounded-md border px-3 text-sm font-medium hover:bg-muted"
                >
                    <Tv class="size-4" />
                    Abrir painel TV
                </Link>
            </div>
        </div>

        <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div
                v-for="card in cards"
                :key="card.label"
                class="rounded-lg border bg-card p-4 text-card-foreground"
            >
                <div class="flex items-center justify-between gap-3">
                    <div class="text-xs font-medium text-muted-foreground">
                        {{ card.label }}
                    </div>
                    <component
                        :is="card.icon"
                        class="size-4 text-muted-foreground"
                    />
                </div>
                <div
                    class="mt-2 text-3xl font-bold tracking-tight tabular-nums"
                >
                    {{ card.value
                    }}<span
                        class="text-base font-medium text-muted-foreground"
                        >{{ card.suffix }}</span
                    >
                </div>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-[1fr_24rem]">
            <!-- Chamadas por hora -->
            <div class="rounded-lg border bg-card p-4 text-card-foreground">
                <h2 class="mb-4 text-base font-semibold">
                    Volume de chamadas por hora
                </h2>
                <div class="flex h-44 items-end gap-1.5 sm:gap-2">
                    <div
                        v-for="item in porHora"
                        :key="item.hora"
                        class="flex flex-1 flex-col items-center justify-end gap-1"
                        :title="`${item.hora}: ${item.total} chamada(s)`"
                    >
                        <span
                            v-if="item.total > 0"
                            class="text-[10px] font-semibold text-muted-foreground tabular-nums"
                        >
                            {{ item.total }}
                        </span>
                        <div
                            class="w-full rounded-t bg-primary/80 transition-all"
                            :style="{
                                height: `${Math.max(4, (item.total / maxHora) * 120)}px`,
                                opacity: item.total > 0 ? 1 : 0.15,
                            }"
                        />
                        <span class="text-[10px] text-muted-foreground">{{
                            item.hora
                        }}</span>
                    </div>
                </div>
            </div>

            <!-- Distribuição por nível legal -->
            <div class="rounded-lg border bg-card p-4 text-card-foreground">
                <h2 class="mb-4 text-base font-semibold">
                    Por nível de prioridade
                </h2>
                <div class="grid gap-3">
                    <div
                        v-for="nivel in porNivel"
                        :key="nivel.nivel"
                        class="rounded-lg border p-3 text-sm"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium">{{ nivel.label }}</span>
                            <span class="font-bold tabular-nums">{{
                                nivel.total
                            }}</span>
                        </div>
                        <div
                            class="mt-1 flex items-center justify-between text-xs text-muted-foreground"
                        >
                            <span>Aguardando: {{ nivel.aguardando }}</span>
                            <span>TME: {{ nivel.tme_minutos }} min</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-2">
            <!-- Produtividade por guichê -->
            <div class="rounded-lg border bg-card p-4 text-card-foreground">
                <h2 class="mb-4 text-base font-semibold">
                    Produtividade por guichê
                </h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-left text-xs text-muted-foreground">
                            <tr class="border-b">
                                <th class="py-2 pr-3 font-medium">Guichê</th>
                                <th class="py-2 pr-3 font-medium">Status</th>
                                <th class="py-2 pr-3 font-medium">Finaliz.</th>
                                <th class="py-2 pr-3 font-medium">Ausent.</th>
                                <th class="py-2 font-medium">TMA</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="g in produtividadeGuiches"
                                :key="g.id"
                                class="border-b last:border-0"
                            >
                                <td class="py-2.5 pr-3 font-medium">
                                    {{ g.nome }}
                                </td>
                                <td class="py-2.5 pr-3">
                                    <StatusBadge :status="g.status" />
                                </td>
                                <td class="py-2.5 pr-3 tabular-nums">
                                    {{ g.finalizados }}
                                </td>
                                <td class="py-2.5 pr-3 tabular-nums">
                                    {{ g.ausentes }}
                                </td>
                                <td class="py-2.5 tabular-nums">
                                    {{ g.tma_minutos }} min
                                </td>
                            </tr>
                            <tr v-if="produtividadeGuiches.length === 0">
                                <td
                                    colspan="5"
                                    class="py-6 text-center text-muted-foreground"
                                >
                                    Nenhum guichê ativo.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Últimas chamadas -->
            <div class="rounded-lg border bg-card p-4 text-card-foreground">
                <h2 class="mb-4 text-base font-semibold">
                    Últimas chamadas de hoje
                </h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="text-left text-xs text-muted-foreground">
                            <tr class="border-b">
                                <th class="py-2 pr-3 font-medium">Senha</th>
                                <th class="py-2 pr-3 font-medium">Nível</th>
                                <th class="py-2 pr-3 font-medium">Guichê</th>
                                <th class="py-2 pr-3 font-medium">Hora</th>
                                <th class="py-2 font-medium">Tipo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="chamada in ultimasChamadas"
                                :key="chamada.id"
                                class="border-b last:border-0"
                            >
                                <td class="py-2.5 pr-3 font-bold tabular-nums">
                                    {{ chamada.senha.codigo }}
                                </td>
                                <td class="py-2.5 pr-3 text-xs">
                                    {{ chamada.senha.nivel_label }}
                                </td>
                                <td class="py-2.5 pr-3">
                                    {{ chamada.guiche.nome }}
                                </td>
                                <td class="py-2.5 pr-3 font-mono text-xs">
                                    {{ chamada.hora }}
                                </td>
                                <td class="py-2.5">
                                    <StatusBadge :status="chamada.tipo" />
                                </td>
                            </tr>
                            <tr v-if="ultimasChamadas.length === 0">
                                <td
                                    colspan="5"
                                    class="py-6 text-center text-muted-foreground"
                                >
                                    Nenhuma chamada registrada hoje.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</template>
