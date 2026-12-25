<script setup lang="ts">
import { Head, router, usePoll } from '@inertiajs/vue3';
import {
    AlertCircle,
    Clock,
    Maximize2,
    Minimize2,
    MonitorSpeaker,
    Moon,
    RefreshCw,
    Sun,
    Users,
    Volume2,
    VolumeX,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import StatusBadge from '@/components/atendimento/StatusBadge.vue';
import { painelPublico } from '@/routes';

type Chamada = {
    id: number;
    tipo: string;
    chamada_em: string;
    hora: string;
    senha: {
        id: number;
        codigo: string;
        status: string;
        nivel_prioridade: number;
        prioridade_publica: string;
        cor: string;
        rechamadas_count: number;
        grupo_atendimento?: {
            nome: string;
            prefixo: string;
            eh_prioritario: boolean;
        } | null;
    };
    guiche: {
        id: number;
        nome: string;
        numero: number;
    };
};

type GuicheAtivo = {
    id: number;
    nome: string;
    numero: number;
    status: string;
    situacao: 'chamando' | 'atendendo' | 'livre' | 'pausado' | 'inativo';
    motivo_pausa: string | null;
    exclusivo_grupo: boolean;
    grupo_atendimento?: {
        nome: string;
        prefixo: string;
        eh_prioritario: boolean;
    } | null;
    senha_atual: {
        codigo: string;
        status: string;
        nivel_prioridade: number;
        prioridade_publica: string;
        cor: string;
        hora: string | null;
    } | null;
};

type Configuracao = {
    nome_unidade: string;
    mensagem_painel: string | null;
    tema_painel: 'escuro' | 'claro';
    usar_audio: boolean;
    exibir_fila_painel: boolean;
    exibir_tempo_estimado_painel: boolean;
    intervalo_atualizacao_segundos: number;
    quantidade_ultimas_chamadas: number;
};

const props = defineProps<{
    chamadaAtual: Chamada | null;
    ultimasChamadas: Chamada[];
    guichesAtivos: GuicheAtivo[];
    resumoFila: {
        aguardando: number;
        prioritarios: number;
        especial: number;
        tempoEstimadoMinutos: number;
        tempoMedioTotalMinutos: number;
    };
    configuracao: Configuracao;
    filtroGrupo: { id: number; nome: string; prefixo: string } | null;
    gruposDisponiveis: { id: number; nome: string; prefixo: string }[];
    servidorAgora: string;
}>();

const temaEscuro = ref(props.configuracao.tema_painel !== 'claro');
const somAtivo = ref(false);
const emTelaCheia = ref(false);
const destacando = ref(false);
const ultimaChamadaAnunciadaId = ref<number | null>(
    props.chamadaAtual?.id ?? null,
);
const agora = ref(new Date());
const filaAudio: Chamada[] = [];
let reproduzindoAudio = false;
let clockTimer: ReturnType<typeof setInterval> | null = null;
let highlightTimer: ReturnType<typeof setTimeout> | null = null;
let wakeLock: { release: () => Promise<void> } | null = null;

usePoll(
    Math.max(2000, props.configuracao.intervalo_atualizacao_segundos * 1000),
    {
        only: [
            'chamadaAtual',
            'ultimasChamadas',
            'guichesAtivos',
            'resumoFila',
            'servidorAgora',
        ],
    },
    {
        keepAlive: true,
    },
);

const horaFormatada = computed(() =>
    agora.value.toLocaleTimeString('pt-BR', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    }),
);

const dataFormatada = computed(() =>
    agora.value.toLocaleDateString('pt-BR', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
    }),
);

const corCardPrincipal = computed(() => {
    const cor = props.chamadaAtual?.senha.cor;

    if (temaEscuro.value) {
        if (cor === 'amber') {
            return 'border-amber-400/80 bg-gradient-to-br from-amber-950/60 via-slate-900 to-slate-950';
        }

        if (cor === 'violet') {
            return 'border-violet-400/80 bg-gradient-to-br from-violet-950/60 via-slate-900 to-slate-950';
        }

        if (cor === 'sky') {
            return 'border-sky-400/80 bg-gradient-to-br from-sky-950/60 via-slate-900 to-slate-950';
        }

        return 'border-emerald-400/60 bg-gradient-to-br from-emerald-950/40 via-slate-900 to-slate-950';
    }

    if (cor === 'amber') {
        return 'border-amber-500 bg-gradient-to-br from-amber-50 via-white to-amber-50/40';
    }

    if (cor === 'violet') {
        return 'border-violet-500 bg-gradient-to-br from-violet-50 via-white to-violet-50/40';
    }

    if (cor === 'sky') {
        return 'border-sky-500 bg-gradient-to-br from-sky-50 via-white to-sky-50/40';
    }

    return 'border-emerald-500 bg-gradient-to-br from-emerald-50 via-white to-white';
});

const corBadge = (cor?: string) => {
    if (temaEscuro.value) {
        if (cor === 'amber') {
            return 'border-amber-400/80 bg-amber-500/20 text-amber-200';
        }

        if (cor === 'violet') {
            return 'border-violet-400/80 bg-violet-500/20 text-violet-200';
        }

        if (cor === 'sky') {
            return 'border-sky-400/80 bg-sky-500/20 text-sky-200';
        }

        return 'border-emerald-400/70 bg-emerald-500/20 text-emerald-200';
    }

    if (cor === 'amber') {
        return 'border-amber-500 bg-amber-100 text-amber-900';
    }

    if (cor === 'violet') {
        return 'border-violet-500 bg-violet-100 text-violet-900';
    }

    if (cor === 'sky') {
        return 'border-sky-500 bg-sky-100 text-sky-900';
    }

    return 'border-emerald-500 bg-emerald-100 text-emerald-900';
};

const corSituacaoGuiche = (situacao: GuicheAtivo['situacao']) => {
    if (situacao === 'chamando') {
        return temaEscuro.value
            ? 'border-sky-400 bg-sky-950/70 ring-1 ring-sky-400/50'
            : 'border-sky-500 bg-sky-50 ring-1 ring-sky-400';
    }

    if (situacao === 'atendendo') {
        return temaEscuro.value
            ? 'border-slate-700 bg-slate-800/80'
            : 'border-slate-300 bg-slate-50';
    }

    if (situacao === 'pausado') {
        return temaEscuro.value
            ? 'border-amber-800/70 bg-amber-950/30 opacity-80'
            : 'border-amber-300 bg-amber-50/70 opacity-85';
    }

    return temaEscuro.value
        ? 'border-emerald-800/60 bg-emerald-950/20'
        : 'border-emerald-200 bg-emerald-50/50';
};

const tocarCampainha = (): Promise<void> =>
    new Promise((resolve) => {
        try {
            const AudioCtx =
                window.AudioContext ||
                (
                    window as unknown as {
                        webkitAudioContext: typeof AudioContext;
                    }
                ).webkitAudioContext;
            const ctx = new AudioCtx();
            const now = ctx.currentTime;

            const tocarNota = (
                freq: number,
                start: number,
                duration: number,
            ) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, start);
                gain.gain.setValueAtTime(0.001, start);
                gain.gain.exponentialRampToValueAtTime(0.28, start + 0.04);
                gain.gain.exponentialRampToValueAtTime(0.001, start + duration);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(start);
                osc.stop(start + duration);
            };

            tocarNota(659.25, now, 0.35);
            tocarNota(523.25, now + 0.28, 0.55);

            setTimeout(() => {
                ctx.close().catch(() => {});
                resolve();
            }, 900);
        } catch {
            resolve();
        }
    });

const soletrarCodigo = (codigo: string): string =>
    codigo
        .split('')
        .map((char) => (char === '0' ? 'zero' : char))
        .join(' ');

const falarChamada = (chamada: Chamada): Promise<void> =>
    new Promise((resolve) => {
        if (!('speechSynthesis' in window)) {
            resolve();

            return;
        }

        const prefixo =
            chamada.tipo === 'repeticao' ? 'Chamando novamente. ' : '';
        const prioridade =
            chamada.senha.nivel_prioridade === 1
                ? 'Prioridade especial. '
                : chamada.senha.nivel_prioridade <= 3
                  ? 'Atendimento prioritário. '
                  : '';
        const texto = `${prefixo}${prioridade}Senha ${soletrarCodigo(chamada.senha.codigo)}, dirija-se ao ${chamada.guiche.nome}.`;

        const utterance = new SpeechSynthesisUtterance(texto);
        utterance.lang = 'pt-BR';
        utterance.rate = 0.95;
        utterance.pitch = 1;
        utterance.onend = () => resolve();
        utterance.onerror = () => resolve();

        window.speechSynthesis.speak(utterance);
    });

const processarFilaAudio = async () => {
    if (
        reproduzindoAudio ||
        !somAtivo.value ||
        !props.configuracao.usar_audio
    ) {
        return;
    }

    reproduzindoAudio = true;

    while (filaAudio.length > 0 && somAtivo.value) {
        const item = filaAudio.shift();

        if (!item) {
            continue;
        }

        await tocarCampainha();
        await falarChamada(item);
    }

    reproduzindoAudio = false;
};

const ativarOuDesativarSom = async () => {
    somAtivo.value = !somAtivo.value;

    if (somAtivo.value) {
        await tocarCampainha();

        if (props.chamadaAtual) {
            await falarChamada(props.chamadaAtual);
        }
    } else if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
        filaAudio.length = 0;
    }
};

const alternarTelaCheia = async () => {
    if (!document.fullscreenElement) {
        await document.documentElement.requestFullscreen().catch(() => {});
        emTelaCheia.value = true;
        solicitarWakeLock();
    } else {
        await document.exitFullscreen().catch(() => {});
        emTelaCheia.value = false;
    }
};

const solicitarWakeLock = async () => {
    try {
        const nav = navigator as unknown as {
            wakeLock?: {
                request: (
                    type: string,
                ) => Promise<{ release: () => Promise<void> }>;
            };
        };

        if (nav.wakeLock) {
            wakeLock = await nav.wakeLock.request('screen');
        }
    } catch {
        // Ignora se o navegador não suportar Wake Lock
    }
};

const atualizarManual = () => {
    router.reload({
        only: [
            'chamadaAtual',
            'ultimasChamadas',
            'guichesAtivos',
            'resumoFila',
            'servidorAgora',
        ],
    });
};

const trocarFiltroGrupo = (event: Event) => {
    const prefixo = (event.target as HTMLSelectElement).value;
    router.get(
        painelPublico.url(prefixo ? { query: { grupo: prefixo } } : undefined),
        {},
        { preserveState: true },
    );
};

watch(
    () => props.chamadaAtual?.id,
    (novoId) => {
        if (!novoId || novoId === ultimaChamadaAnunciadaId.value) {
            return;
        }

        ultimaChamadaAnunciadaId.value = novoId;
        destacando.value = true;

        if (highlightTimer) {
            clearTimeout(highlightTimer);
        }

        highlightTimer = setTimeout(() => {
            destacando.value = false;
        }, 6000);

        if (
            props.chamadaAtual &&
            somAtivo.value &&
            props.configuracao.usar_audio
        ) {
            filaAudio.push(props.chamadaAtual);
            processarFilaAudio();
        }
    },
);

const onFullscreenChange = () => {
    emTelaCheia.value = Boolean(document.fullscreenElement);
};

onMounted(() => {
    clockTimer = setInterval(() => {
        agora.value = new Date();
    }, 1000);
    document.addEventListener('fullscreenchange', onFullscreenChange);
});

onBeforeUnmount(() => {
    if (clockTimer) {
        clearInterval(clockTimer);
    }

    if (highlightTimer) {
        clearTimeout(highlightTimer);
    }

    document.removeEventListener('fullscreenchange', onFullscreenChange);
    wakeLock?.release().catch(() => {});
});
</script>

<template>
    <Head :title="`Painel público · ${configuracao.nome_unidade}`" />

    <div
        class="flex min-h-screen flex-col transition-colors duration-300"
        :class="
            temaEscuro
                ? 'bg-slate-950 text-slate-50'
                : 'bg-slate-100 text-slate-900'
        "
    >
        <!-- Cabeçalho da TV -->
        <header
            class="flex flex-wrap items-center justify-between gap-4 border-b px-5 py-3 lg:px-8"
            :class="
                temaEscuro
                    ? 'border-slate-800 bg-slate-900/90'
                    : 'border-slate-300 bg-white'
            "
        >
            <div class="flex items-center gap-3">
                <span
                    class="flex size-11 items-center justify-center rounded-xl border"
                    :class="
                        temaEscuro
                            ? 'border-sky-500/40 bg-sky-500/15 text-sky-300'
                            : 'border-sky-300 bg-sky-50 text-sky-700'
                    "
                >
                    <MonitorSpeaker class="size-6" />
                </span>
                <div>
                    <h1 class="text-lg font-bold tracking-tight lg:text-2xl">
                        {{ configuracao.nome_unidade }}
                    </h1>
                    <p class="text-xs capitalize opacity-70 lg:text-sm">
                        {{ dataFormatada }}
                        <span v-if="filtroGrupo">
                            · Setor: {{ filtroGrupo.nome }}</span
                        >
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <select
                    v-if="gruposDisponiveis.length > 1"
                    :value="filtroGrupo?.prefixo ?? ''"
                    @change="trocarFiltroGrupo"
                    aria-label="Filtrar setor"
                    class="hidden h-9 rounded-lg border px-2.5 text-xs font-medium outline-none sm:block"
                    :class="
                        temaEscuro
                            ? 'border-slate-700 bg-slate-800 text-slate-100'
                            : 'border-slate-300 bg-slate-50 text-slate-800'
                    "
                >
                    <option value="">Todos os setores</option>
                    <option
                        v-for="grupo in gruposDisponiveis"
                        :key="grupo.id"
                        :value="grupo.prefixo"
                    >
                        {{ grupo.nome }} ({{ grupo.prefixo }})
                    </option>
                </select>

                <button
                    v-if="configuracao.usar_audio"
                    type="button"
                    @click="ativarOuDesativarSom"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border px-3 text-xs font-semibold transition"
                    :class="
                        somAtivo
                            ? temaEscuro
                                ? 'border-emerald-500/70 bg-emerald-500/20 text-emerald-200'
                                : 'border-emerald-600 bg-emerald-50 text-emerald-800'
                            : temaEscuro
                              ? 'border-amber-500/60 bg-amber-500/15 text-amber-200 hover:bg-amber-500/25'
                              : 'border-amber-500 bg-amber-50 text-amber-900 hover:bg-amber-100'
                    "
                >
                    <Volume2 v-if="somAtivo" class="size-4" />
                    <VolumeX v-else class="size-4" />
                    <span>{{ somAtivo ? 'Som ativo' : 'Ativar som' }}</span>
                </button>

                <button
                    type="button"
                    @click="temaEscuro = !temaEscuro"
                    :aria-label="temaEscuro ? 'Tema claro' : 'Tema escuro'"
                    class="inline-flex size-9 items-center justify-center rounded-lg border transition"
                    :class="
                        temaEscuro
                            ? 'border-slate-700 hover:bg-slate-800'
                            : 'border-slate-300 hover:bg-slate-100'
                    "
                >
                    <Sun v-if="temaEscuro" class="size-4" />
                    <Moon v-else class="size-4" />
                </button>

                <button
                    type="button"
                    @click="atualizarManual"
                    aria-label="Atualizar painel"
                    class="inline-flex size-9 items-center justify-center rounded-lg border transition"
                    :class="
                        temaEscuro
                            ? 'border-slate-700 hover:bg-slate-800'
                            : 'border-slate-300 hover:bg-slate-100'
                    "
                >
                    <RefreshCw class="size-4" />
                </button>

                <button
                    type="button"
                    @click="alternarTelaCheia"
                    :aria-label="
                        emTelaCheia ? 'Sair da tela cheia' : 'Tela cheia'
                    "
                    class="inline-flex size-9 items-center justify-center rounded-lg border transition"
                    :class="
                        temaEscuro
                            ? 'border-slate-700 hover:bg-slate-800'
                            : 'border-slate-300 hover:bg-slate-100'
                    "
                >
                    <Minimize2 v-if="emTelaCheia" class="size-4" />
                    <Maximize2 v-else class="size-4" />
                </button>

                <div
                    class="ml-1 flex items-center gap-2 rounded-lg border px-3 py-1.5 font-mono text-xl font-bold tabular-nums lg:text-2xl"
                    :class="
                        temaEscuro
                            ? 'border-slate-700 bg-slate-800/70'
                            : 'border-slate-300 bg-slate-50'
                    "
                >
                    <Clock class="size-4 opacity-70 lg:size-5" />
                    {{ horaFormatada }}
                </div>
            </div>
        </header>

        <!-- Conteúdo principal -->
        <main
            class="grid flex-1 gap-5 p-5 lg:grid-cols-[1fr_28rem] lg:p-7 xl:grid-cols-[1fr_32rem]"
        >
            <!-- Chamada atual (Hero) -->
            <section
                class="relative flex min-h-[26rem] flex-col items-center justify-center overflow-hidden rounded-2xl border-2 p-8 text-center shadow-2xl transition-all duration-300"
                :class="[
                    corCardPrincipal,
                    destacando ? 'scale-[1.008] ring-4 ring-sky-400/70' : '',
                ]"
            >
                <template v-if="chamadaAtual">
                    <div
                        class="flex flex-wrap items-center justify-center gap-3"
                    >
                        <span
                            class="rounded-full border px-5 py-1.5 text-sm font-bold tracking-widest uppercase lg:text-lg"
                            :class="corBadge(chamadaAtual.senha.cor)"
                        >
                            {{ chamadaAtual.senha.prioridade_publica }}
                        </span>
                        <span
                            v-if="
                                chamadaAtual.tipo === 'repeticao' || destacando
                            "
                            class="animate-pulse rounded-full border border-amber-400 bg-amber-500 px-4 py-1.5 text-sm font-bold tracking-wider text-slate-950 uppercase lg:text-base"
                        >
                            {{
                                chamadaAtual.tipo === 'repeticao'
                                    ? 'Chamando novamente'
                                    : 'Nova chamada'
                            }}
                        </span>
                    </div>

                    <div
                        class="mt-6 text-sm font-semibold tracking-[0.28em] uppercase opacity-65 lg:text-lg"
                    >
                        Senha chamada
                    </div>

                    <div
                        class="mt-2 leading-none font-black tracking-tight tabular-nums"
                        style="font-size: clamp(5rem, 13vw, 11.5rem)"
                    >
                        {{ chamadaAtual.senha.codigo }}
                    </div>

                    <div
                        class="mt-8 w-full max-w-2xl rounded-2xl border px-6 py-5"
                        :class="
                            temaEscuro
                                ? 'border-slate-700/80 bg-slate-900/75'
                                : 'border-slate-300 bg-white/90'
                        "
                    >
                        <div
                            class="text-xs font-semibold tracking-[0.24em] uppercase opacity-70 lg:text-base"
                        >
                            Dirija-se ao
                        </div>
                        <div
                            class="mt-1 font-extrabold tracking-tight"
                            style="font-size: clamp(2.25rem, 5vw, 4.25rem)"
                        >
                            {{ chamadaAtual.guiche.nome }}
                        </div>
                    </div>

                    <div
                        class="mt-5 flex flex-wrap items-center justify-center gap-4 text-sm opacity-75 lg:text-base"
                    >
                        <span v-if="chamadaAtual.senha.grupo_atendimento">
                            {{ chamadaAtual.senha.grupo_atendimento.nome }}
                        </span>
                        <span>·</span>
                        <span class="tabular-nums"
                            >Chamada às {{ chamadaAtual.hora }}</span
                        >
                        <span v-if="chamadaAtual.senha.rechamadas_count > 0">
                            · {{ chamadaAtual.senha.rechamadas_count }}ª
                            rechamada
                        </span>
                    </div>
                </template>

                <div v-else class="flex flex-col items-center gap-4 opacity-70">
                    <MonitorSpeaker class="size-16 opacity-50" />
                    <div class="text-2xl font-semibold lg:text-3xl">
                        Aguardando próxima chamada
                    </div>
                    <p class="max-w-md text-sm lg:text-base">
                        Quando uma senha for chamada, ela aparecerá aqui em
                        destaque com o guichê de atendimento.
                    </p>
                </div>
            </section>

            <!-- Coluna lateral: Guichês + Últimas chamadas -->
            <aside class="flex flex-col gap-5">
                <!-- Todos os guichês ativos -->
                <section
                    class="rounded-2xl border p-5"
                    :class="
                        temaEscuro
                            ? 'border-slate-800 bg-slate-900/90'
                            : 'border-slate-300 bg-white'
                    "
                >
                    <div class="mb-4 flex items-center justify-between">
                        <h2
                            class="text-sm font-bold tracking-widest uppercase opacity-80"
                        >
                            Situação dos guichês
                        </h2>
                        <span class="text-xs opacity-60"
                            >{{ guichesAtivos.length }} guichê(s)</span
                        >
                    </div>

                    <div
                        class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2"
                    >
                        <div
                            v-for="guiche in guichesAtivos"
                            :key="guiche.id"
                            class="flex flex-col justify-between rounded-xl border p-3 transition"
                            :class="corSituacaoGuiche(guiche.situacao)"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <div class="text-sm font-bold">
                                        {{ guiche.nome }}
                                    </div>
                                    <div
                                        v-if="guiche.grupo_atendimento"
                                        class="text-[11px] opacity-65"
                                    >
                                        {{
                                            guiche.exclusivo_grupo
                                                ? 'Exclusivo: '
                                                : 'Pref.: '
                                        }}{{ guiche.grupo_atendimento.nome }}
                                    </div>
                                </div>
                                <StatusBadge :status="guiche.situacao" />
                            </div>

                            <div
                                class="mt-2.5 flex items-baseline justify-between gap-2"
                            >
                                <span
                                    v-if="guiche.senha_atual"
                                    class="text-2xl font-extrabold tabular-nums"
                                >
                                    {{ guiche.senha_atual.codigo }}
                                </span>
                                <span
                                    v-else-if="guiche.situacao === 'pausado'"
                                    class="text-xs opacity-75"
                                >
                                    {{ guiche.motivo_pausa ?? 'Em pausa' }}
                                </span>
                                <span
                                    v-else
                                    class="text-sm font-medium opacity-60"
                                    >Disponível</span
                                >

                                <span
                                    v-if="guiche.senha_atual?.hora"
                                    class="font-mono text-xs opacity-65"
                                >
                                    {{ guiche.senha_atual.hora }}
                                </span>
                            </div>
                        </div>
                        <div
                            v-if="guichesAtivos.length === 0"
                            class="py-4 text-center text-sm opacity-60 sm:col-span-2"
                        >
                            Nenhum guichê configurado.
                        </div>
                    </div>
                </section>

                <!-- Últimas chamadas -->
                <section
                    class="flex-1 rounded-2xl border p-5"
                    :class="
                        temaEscuro
                            ? 'border-slate-800 bg-slate-900/90'
                            : 'border-slate-300 bg-white'
                    "
                >
                    <div class="mb-4 flex items-center justify-between">
                        <h2
                            class="text-sm font-bold tracking-widest uppercase opacity-80"
                        >
                            Últimas chamadas
                        </h2>
                        <span class="text-xs opacity-60">Mais recentes</span>
                    </div>

                    <div class="grid gap-2.5">
                        <div
                            v-for="chamada in ultimasChamadas"
                            :key="chamada.id"
                            class="flex items-center justify-between gap-3 rounded-xl border px-4 py-3"
                            :class="
                                temaEscuro
                                    ? 'border-slate-800 bg-slate-950/60'
                                    : 'border-slate-200 bg-slate-50'
                            "
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="text-2xl font-extrabold tabular-nums lg:text-3xl"
                                >
                                    {{ chamada.senha.codigo }}
                                </span>
                                <div>
                                    <div class="text-sm font-semibold">
                                        {{ chamada.guiche.nome }}
                                    </div>
                                    <div
                                        class="flex items-center gap-1.5 text-xs opacity-70"
                                    >
                                        <span>{{
                                            chamada.senha.prioridade_publica
                                        }}</span>
                                        <span>·</span>
                                        <span class="font-mono">{{
                                            chamada.hora
                                        }}</span>
                                    </div>
                                </div>
                            </div>
                            <StatusBadge :status="chamada.senha.status" />
                        </div>

                        <div
                            v-if="ultimasChamadas.length === 0"
                            class="py-6 text-center text-sm opacity-60"
                        >
                            Nenhuma chamada anterior hoje.
                        </div>
                    </div>
                </section>
            </aside>
        </main>

        <!-- Rodapé informativo / Ticker -->
        <footer
            class="flex flex-wrap items-center justify-between gap-4 border-t px-5 py-3 text-xs lg:px-8 lg:text-sm"
            :class="
                temaEscuro
                    ? 'border-slate-800 bg-slate-900'
                    : 'border-slate-300 bg-white'
            "
        >
            <div
                v-if="configuracao.exibir_fila_painel"
                class="flex flex-wrap items-center gap-4"
            >
                <span class="inline-flex items-center gap-1.5 font-semibold">
                    <Users class="size-4 opacity-70" />
                    Aguardando:
                    <strong class="tabular-nums">{{
                        resumoFila.aguardando
                    }}</strong>
                </span>
                <span
                    v-if="resumoFila.prioritarios > 0"
                    class="text-sky-500 dark:text-sky-300"
                >
                    Prioritários:
                    <strong class="tabular-nums">{{
                        resumoFila.prioritarios
                    }}</strong>
                </span>
                <span
                    v-if="resumoFila.especial > 0"
                    class="text-amber-500 dark:text-amber-300"
                >
                    Especial 80+:
                    <strong class="tabular-nums">{{
                        resumoFila.especial
                    }}</strong>
                </span>
                <span
                    v-if="
                        configuracao.exibir_tempo_estimado_painel &&
                        resumoFila.aguardando > 0
                    "
                    class="opacity-80"
                >
                    Espera estimada:
                    <strong class="tabular-nums"
                        >~{{ resumoFila.tempoMedioTotalMinutos }} min</strong
                    >
                </span>
            </div>

            <div
                v-if="configuracao.mensagem_painel"
                class="flex items-center gap-2 font-medium opacity-85"
            >
                <AlertCircle class="size-4 shrink-0 opacity-70" />
                <span>{{ configuracao.mensagem_painel }}</span>
            </div>
        </footer>
    </div>
</template>
