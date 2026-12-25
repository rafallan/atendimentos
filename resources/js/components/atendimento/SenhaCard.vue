<script setup lang="ts">
import { computed } from 'vue';
import StatusBadge from '@/components/atendimento/StatusBadge.vue';

const props = defineProps<{
    senha: {
        codigo: string;
        status: string;
        nivel_prioridade?: number;
        emitida_em?: string;
        chamada_em?: string | null;
        rechamadas_count?: number;
        observacao_triagem?: string | null;
        grupo_atendimento?: { nome: string; prefixo: string };
        tipo_prioridade?: {
            nome: string;
            sigla?: string | null;
            exige_comprovante?: boolean;
        } | null;
        guiche?: { nome: string; numero?: number } | null;
        origem_guiche?: { nome: string } | null;
    };
}>();

const accentClass = computed(() => {
    if (props.senha.nivel_prioridade === 1) {
        return 'border-amber-400/70 bg-amber-50/40 dark:border-amber-700/70 dark:bg-amber-950/20';
    }

    if (props.senha.nivel_prioridade === 2) {
        return 'border-sky-400/70 bg-sky-50/40 dark:border-sky-700/70 dark:bg-sky-950/20';
    }

    if (props.senha.nivel_prioridade === 3) {
        return 'border-violet-400/70 bg-violet-50/40 dark:border-violet-700/70 dark:bg-violet-950/20';
    }

    return 'bg-card';
});

const nivelLabel = computed(() => {
    if (props.senha.nivel_prioridade === 1) {
        return 'Especial 80+';
    }

    if (props.senha.nivel_prioridade === 2) {
        return 'Prioritário legal';
    }

    if (props.senha.nivel_prioridade === 3) {
        return 'Doador de sangue';
    }

    return null;
});
</script>

<template>
    <div
        class="rounded-lg border p-4 text-card-foreground"
        :class="accentClass"
    >
        <div class="flex items-start justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="text-4xl font-bold tracking-tight tabular-nums"
                    >
                        {{ senha.codigo }}
                    </span>
                    <span
                        v-if="nivelLabel"
                        class="rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                        :class="
                            senha.nivel_prioridade === 1
                                ? 'border-amber-400 bg-amber-100 text-amber-900 dark:border-amber-700 dark:bg-amber-900/50 dark:text-amber-200'
                                : senha.nivel_prioridade === 3
                                  ? 'border-violet-400 bg-violet-100 text-violet-900 dark:border-violet-700 dark:bg-violet-900/50 dark:text-violet-200'
                                  : 'border-sky-400 bg-sky-100 text-sky-900 dark:border-sky-700 dark:bg-sky-900/50 dark:text-sky-200'
                        "
                    >
                        {{ nivelLabel }}
                    </span>
                </div>
                <div class="mt-1.5 text-sm text-muted-foreground">
                    {{ senha.grupo_atendimento?.nome }}
                    <span v-if="senha.tipo_prioridade">
                        · {{ senha.tipo_prioridade.nome }}</span
                    >
                </div>
            </div>
            <StatusBadge :status="senha.status" />
        </div>

        <div
            class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground"
        >
            <span v-if="senha.guiche" class="font-medium text-foreground">
                {{ senha.guiche.nome }}
            </span>
            <span v-if="senha.rechamadas_count && senha.rechamadas_count > 0">
                Rechamadas: {{ senha.rechamadas_count }}
            </span>
            <span
                v-if="senha.tipo_prioridade?.exige_comprovante"
                class="font-medium text-amber-700 dark:text-amber-300"
            >
                Conferir comprovante
            </span>
            <span v-if="senha.origem_guiche">
                Transferida de {{ senha.origem_guiche.nome }}
            </span>
        </div>

        <p
            v-if="senha.observacao_triagem"
            class="mt-2 rounded border bg-background/60 px-2.5 py-1.5 text-xs text-muted-foreground"
        >
            {{ senha.observacao_triagem }}
        </p>
    </div>
</template>
