<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRightLeft,
    Clock,
    Megaphone,
    PauseCircle,
    Play,
    PlayCircle,
    RotateCcw,
    Trash2,
    UserX,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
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
    status: 'ativo' | 'inativo' | 'pausado';
    motivo_pausa: string | null;
    exclusivo_grupo: boolean;
    grupo_atendimento?: {
        id: number;
        nome: string;
        prefixo: string;
        eh_prioritario: boolean;
    } | null;
};

type GrupoDestino = {
    id: number;
    nome: string;
    prefixo: string;
    eh_prioritario: boolean;
};

type Senha = {
    id: number;
    codigo: string;
    status: string;
    nivel_prioridade?: number;
    chamada_em?: string | null;
    emitida_em?: string;
    rechamadas_count?: number;
    observacao_triagem?: string | null;
    grupo_atendimento?: { id?: number; nome: string; prefixo: string };
    tipo_prioridade?: {
        nome: string;
        sigla?: string | null;
        exige_comprovante?: boolean;
    } | null;
    guiche?: { id?: number; nome: string; numero?: number } | null;
    origem_guiche?: { nome: string } | null;
};

type Atendimento = {
    id: number;
    status: string;
    iniciado_em: string;
    senha: Senha;
};

type ItemFila = {
    id: number;
    codigo: string;
    status: string;
    nivel_prioridade: number;
    nivel_label: string;
    minutos_espera: number;
    envelhecida: boolean;
    posicao_prevista: number;
    transferida: boolean;
    observacao_triagem: string | null;
    grupo_atendimento?: {
        id: number;
        nome: string;
        prefixo: string;
        eh_prioritario: boolean;
    } | null;
    tipo_prioridade?: {
        id: number;
        nome: string;
        sigla: string | null;
        exige_comprovante: boolean;
    } | null;
    origem_guiche?: { id: number; nome: string } | null;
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
    gruposDestino: GrupoDestino[];
    guicheAtual: Guiche | null;
    senhaAtual: Senha | null;
    atendimentoAtual: Atendimento | null;
    fila: ItemFila[];
    ausentesRecentes: Senha[];
    configuracao: {
        estrategia_label: string;
        quantidade_comum: number;
        quantidade_prioritaria: number;
        tempo_rechamada_segundos: number;
        maximo_rechamadas: number;
        permitir_rechamada_ausente: boolean;
    };
}>();

const guicheSelecionadoId = ref<string>(
    props.guicheAtual?.id ? String(props.guicheAtual.id) : '',
);
const motivoPausa = ref('Intervalo');
const mostrarTransferencia = ref(false);
const agora = ref(Date.now());
let timer: ReturnType<typeof setInterval> | null = null;

const tempoDesdeAtendimento = computed(() => {
    if (!props.atendimentoAtual?.iniciado_em) {
        return '00:00';
    }

    const diff = Math.max(
        0,
        Math.floor(
            (agora.value -
                new Date(props.atendimentoAtual.iniciado_em).getTime()) /
                1000,
        ),
    );
    const min = String(Math.floor(diff / 60)).padStart(2, '0');
    const sec = String(diff % 60).padStart(2, '0');

    return `${min}:${sec}`;
});

const segundosDesdeChamada = computed(() => {
    if (!props.senhaAtual?.chamada_em) {
        return 0;
    }

    return Math.max(
        0,
        Math.floor(
            (agora.value - new Date(props.senhaAtual.chamada_em).getTime()) /
                1000,
        ),
    );
});

const podeChamar = computed(
    () =>
        Boolean(props.guicheAtual) &&
        props.guicheAtual?.status === 'ativo' &&
        !props.atendimentoAtual &&
        props.senhaAtual?.status !== 'chamada',
);

const atingiuMaximoRechamadas = computed(
    () =>
        props.senhaAtual !== null &&
        (props.senhaAtual.rechamadas_count ?? 0) >=
            props.configuracao.maximo_rechamadas,
);

const chamar = () => {
    if (!podeChamar.value) {
        return;
    }

    router.post(PainelAtendimentoController.chamar().url);
};

const repetir = () => {
    if (!props.senhaAtual || props.guicheAtual?.status !== 'ativo') {
        return;
    }

    router.post(PainelAtendimentoController.repetir(props.senhaAtual.id).url);
};

const iniciar = () => {
    if (!props.senhaAtual || props.senhaAtual.status === 'atendendo') {
        return;
    }

    router.post(PainelAtendimentoController.iniciar(props.senhaAtual.id).url);
};

const marcarAusente = () => {
    if (!props.senhaAtual || props.senhaAtual.status !== 'chamada') {
        return;
    }

    router.post(
        PainelAtendimentoController.marcarAusente(props.senhaAtual.id).url,
    );
};

const rechamarAusente = (senhaId: number) => {
    router.post(PainelAtendimentoController.rechamarAusente(senhaId).url);
};

const cancelarSenha = (senhaId: number) => {
    if (!confirm('Cancelar esta senha da fila?')) {
        return;
    }

    router.delete(PainelAtendimentoController.cancelar(senhaId).url);
};

const pausarOuRetomar = () => {
    if (!props.guicheAtual) {
        return;
    }

    const novoStatus =
        props.guicheAtual.status === 'pausado' ? 'ativo' : 'pausado';
    router.post(PainelAtendimentoController.atualizarStatusGuiche().url, {
        status: novoStatus,
        motivo_pausa: novoStatus === 'pausado' ? motivoPausa.value : null,
    });
};

const onKeydown = (event: KeyboardEvent) => {
    const tag = (event.target as HTMLElement | null)?.tagName?.toLowerCase();

    if (tag === 'input' || tag === 'textarea' || tag === 'select') {
        return;
    }

    if (event.key === 'F2') {
        event.preventDefault();
        chamar();
    } else if (event.key === 'F3') {
        event.preventDefault();
        repetir();
    } else if (event.key === 'F4') {
        event.preventDefault();
        iniciar();
    }
};

onMounted(() => {
    timer = setInterval(() => {
        agora.value = Date.now();
    }, 1000);
    window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    if (timer) {
        clearInterval(timer);
    }

    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <Head title="Painel de atendimento" />

    <div class="grid gap-4 p-4 lg:grid-cols-[1fr_24rem]">
        <section class="grid gap-4">
            <!-- Barra do Guichê e Pausa -->
            <div class="rounded-lg border bg-card p-4 text-card-foreground">
                <div
                    class="flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between"
                >
                    <Form
                        :action="
                            PainelAtendimentoController.selecionarGuiche().url
                        "
                        method="post"
                        class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-end"
                        v-slot="{ errors, processing }"
                    >
                        <div class="grid flex-1 gap-1.5">
                            <Label for="guiche_id">Guichê de operação</Label>
                            <select
                                id="guiche_id"
                                v-model="guicheSelecionadoId"
                                name="guiche_id"
                                class="h-10 rounded-md border border-input bg-background px-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            >
                                <option value="">Selecione um guichê</option>
                                <option
                                    v-for="guiche in guiches"
                                    :key="guiche.id"
                                    :value="String(guiche.id)"
                                >
                                    {{ guiche.nome }}
                                    <template v-if="guiche.grupo_atendimento">
                                        ({{
                                            guiche.exclusivo_grupo
                                                ? 'Excl.: '
                                                : 'Pref.: '
                                        }}{{ guiche.grupo_atendimento.nome }})
                                    </template>
                                </option>
                            </select>
                            <InputError :message="errors.guiche_id" />
                        </div>
                        <Button :disabled="processing">
                            {{ processing ? 'Salvando...' : 'Usar guichê' }}
                        </Button>
                    </Form>

                    <div
                        v-if="guicheAtual"
                        class="flex flex-wrap items-center gap-2 border-t pt-3 xl:border-t-0 xl:border-l xl:pt-0 xl:pl-4"
                    >
                        <StatusBadge :status="guicheAtual.status" />
                        <select
                            v-if="guicheAtual.status !== 'pausado'"
                            v-model="motivoPausa"
                            aria-label="Motivo da pausa"
                            class="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                        >
                            <option value="Intervalo">Intervalo</option>
                            <option value="Almoço">Almoço</option>
                            <option value="Apoio interno">Apoio interno</option>
                            <option value="Reunião">Reunião</option>
                        </select>
                        <Button
                            variant="outline"
                            size="sm"
                            @click="pausarOuRetomar"
                        >
                            <PlayCircle
                                v-if="guicheAtual.status === 'pausado'"
                                class="size-4 text-emerald-600"
                            />
                            <PauseCircle v-else class="size-4 text-amber-600" />
                            {{
                                guicheAtual.status === 'pausado'
                                    ? 'Retomar'
                                    : 'Pausar'
                            }}
                        </Button>
                    </div>
                </div>

                <div
                    class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground"
                >
                    <span
                        >Regra ativa:
                        <strong>{{
                            configuracao.estrategia_label
                        }}</strong></span
                    >
                    <span class="hidden sm:inline">·</span>
                    <span class="hidden sm:inline"
                        >Atalhos:
                        <kbd class="rounded border px-1">F2</kbd> Chamar ·
                        <kbd class="rounded border px-1">F3</kbd> Repetir ·
                        <kbd class="rounded border px-1">F4</kbd> Iniciar</span
                    >
                </div>
            </div>

            <!-- Área de Chamada & Atendimento -->
            <div class="grid gap-4 md:grid-cols-[1fr_20rem]">
                <div class="rounded-lg border bg-card p-4 text-card-foreground">
                    <div
                        class="mb-4 flex flex-wrap items-center justify-between gap-3"
                    >
                        <div>
                            <h1 class="text-xl font-semibold tracking-tight">
                                Chamada atual
                            </h1>
                            <p class="text-sm text-muted-foreground">
                                {{
                                    guicheAtual?.nome ??
                                    'Nenhum guichê selecionado'
                                }}
                                <span v-if="guicheAtual?.motivo_pausa">
                                    · {{ guicheAtual.motivo_pausa }}</span
                                >
                            </p>
                        </div>
                        <Button
                            size="lg"
                            :disabled="!podeChamar"
                            @click="chamar"
                        >
                            <Megaphone class="size-4" />
                            Chamar próxima (F2)
                        </Button>
                    </div>

                    <SenhaCard v-if="senhaAtual" :senha="senhaAtual" />
                    <div
                        v-else
                        class="rounded-lg border border-dashed p-10 text-center text-sm text-muted-foreground"
                    >
                        Nenhuma senha em chamada neste guichê.
                    </div>

                    <div
                        v-if="
                            atingiuMaximoRechamadas &&
                            senhaAtual?.status === 'chamada'
                        "
                        class="mt-3 flex items-center gap-2 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                    >
                        <AlertTriangle class="size-4 shrink-0" />
                        <span>
                            Esta senha já foi rechamada
                            {{ senhaAtual.rechamadas_count }}x (limite sugerido:
                            {{ configuracao.maximo_rechamadas }}). Você pode
                            marcá-la como ausente para chamar a próxima.
                        </span>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            :disabled="
                                !senhaAtual || guicheAtual?.status !== 'ativo'
                            "
                            @click="repetir"
                        >
                            <RotateCcw class="size-4" />
                            Repetir (F3)
                            <span
                                v-if="senhaAtual?.status === 'chamada'"
                                class="ml-1 font-mono text-xs opacity-70"
                            >
                                {{ segundosDesdeChamada }}s
                            </span>
                        </Button>
                        <Button
                            :disabled="
                                !senhaAtual || senhaAtual.status === 'atendendo'
                            "
                            @click="iniciar"
                        >
                            <Play class="size-4" />
                            Iniciar (F4)
                        </Button>
                        <Button
                            v-if="senhaAtual?.status === 'chamada'"
                            variant="outline"
                            class="text-amber-700 dark:text-amber-300"
                            @click="marcarAusente"
                        >
                            <UserX class="size-4" />
                            Ausente
                        </Button>
                        <Button
                            v-if="senhaAtual"
                            variant="outline"
                            @click="
                                mostrarTransferencia = !mostrarTransferencia
                            "
                        >
                            <ArrowRightLeft class="size-4" />
                            Transferir
                        </Button>
                    </div>

                    <!-- Formulário inline de transferência -->
                    <Form
                        v-if="mostrarTransferencia && senhaAtual"
                        :action="
                            PainelAtendimentoController.transferir(
                                senhaAtual.id,
                            ).url
                        "
                        method="post"
                        class="mt-4 grid gap-3 rounded-lg border bg-muted/40 p-3"
                        @success="mostrarTransferencia = false"
                        v-slot="{ errors, processing }"
                    >
                        <div class="text-sm font-medium">
                            Transferir {{ senhaAtual.codigo }} para outro
                            grupo/setor
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <select
                                name="grupo_atendimento_id"
                                required
                                class="h-9 rounded-md border border-input bg-background px-2.5 text-sm"
                            >
                                <option value="">Selecione o destino</option>
                                <option
                                    v-for="grupo in gruposDestino"
                                    :key="grupo.id"
                                    :value="grupo.id"
                                >
                                    {{ grupo.nome }} ({{ grupo.prefixo }})
                                </option>
                            </select>
                            <input
                                type="text"
                                name="observacao"
                                placeholder="Nota opcional para o próximo atendente"
                                class="h-9 rounded-md border border-input bg-background px-2.5 text-sm"
                            />
                        </div>
                        <InputError :message="errors.grupo_atendimento_id" />
                        <div class="flex gap-2">
                            <Button size="sm" :disabled="processing"
                                >Confirmar transferência</Button
                            >
                            <Button
                                size="sm"
                                variant="ghost"
                                type="button"
                                @click="mostrarTransferencia = false"
                                >Cancelar</Button
                            >
                        </div>
                    </Form>
                </div>

                <!-- Atendimento efetivo -->
                <div class="rounded-lg border bg-card p-4 text-card-foreground">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <h2 class="text-sm font-medium text-muted-foreground">
                            Atendimento atual
                        </h2>
                        <span
                            v-if="atendimentoAtual"
                            class="inline-flex items-center gap-1 rounded-full border bg-muted px-2.5 py-0.5 font-mono text-xs font-semibold tabular-nums"
                        >
                            <Clock class="size-3" />
                            {{ tempoDesdeAtendimento }}
                        </span>
                    </div>

                    <div v-if="atendimentoAtual" class="grid gap-4">
                        <div>
                            <div
                                class="text-3xl font-bold tracking-tight tabular-nums"
                            >
                                {{ atendimentoAtual.senha.codigo }}
                            </div>
                            <StatusBadge
                                class="mt-2"
                                :status="atendimentoAtual.status"
                            />
                        </div>

                        <Form
                            :action="
                                PainelAtendimentoController.finalizar(
                                    atendimentoAtual.id,
                                ).url
                            "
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
                                placeholder="Observação do atendimento"
                            />
                            <InputError :message="errors.observacao" />
                            <Button :disabled="processing">
                                {{
                                    processing
                                        ? 'Finalizando...'
                                        : 'Finalizar atendimento'
                                }}
                            </Button>
                        </Form>
                    </div>
                    <div
                        v-else
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        Nenhum atendimento em andamento.
                    </div>
                </div>
            </div>

            <!-- Ausentes recentes -->
            <div
                v-if="ausentesRecentes.length > 0"
                class="rounded-lg border bg-card p-4 text-card-foreground"
            >
                <h2 class="mb-3 text-sm font-medium text-muted-foreground">
                    Ausentes recentes (hoje)
                </h2>
                <div class="flex flex-wrap gap-2">
                    <div
                        v-for="ausente in ausentesRecentes"
                        :key="ausente.id"
                        class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm"
                    >
                        <span class="font-bold tabular-nums">{{
                            ausente.codigo
                        }}</span>
                        <span class="text-xs text-muted-foreground">{{
                            ausente.guiche?.nome
                        }}</span>
                        <Button
                            v-if="
                                configuracao.permitir_rechamada_ausente &&
                                podeChamar
                            "
                            size="sm"
                            variant="outline"
                            class="h-7 px-2 text-xs"
                            @click="rechamarAusente(ausente.id)"
                        >
                            <RotateCcw class="size-3" />
                            Rechamar
                        </Button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Fila ordenada conforme motor real -->
        <aside class="rounded-lg border bg-card p-4 text-card-foreground">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-sm font-medium text-muted-foreground">
                    Próximas na fila
                </h2>
                <span
                    class="rounded-full border bg-muted px-2 py-0.5 text-xs font-semibold tabular-nums"
                >
                    {{ fila.length }}
                </span>
            </div>

            <div class="grid gap-2.5">
                <div
                    v-for="item in fila"
                    :key="item.id"
                    class="rounded-lg border p-3 transition"
                    :class="
                        item.posicao_prevista === 1
                            ? 'border-primary/60 bg-primary/5'
                            : item.nivel_prioridade === 1
                              ? 'border-amber-400/70 bg-amber-50/40 dark:bg-amber-950/20'
                              : ''
                    "
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span
                                    class="text-xs font-semibold text-muted-foreground"
                                    >#{{ item.posicao_prevista }}</span
                                >
                                <span class="text-lg font-bold tabular-nums">{{
                                    item.codigo
                                }}</span>
                                <span
                                    v-if="item.posicao_prevista === 1"
                                    class="rounded bg-primary px-1.5 py-0.5 text-[10px] font-bold text-primary-foreground uppercase"
                                >
                                    Próxima
                                </span>
                            </div>
                            <div class="mt-1 text-xs text-muted-foreground">
                                {{ item.grupo_atendimento?.nome }}
                                <span v-if="item.tipo_prioridade">
                                    · {{ item.tipo_prioridade.nome }}</span
                                >
                            </div>
                        </div>

                        <div class="flex items-center gap-1">
                            <span
                                class="rounded border px-1.5 py-0.5 font-mono text-[11px] tabular-nums"
                            >
                                {{ item.minutos_espera }}m
                            </span>
                            <button
                                type="button"
                                @click="cancelarSenha(item.id)"
                                aria-label="Cancelar senha"
                                class="rounded p-1 text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                            >
                                <Trash2 class="size-3.5" />
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="item.envelhecida || item.transferida"
                        class="mt-2 flex flex-wrap gap-1.5"
                    >
                        <span
                            v-if="item.envelhecida"
                            class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800 dark:bg-amber-900/50 dark:text-amber-200"
                        >
                            Espera máxima atingida
                        </span>
                        <span
                            v-if="item.transferida"
                            class="rounded bg-sky-100 px-1.5 py-0.5 text-[10px] font-semibold text-sky-800 dark:bg-sky-900/50 dark:text-sky-200"
                        >
                            Transferida
                        </span>
                    </div>
                </div>

                <div
                    v-if="fila.length === 0"
                    class="py-10 text-center text-sm text-muted-foreground"
                >
                    Fila vazia para este guichê.
                </div>
            </div>
        </aside>
    </div>
</template>
