<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import {
    Accessibility,
    Baby,
    Check,
    Copy,
    ExternalLink,
    Droplet,
    HeartHandshake,
    Maximize2,
    Printer,
    ShieldCheck,
    Ticket,
    Tv,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import SenhaController from '@/actions/App/Http/Controllers/SenhaController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { painelPublico } from '@/routes';
import { acompanhar, index as senhasIndex } from '@/routes/senhas';

type Grupo = {
    id: number;
    nome: string;
    prefixo: string;
    descricao: string | null;
    eh_prioritario: boolean;
    nivel_prioridade: number;
};

type TipoPrioridade = {
    id: number;
    nome: string;
    descricao: string | null;
    nivel_prioridade: number;
    sigla: string | null;
    cor: string;
    exige_comprovante: boolean;
    base_legal: string | null;
};

type UltimaSenha = {
    id: number;
    codigo: string;
    token: string;
    status: string;
    nivel_prioridade: number;
    nivel_label: string;
    emitida_em: string;
    posicao: number | null;
    tempo_estimado_minutos: number | null;
    grupo_atendimento?: { nome: string; prefixo: string } | null;
    tipo_prioridade?: { nome: string; exige_comprovante: boolean } | null;
};

const props = defineProps<{
    nomeUnidade: string;
    grupos: Grupo[];
    tiposPrioridade: TipoPrioridade[];
    ultimaSenha: UltimaSenha | null;
}>();

const page = usePage();
const emModoTotem = computed(() => page.url.includes('totem=1'));
const autenticado = computed(() => Boolean(page.props.auth?.user));

const grupoSelecionadoId = ref<number | null>(
    props.grupos.find((g) => !g.eh_prioritario)?.id ??
        props.grupos[0]?.id ??
        null,
);
const prioridadeSelecionadaId = ref<number | null>(null);
const linkCopiado = ref(false);

const prioridadeSelecionada = computed(
    () =>
        props.tiposPrioridade.find(
            (t) => t.id === prioridadeSelecionadaId.value,
        ) ?? null,
);

const grupoSelecionado = computed(
    () => props.grupos.find((g) => g.id === grupoSelecionadoId.value) ?? null,
);

const iconePrioridade = (sigla: string | null) => {
    if (sigla === 'PcD' || sigla === 'MR') {
        return Accessibility;
    }

    if (sigla === 'GS' || sigla === 'LC' || sigla === 'CC') {
        return Baby;
    }

    if (sigla === 'DS') {
        return Droplet;
    }

    if (sigla === '80+') {
        return ShieldCheck;
    }

    if (sigla === 'TEA') {
        return HeartHandshake;
    }

    return Users;
};

const nivelCorClass = (nivel: number, selecionado: boolean) => {
    if (!selecionado) {
        return 'border-border bg-card hover:bg-muted/60';
    }

    if (nivel === 1) {
        return 'border-amber-500 bg-amber-50 ring-2 ring-amber-400/60 dark:bg-amber-950/40';
    }

    if (nivel === 3) {
        return 'border-violet-500 bg-violet-50 ring-2 ring-violet-400/60 dark:bg-violet-950/40';
    }

    return 'border-sky-500 bg-sky-50 ring-2 ring-sky-400/60 dark:bg-sky-950/40';
};

const imprimirSenha = () => {
    window.print();
};

const copiarLink = async () => {
    if (!props.ultimaSenha) {
        return;
    }

    const url = `${window.location.origin}${acompanhar.url(props.ultimaSenha.token)}`;

    try {
        await navigator.clipboard.writeText(url);
        linkCopiado.value = true;
        setTimeout(() => (linkCopiado.value = false), 2500);
    } catch {
        // Ignora se clipboard não estiver disponível
    }
};
</script>

<template>
    <Head :title="`Emitir senha · ${nomeUnidade}`" />

    <main
        class="bg-background p-4 text-foreground sm:p-6 print:bg-white print:p-0"
    >
        <div class="mx-auto grid max-w-6xl gap-6 print:hidden">
            <header
                class="flex flex-wrap items-center justify-between gap-4 border-b pb-4"
            >
                <div>
                    <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
                        {{ nomeUnidade }}
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Retire sua senha informando o tipo de atendimento e, se
                        aplicável, a prioridade legal.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        v-if="autenticado && !emModoTotem"
                        :href="senhasIndex({ query: { totem: '1' } })"
                        class="inline-flex h-10 items-center gap-2 rounded-lg border px-4 text-sm font-medium hover:bg-muted"
                    >
                        <Maximize2 class="size-4" />
                        Modo totem
                    </Link>
                    <Link
                        :href="painelPublico()"
                        class="inline-flex h-10 items-center gap-2 rounded-lg border px-4 text-sm font-medium hover:bg-muted"
                    >
                        <Tv class="size-4" />
                        Painel público (TV)
                    </Link>
                </div>
            </header>

            <div class="grid gap-6 lg:grid-cols-[1fr_24rem]">
                <section
                    class="rounded-xl border bg-card p-5 text-card-foreground shadow-sm sm:p-6"
                >
                    <Form
                        :action="SenhaController.store().url"
                        method="post"
                        class="grid gap-6"
                        v-slot="{ errors, processing }"
                    >
                        <input
                            type="hidden"
                            name="grupo_atendimento_id"
                            :value="grupoSelecionadoId ?? ''"
                        />
                        <input
                            type="hidden"
                            name="tipo_prioridade_id"
                            :value="prioridadeSelecionadaId ?? ''"
                        />

                        <!-- Passo 1: Fila / Serviço -->
                        <div>
                            <h2 class="mb-3 text-base font-semibold">
                                1. Escolha o atendimento
                            </h2>
                            <div
                                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
                            >
                                <button
                                    v-for="grupo in grupos"
                                    :key="grupo.id"
                                    type="button"
                                    @click="grupoSelecionadoId = grupo.id"
                                    class="flex flex-col items-start rounded-xl border p-4 text-left transition"
                                    :class="
                                        grupoSelecionadoId === grupo.id
                                            ? 'border-primary bg-primary/5 ring-2 ring-primary/40'
                                            : 'border-border bg-background hover:bg-muted/60'
                                    "
                                >
                                    <div
                                        class="flex w-full items-center justify-between gap-2"
                                    >
                                        <span
                                            class="rounded-md border bg-muted px-2 py-0.5 font-mono text-sm font-bold"
                                        >
                                            {{ grupo.prefixo }}
                                        </span>
                                        <Check
                                            v-if="
                                                grupoSelecionadoId === grupo.id
                                            "
                                            class="size-4 text-primary"
                                        />
                                    </div>
                                    <div class="mt-2 font-semibold">
                                        {{ grupo.nome }}
                                    </div>
                                    <p
                                        v-if="grupo.descricao"
                                        class="mt-1 line-clamp-2 text-xs text-muted-foreground"
                                    >
                                        {{ grupo.descricao }}
                                    </p>
                                </button>
                            </div>
                            <InputError
                                :message="errors.grupo_atendimento_id"
                            />
                        </div>

                        <!-- Passo 2: Prioridade legal -->
                        <div>
                            <div
                                class="mb-3 flex flex-wrap items-center justify-between gap-2"
                            >
                                <h2 class="text-base font-semibold">
                                    2. Possui prioridade legal? (opcional)
                                </h2>
                                <button
                                    v-if="prioridadeSelecionadaId !== null"
                                    type="button"
                                    @click="prioridadeSelecionadaId = null"
                                    class="text-xs font-medium text-muted-foreground underline hover:text-foreground"
                                >
                                    Atendimento comum (limpar)
                                </button>
                            </div>

                            <div class="grid gap-2.5 sm:grid-cols-2">
                                <button
                                    type="button"
                                    @click="prioridadeSelecionadaId = null"
                                    class="flex items-start gap-3 rounded-xl border p-3.5 text-left transition"
                                    :class="
                                        prioridadeSelecionadaId === null
                                            ? 'border-emerald-500 bg-emerald-50 ring-2 ring-emerald-400/50 dark:bg-emerald-950/30'
                                            : 'border-border bg-card hover:bg-muted/60'
                                    "
                                >
                                    <Users
                                        class="mt-0.5 size-5 shrink-0 text-emerald-600"
                                    />
                                    <div>
                                        <div class="text-sm font-semibold">
                                            Sem prioridade (Comum)
                                        </div>
                                        <div
                                            class="text-xs text-muted-foreground"
                                        >
                                            Fila geral por ordem de chegada.
                                        </div>
                                    </div>
                                </button>

                                <button
                                    v-for="tipo in tiposPrioridade"
                                    :key="tipo.id"
                                    type="button"
                                    @click="prioridadeSelecionadaId = tipo.id"
                                    class="flex items-start gap-3 rounded-xl border p-3.5 text-left transition"
                                    :class="
                                        nivelCorClass(
                                            tipo.nivel_prioridade,
                                            prioridadeSelecionadaId === tipo.id,
                                        )
                                    "
                                >
                                    <component
                                        :is="iconePrioridade(tipo.sigla)"
                                        class="mt-0.5 size-5 shrink-0"
                                        :class="
                                            tipo.nivel_prioridade === 1
                                                ? 'text-amber-600'
                                                : tipo.nivel_prioridade === 3
                                                  ? 'text-violet-600'
                                                  : 'text-sky-600'
                                        "
                                    />
                                    <div class="min-w-0 flex-1">
                                        <div
                                            class="flex flex-wrap items-center gap-1.5"
                                        >
                                            <span
                                                class="text-sm font-semibold"
                                                >{{ tipo.nome }}</span
                                            >
                                            <span
                                                v-if="
                                                    tipo.nivel_prioridade === 1
                                                "
                                                class="rounded bg-amber-200 px-1.5 py-0.5 text-[10px] font-bold text-amber-900 uppercase"
                                            >
                                                Especial
                                            </span>
                                            <span
                                                v-else-if="
                                                    tipo.nivel_prioridade === 3
                                                "
                                                class="rounded bg-violet-200 px-1.5 py-0.5 text-[10px] font-bold text-violet-900 uppercase"
                                            >
                                                Após priorit.
                                            </span>
                                        </div>
                                        <div
                                            v-if="tipo.exige_comprovante"
                                            class="mt-0.5 text-[11px] font-medium text-amber-700 dark:text-amber-300"
                                        >
                                            Apresentar comprovante no guichê
                                        </div>
                                        <div
                                            v-else-if="tipo.base_legal"
                                            class="mt-0.5 text-[11px] text-muted-foreground"
                                        >
                                            {{ tipo.base_legal }}
                                        </div>
                                    </div>
                                </button>
                            </div>
                            <InputError :message="errors.tipo_prioridade_id" />
                        </div>

                        <div
                            v-if="
                                prioridadeSelecionada &&
                                grupoSelecionado &&
                                !grupoSelecionado.eh_prioritario
                            "
                            class="rounded-lg border border-sky-300 bg-sky-50 px-4 py-3 text-sm text-sky-900 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-200"
                        >
                            Sua senha será encaminhada automaticamente para a
                            fila de prioridade correspondente (<strong>{{
                                prioridadeSelecionada.nome
                            }}</strong
                            >).
                        </div>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <Button
                                size="lg"
                                class="min-w-48 text-base"
                                :disabled="processing || !grupoSelecionadoId"
                            >
                                <Ticket class="size-5" />
                                {{
                                    processing
                                        ? 'Emitindo senha...'
                                        : 'Emitir senha'
                                }}
                            </Button>
                        </div>
                    </Form>
                </section>

                <!-- Última senha emitida -->
                <aside
                    class="rounded-xl border bg-card p-5 text-card-foreground shadow-sm"
                >
                    <h2
                        class="mb-4 text-sm font-semibold tracking-wide text-muted-foreground uppercase"
                    >
                        Sua senha
                    </h2>

                    <div v-if="ultimaSenha" class="grid gap-4">
                        <div
                            class="rounded-xl border-2 border-dashed p-5 text-center"
                        >
                            <div
                                class="text-xs font-semibold tracking-widest text-muted-foreground uppercase"
                            >
                                {{ ultimaSenha.nivel_label }}
                            </div>
                            <div
                                class="mt-2 text-6xl font-black tracking-tight tabular-nums"
                            >
                                {{ ultimaSenha.codigo }}
                            </div>
                            <div class="mt-2 text-sm text-muted-foreground">
                                {{ ultimaSenha.grupo_atendimento?.nome }}
                            </div>
                            <div class="mt-1 text-xs text-muted-foreground">
                                Emitida em {{ ultimaSenha.emitida_em }}
                            </div>

                            <div
                                v-if="ultimaSenha.posicao !== null"
                                class="mt-4 grid grid-cols-2 gap-2 rounded-lg border bg-muted/40 p-3 text-xs"
                            >
                                <div>
                                    <div class="text-muted-foreground">
                                        Posição
                                    </div>
                                    <div class="text-lg font-bold tabular-nums">
                                        {{ ultimaSenha.posicao }}º
                                    </div>
                                </div>
                                <div>
                                    <div class="text-muted-foreground">
                                        Espera est.
                                    </div>
                                    <div class="text-lg font-bold tabular-nums">
                                        ~{{
                                            ultimaSenha.tempo_estimado_minutos ??
                                            1
                                        }}
                                        min
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Button
                                variant="default"
                                class="w-full"
                                @click="imprimirSenha"
                            >
                                <Printer class="size-4" />
                                Imprimir comprovante
                            </Button>
                            <Link
                                :href="acompanhar(ultimaSenha.token)"
                                class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-md border px-4 text-sm font-medium hover:bg-muted"
                            >
                                <ExternalLink class="size-4" />
                                Acompanhar pelo celular
                            </Link>
                            <Button
                                variant="outline"
                                class="w-full"
                                @click="copiarLink"
                            >
                                <Check
                                    v-if="linkCopiado"
                                    class="size-4 text-emerald-600"
                                />
                                <Copy v-else class="size-4" />
                                {{
                                    linkCopiado
                                        ? 'Link copiado!'
                                        : 'Copiar link de acompanhamento'
                                }}
                            </Button>
                        </div>

                        <p
                            v-if="
                                ultimaSenha.tipo_prioridade?.exige_comprovante
                            "
                            class="text-xs text-amber-700 dark:text-amber-300"
                        >
                            Lembre-se de apresentar documento/comprovante ao ser
                            chamado no guichê.
                        </p>
                    </div>

                    <div
                        v-else
                        class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground"
                    >
                        <Ticket class="mx-auto mb-2 size-8 opacity-40" />
                        Nenhuma senha emitida nesta sessão.
                    </div>
                </aside>
            </div>
        </div>

        <!-- Comprovante otimizado para impressão térmica (58mm/80mm) -->
        <div
            v-if="ultimaSenha"
            class="hidden text-center text-black print:block print:w-[76mm] print:p-3"
        >
            <div class="text-sm font-bold uppercase">{{ nomeUnidade }}</div>
            <div class="my-2 border-y border-dashed border-black py-3">
                <div class="text-xs uppercase">
                    {{ ultimaSenha.nivel_label }}
                </div>
                <div
                    class="my-1 text-5xl font-black tracking-tight tabular-nums"
                >
                    {{ ultimaSenha.codigo }}
                </div>
                <div class="text-xs">
                    {{ ultimaSenha.grupo_atendimento?.nome }}
                </div>
            </div>
            <div class="text-xs">Emitida em {{ ultimaSenha.emitida_em }}</div>
            <div v-if="ultimaSenha.posicao !== null" class="mt-1 text-xs">
                Posição inicial: {{ ultimaSenha.posicao }}º · Espera est.: ~{{
                    ultimaSenha.tempo_estimado_minutos ?? 1
                }}
                min
            </div>
            <div class="mt-3 text-[10px]">
                Acompanhe pelo painel ou em /acompanhar/{{ ultimaSenha.token }}
            </div>
        </div>
    </main>
</template>
