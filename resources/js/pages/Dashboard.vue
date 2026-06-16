<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Clock, Headphones, MonitorSpeaker, Ticket } from '@lucide/vue';
import StatusBadge from '@/components/atendimento/StatusBadge.vue';
import { dashboard } from '@/routes';

type Chamada = {
    id: number;
    tipo: string;
    chamada_em: string;
    senha: {
        codigo: string;
        grupo_atendimento?: { nome: string };
    };
    guiche: {
        nome: string;
    };
};

const props = defineProps<{
    metricas: {
        aguardando: number;
        chamadas: number;
        emAtendimento: number;
        guichesAtivos: number;
    };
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

const cards = [
    { label: 'Aguardando', value: props.metricas.aguardando, icon: Clock },
    { label: 'Chamadas hoje', value: props.metricas.chamadas, icon: Ticket },
    { label: 'Em atendimento', value: props.metricas.emAtendimento, icon: Headphones },
    { label: 'Guiches ativos', value: props.metricas.guichesAtivos, icon: MonitorSpeaker },
];
</script>

<template>
    <Head title="Dashboard" />

    <div class="grid gap-4 p-4">
        <section class="grid gap-4 md:grid-cols-4">
            <div v-for="card in cards" :key="card.label" class="rounded-lg border bg-card p-4 text-card-foreground">
                <div class="flex items-center justify-between gap-3">
                    <div class="text-sm text-muted-foreground">{{ card.label }}</div>
                    <component :is="card.icon" class="size-4 text-muted-foreground" />
                </div>
                <div class="mt-3 text-3xl font-semibold tracking-normal">{{ card.value }}</div>
            </div>
        </section>

        <section class="rounded-lg border bg-card p-4 text-card-foreground">
            <h1 class="mb-4 text-xl font-semibold tracking-normal">Ultimas chamadas</h1>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] text-sm">
                    <thead class="text-left text-muted-foreground">
                        <tr class="border-b">
                            <th class="py-2 pr-3 font-medium">Senha</th>
                            <th class="py-2 pr-3 font-medium">Grupo</th>
                            <th class="py-2 pr-3 font-medium">Guiche</th>
                            <th class="py-2 pr-3 font-medium">Tipo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="chamada in ultimasChamadas" :key="chamada.id" class="border-b last:border-0">
                            <td class="py-3 pr-3 font-medium">{{ chamada.senha.codigo }}</td>
                            <td class="py-3 pr-3">{{ chamada.senha.grupo_atendimento?.nome }}</td>
                            <td class="py-3 pr-3">{{ chamada.guiche.nome }}</td>
                            <td class="py-3 pr-3"><StatusBadge :status="chamada.tipo" /></td>
                        </tr>
                        <tr v-if="ultimasChamadas.length === 0">
                            <td colspan="4" class="py-8 text-center text-muted-foreground">
                                Nenhuma chamada hoje.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
