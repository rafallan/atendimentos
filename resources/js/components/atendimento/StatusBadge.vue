<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';

const props = defineProps<{
    status: string;
}>();

const labels: Record<string, string> = {
    aguardando: 'Aguardando',
    chamada: 'Chamada',
    chamando: 'Chamando',
    atendendo: 'Atendendo',
    em_atendimento: 'Em atendimento',
    finalizado: 'Finalizado',
    finalizada: 'Finalizada',
    ausente: 'Ausente',
    cancelado: 'Cancelado',
    cancelada: 'Cancelada',
    expirada: 'Expirada',
    ativo: 'Ativo',
    inativo: 'Inativo',
    pausado: 'Pausado',
    livre: 'Livre',
    repeticao: 'Rechamada',
};

const label = computed(() => {
    if (labels[props.status]) {
        return labels[props.status];
    }

    return props.status
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
});

const variantClass = computed(() => {
    if (
        ['aguardando', 'ativo', 'livre', 'finalizado', 'finalizada'].includes(
            props.status,
        )
    ) {
        return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300';
    }

    if (
        ['chamada', 'chamando', 'atendendo', 'em_atendimento'].includes(
            props.status,
        )
    ) {
        return 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-300';
    }

    if (['ausente', 'pausado', 'repeticao'].includes(props.status)) {
        return 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-300';
    }

    if (['cancelado', 'cancelada', 'expirada'].includes(props.status)) {
        return 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-300';
    }

    return 'border-neutral-200 bg-neutral-50 text-neutral-700 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-300';
});
</script>

<template>
    <Badge variant="outline" :class="variantClass">
        {{ label }}
    </Badge>
</template>
