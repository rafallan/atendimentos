<script setup lang="ts">
import StatusBadge from '@/components/atendimento/StatusBadge.vue';

defineProps<{
    senha: {
        codigo: string;
        status: string;
        emitida_em?: string;
        chamada_em?: string | null;
        grupo_atendimento?: { nome: string; prefixo: string };
        tipo_prioridade?: { nome: string } | null;
        guiche?: { nome: string; numero: number } | null;
    };
}>();
</script>

<template>
    <div class="rounded-lg border bg-card p-4 text-card-foreground">
        <div class="flex items-start justify-between gap-3">
            <div>
                <div class="text-3xl font-semibold tracking-normal">
                    {{ senha.codigo }}
                </div>
                <div class="mt-1 text-sm text-muted-foreground">
                    {{ senha.grupo_atendimento?.nome }}
                    <span v-if="senha.tipo_prioridade"> · {{ senha.tipo_prioridade.nome }}</span>
                </div>
            </div>
            <StatusBadge :status="senha.status" />
        </div>

        <div v-if="senha.guiche" class="mt-4 text-sm">
            {{ senha.guiche.nome }}
        </div>
    </div>
</template>
