<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { Megaphone, Play, RotateCcw } from '@lucide/vue';
import PainelAtendimentoController from '@/actions/App/Http/Controllers/PainelAtendimentoController';
import SenhaCard from '@/components/atendimento/SenhaCard.vue';
import StatusBadge from '@/components/atendimento/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { index as painelAtendimentoIndex } from '@/routes/painel-atendimento';

type Guiche = {
    id: number;
    nome: string;
    numero: number;
    status: string;
};

type Senha = {
    id: number;
    codigo: string;
    status: string;
    grupo_atendimento?: { nome: string; prefixo: string };
    tipo_prioridade?: { nome: string } | null;
    guiche?: Guiche | null;
};

type Atendimento = {
    id: number;
    status: string;
    senha: Senha;
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Painel de atendimento',
                href: painelAtendimentoIndex(),
            },
        ],
    },
});

const props = defineProps<{
    guiches: Guiche[];
    guicheAtual: Guiche | null;
    senhaAtual: Senha | null;
    atendimentoAtual: Atendimento | null;
    fila: Senha[];
}>();

const chamar = () => router.post(PainelAtendimentoController.chamar().url);
const repetir = () => props.senhaAtual && router.post(PainelAtendimentoController.repetir(props.senhaAtual.id).url);
const iniciar = () => props.senhaAtual && router.post(PainelAtendimentoController.iniciar(props.senhaAtual.id).url);
</script>

<template>
    <Head title="Painel de atendimento" />

    <div class="grid gap-4 p-4 lg:grid-cols-[1fr_22rem]">
        <section class="grid gap-4">
            <div class="rounded-lg border bg-card p-4 text-card-foreground">
                <Form
                    :action="PainelAtendimentoController.selecionarGuiche().url"
                    method="post"
                    class="flex flex-col gap-3 sm:flex-row sm:items-end"
                    v-slot="{ errors, processing }"
                >
                    <div class="grid flex-1 gap-2">
                        <Label for="guiche_id">Guiche</Label>
                        <select
                            id="guiche_id"
                            name="guiche_id"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            :default-value="guicheAtual?.id"
                        >
                            <option value="">Selecione</option>
                            <option v-for="guiche in guiches" :key="guiche.id" :value="guiche.id">
                                {{ guiche.nome }}
                            </option>
                        </select>
                        <InputError :message="errors.guiche_id" />
                    </div>
                    <Button :disabled="processing">
                        {{ processing ? 'Salvando...' : 'Usar guiche' }}
                    </Button>
                </Form>
            </div>

            <div class="grid gap-4 md:grid-cols-[1fr_18rem]">
                <div class="rounded-lg border bg-card p-4 text-card-foreground">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <div>
                            <h1 class="text-xl font-semibold tracking-normal">Atendimento</h1>
                            <p class="text-sm text-muted-foreground">
                                {{ guicheAtual?.nome ?? 'Nenhum guiche selecionado' }}
                            </p>
                        </div>
                        <Button :disabled="!guicheAtual" @click="chamar">
                            <Megaphone class="size-4" />
                            Chamar
                        </Button>
                    </div>

                    <SenhaCard v-if="senhaAtual" :senha="senhaAtual" />
                    <div v-else class="rounded-lg border border-dashed p-8 text-sm text-muted-foreground">
                        Nenhuma senha em chamada.
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <Button variant="outline" :disabled="!senhaAtual" @click="repetir">
                            <RotateCcw class="size-4" />
                            Repetir
                        </Button>
                        <Button :disabled="!senhaAtual || senhaAtual.status === 'atendendo'" @click="iniciar">
                            <Play class="size-4" />
                            Iniciar
                        </Button>
                    </div>
                </div>

                <div class="rounded-lg border bg-card p-4 text-card-foreground">
                    <h2 class="mb-4 text-sm font-medium text-muted-foreground">Atendimento atual</h2>
                    <div v-if="atendimentoAtual" class="grid gap-4">
                        <div>
                            <div class="text-3xl font-semibold tracking-normal">
                                {{ atendimentoAtual.senha.codigo }}
                            </div>
                            <StatusBadge class="mt-2" :status="atendimentoAtual.status" />
                        </div>

                        <Form
                            :action="PainelAtendimentoController.finalizar(atendimentoAtual.id).url"
                            method="patch"
                            class="grid gap-3"
                            v-slot="{ errors, processing }"
                        >
                            <select
                                name="status"
                                class="h-10 rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                required
                            >
                                <option value="finalizado">Finalizado</option>
                                <option value="ausente">Ausente</option>
                                <option value="cancelado">Cancelado</option>
                            </select>
                            <InputError :message="errors.status" />
                            <textarea
                                name="observacao"
                                rows="3"
                                class="rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                placeholder="Observacao"
                            />
                            <InputError :message="errors.observacao" />
                            <Button :disabled="processing">
                                {{ processing ? 'Finalizando...' : 'Finalizar' }}
                            </Button>
                        </Form>
                    </div>
                    <div v-else class="text-sm text-muted-foreground">
                        Nenhum atendimento em andamento.
                    </div>
                </div>
            </div>
        </section>

        <aside class="rounded-lg border bg-card p-4 text-card-foreground">
            <h2 class="mb-4 text-sm font-medium text-muted-foreground">Fila</h2>
            <div class="grid gap-3">
                <div v-for="senha in fila" :key="senha.id" class="rounded-lg border p-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="font-medium">{{ senha.codigo }}</div>
                        <StatusBadge :status="senha.status" />
                    </div>
                    <div class="mt-1 text-sm text-muted-foreground">
                        {{ senha.grupo_atendimento?.nome }}
                    </div>
                </div>
                <div v-if="fila.length === 0" class="text-sm text-muted-foreground">
                    Fila vazia.
                </div>
            </div>
        </aside>
    </div>
</template>
