<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { RefreshCw } from '@lucide/vue';
import StatusBadge from '@/components/atendimento/StatusBadge.vue';
import { Button } from '@/components/ui/button';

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
        numero: number;
    };
};

defineProps<{
    chamadaAtual: Chamada | null;
    ultimasChamadas: Chamada[];
}>();

const atualizar = () => router.reload({ only: ['chamadaAtual', 'ultimasChamadas'] });
</script>

<template>
    <Head title="Painel publico" />

    <main class="min-h-screen bg-background p-4 text-foreground sm:p-8">
        <div class="mx-auto grid max-w-6xl gap-5 lg:grid-cols-[1fr_24rem]">
            <section class="flex min-h-[28rem] flex-col justify-between rounded-lg border bg-card p-6 text-card-foreground">
                <div class="flex items-center justify-between gap-3">
                    <h1 class="text-xl font-medium tracking-normal">Chamada atual</h1>
                    <Button variant="outline" size="icon" @click="atualizar" aria-label="Atualizar">
                        <RefreshCw class="size-4" />
                    </Button>
                </div>

                <div v-if="chamadaAtual" class="py-12 text-center">
                    <div class="text-7xl font-semibold tracking-normal sm:text-8xl">
                        {{ chamadaAtual.senha.codigo }}
                    </div>
                    <div class="mt-6 text-3xl font-medium tracking-normal">
                        {{ chamadaAtual.guiche.nome }}
                    </div>
                    <div class="mt-3 text-muted-foreground">
                        {{ chamadaAtual.senha.grupo_atendimento?.nome }}
                    </div>
                </div>

                <div v-else class="py-16 text-center text-muted-foreground">
                    Nenhuma chamada registrada.
                </div>
            </section>

            <aside class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="mb-4 text-sm font-medium text-muted-foreground">Ultimas chamadas</h2>
                <div class="grid gap-3">
                    <div
                        v-for="chamada in ultimasChamadas"
                        :key="chamada.id"
                        class="rounded-lg border p-3"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <div class="text-2xl font-semibold tracking-normal">
                                {{ chamada.senha.codigo }}
                            </div>
                            <StatusBadge :status="chamada.tipo" />
                        </div>
                        <div class="mt-2 text-sm text-muted-foreground">
                            {{ chamada.guiche.nome }}
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </main>
</template>
