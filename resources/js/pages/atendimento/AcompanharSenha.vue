<script setup lang="ts">
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { BellRing, Clock, Ticket, Tv, XCircle } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import SenhaController from '@/actions/App/Http/Controllers/SenhaController';
import StatusBadge from '@/components/atendimento/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { painelPublico } from '@/routes';
import { index as senhasIndex } from '@/routes/senhas';

const props = defineProps<{
    nomeUnidade: string;
    intervaloAtualizacaoSegundos: number;
    senha: {
        codigo: string;
        token: string;
        status: string;
        status_label: string;
        nivel_prioridade: number;
        prioridade_publica: string;
        emitida_em: string;
        chamada_em: string | null;
        posicao: number | null;
        tempo_estimado_minutos: number | null;
        pode_cancelar: boolean;
        grupo_atendimento?: { nome: string; prefixo: string } | null;
        guiche?: { nome: string; numero: number } | null;
    };
    chamadaAtual: {
        codigo: string;
        guiche: string;
        hora: string;
    } | null;
}>();

const cancelando = ref(false);

usePoll(
    Math.max(2000, props.intervaloAtualizacaoSegundos * 1000),
    { only: ['senha', 'chamadaAtual'] },
    { keepAlive: true },
);

const estaChamada = computed(() => props.senha.status === 'chamada');

const cancelarPropria = () => {
    if (!confirm('Deseja realmente cancelar sua senha?')) {
        return;
    }

    cancelando.value = true;
    router.post(
        SenhaController.cancelarPropria(props.senha.token).url,
        {},
        { onFinish: () => (cancelando.value = false) },
    );
};

watch(
    () => props.senha.status,
    (novo, anterior) => {
        if (
            novo === 'chamada' &&
            anterior !== 'chamada' &&
            'vibrate' in navigator
        ) {
            navigator.vibrate([250, 120, 250, 120, 400]);
        }
    },
);
</script>

<template>
    <Head :title="`Senha ${senha.codigo} · ${nomeUnidade}`" />

    <main
        class="flex min-h-screen flex-col items-center justify-center bg-background p-4 text-foreground"
    >
        <div class="w-full max-w-md space-y-4">
            <div class="text-center">
                <div
                    class="text-xs font-semibold tracking-widest text-muted-foreground uppercase"
                >
                    {{ nomeUnidade }}
                </div>
                <h1 class="mt-1 text-lg font-bold">Acompanhamento de senha</h1>
            </div>

            <div
                class="rounded-2xl border-2 p-6 text-center shadow-sm transition"
                :class="
                    estaChamada
                        ? 'animate-pulse border-sky-500 bg-sky-50 dark:bg-sky-950/40'
                        : 'border-border bg-card'
                "
            >
                <div class="flex justify-center">
                    <StatusBadge :status="senha.status" />
                </div>

                <div
                    class="mt-4 text-6xl font-black tracking-tight tabular-nums"
                >
                    {{ senha.codigo }}
                </div>
                <div class="mt-2 text-sm text-muted-foreground">
                    {{ senha.prioridade_publica }}
                    <span v-if="senha.grupo_atendimento">
                        · {{ senha.grupo_atendimento.nome }}</span
                    >
                </div>

                <div
                    v-if="estaChamada && senha.guiche"
                    class="mt-5 rounded-xl border-2 border-sky-500 bg-sky-500/10 p-4"
                >
                    <div
                        class="flex items-center justify-center gap-2 text-sm font-bold text-sky-700 dark:text-sky-300"
                    >
                        <BellRing class="size-5" />
                        É a sua vez!
                    </div>
                    <div class="mt-1 text-3xl font-extrabold">
                        {{ senha.guiche.nome }}
                    </div>
                </div>

                <div
                    v-else-if="senha.status === 'aguardando'"
                    class="mt-5 grid grid-cols-2 gap-3 rounded-xl border bg-muted/40 p-4"
                >
                    <div>
                        <div class="text-xs text-muted-foreground">
                            Posição na fila
                        </div>
                        <div class="mt-0.5 text-3xl font-bold tabular-nums">
                            {{ senha.posicao ?? '-' }}º
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-muted-foreground">
                            Tempo estimado
                        </div>
                        <div class="mt-0.5 text-3xl font-bold tabular-nums">
                            ~{{ senha.tempo_estimado_minutos ?? 1
                            }}<span class="text-sm font-medium">m</span>
                        </div>
                    </div>
                </div>

                <div
                    v-else
                    class="mt-5 rounded-xl border bg-muted/40 p-4 text-sm text-muted-foreground"
                >
                    Status atual:
                    <strong class="text-foreground">{{
                        senha.status_label
                    }}</strong>
                    <div v-if="senha.guiche" class="mt-1">
                        {{ senha.guiche.nome }}
                    </div>
                </div>

                <div
                    class="mt-4 flex items-center justify-center gap-1.5 text-xs text-muted-foreground"
                >
                    <Clock class="size-3.5" />
                    Emitida em {{ senha.emitida_em }}
                </div>
            </div>

            <div
                v-if="chamadaAtual"
                class="rounded-xl border bg-card p-4 text-center text-sm"
            >
                <div class="text-xs text-muted-foreground uppercase">
                    Chamando agora no painel
                </div>
                <div class="mt-1 font-bold tabular-nums">
                    {{ chamadaAtual.codigo }} → {{ chamadaAtual.guiche }}
                    <span class="font-normal text-muted-foreground"
                        >({{ chamadaAtual.hora }})</span
                    >
                </div>
            </div>

            <div class="grid gap-2">
                <Button
                    v-if="senha.pode_cancelar"
                    variant="outline"
                    class="w-full text-destructive hover:text-destructive"
                    :disabled="cancelando"
                    @click="cancelarPropria"
                >
                    <XCircle class="size-4" />
                    {{ cancelando ? 'Cancelando...' : 'Cancelar minha senha' }}
                </Button>
                <div class="grid grid-cols-2 gap-2">
                    <Link
                        :href="painelPublico()"
                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-md border text-sm font-medium hover:bg-muted"
                    >
                        <Tv class="size-4" />
                        Painel TV
                    </Link>
                    <Link
                        :href="senhasIndex()"
                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-md border text-sm font-medium hover:bg-muted"
                    >
                        <Ticket class="size-4" />
                        Nova senha
                    </Link>
                </div>
            </div>
        </div>
    </main>
</template>
