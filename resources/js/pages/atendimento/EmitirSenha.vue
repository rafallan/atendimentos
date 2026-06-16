<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import SenhaController from '@/actions/App/Http/Controllers/SenhaController';
import SenhaCard from '@/components/atendimento/SenhaCard.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

type Grupo = {
    id: number;
    nome: string;
    prefixo: string;
    prioridade: number;
};

type TipoPrioridade = {
    id: number;
    nome: string;
};

type Senha = {
    codigo: string;
    status: string;
    grupo_atendimento?: { nome: string; prefixo: string };
    tipo_prioridade?: { nome: string } | null;
};

defineProps<{
    grupos: Grupo[];
    tiposPrioridade: TipoPrioridade[];
    ultimaSenha: Senha | null;
}>();
</script>

<template>
    <Head title="Emitir senha" />

    <main class="min-h-screen bg-background p-4 text-foreground sm:p-8">
        <div class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[1fr_22rem]">
            <section class="rounded-lg border bg-card p-5 text-card-foreground">
                <div class="mb-5">
                    <h1 class="text-2xl font-semibold tracking-normal">Emitir senha</h1>
                </div>

                <Form
                    :action="SenhaController.store().url"
                    method="post"
                    class="grid gap-5"
                    reset-on-success
                    v-slot="{ errors, processing }"
                >
                    <div class="grid gap-2">
                        <Label for="grupo_atendimento_id">Grupo</Label>
                        <select
                            id="grupo_atendimento_id"
                            name="grupo_atendimento_id"
                            required
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        >
                            <option value="">Selecione</option>
                            <option v-for="grupo in grupos" :key="grupo.id" :value="grupo.id">
                                {{ grupo.nome }} · {{ grupo.prefixo }}
                            </option>
                        </select>
                        <InputError :message="errors.grupo_atendimento_id" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="tipo_prioridade_id">Prioridade</Label>
                        <select
                            id="tipo_prioridade_id"
                            name="tipo_prioridade_id"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        >
                            <option value="">Sem prioridade especifica</option>
                            <option
                                v-for="tipoPrioridade in tiposPrioridade"
                                :key="tipoPrioridade.id"
                                :value="tipoPrioridade.id"
                            >
                                {{ tipoPrioridade.nome }}
                            </option>
                        </select>
                        <InputError :message="errors.tipo_prioridade_id" />
                    </div>

                    <Button class="w-fit" :disabled="processing">
                        {{ processing ? 'Emitindo...' : 'Emitir' }}
                    </Button>
                </Form>
            </section>

            <aside class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="mb-4 text-sm font-medium text-muted-foreground">Ultima senha</h2>
                <SenhaCard v-if="ultimaSenha" :senha="ultimaSenha" />
                <div v-else class="rounded-lg border border-dashed p-6 text-sm text-muted-foreground">
                    Nenhuma senha emitida nesta sessao.
                </div>
            </aside>
        </div>
    </main>
</template>
