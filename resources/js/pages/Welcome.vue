<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BookOpen,
    CheckCircle2,
    Clock,
    Headphones,
    LayoutDashboard,
    LogIn,
    Scale,
    Settings2,
    Ticket,
    Tv,
} from '@lucide/vue';
import { dashboard, documentacao, login, painelPublico } from '@/routes';
import { index as senhas } from '@/routes/senhas';

const etapas = [
    {
        titulo: 'Emitir',
        texto: 'O cidadão escolhe o serviço, informa eventual prioridade legal e recebe senha com link de acompanhamento e impressão térmica.',
        icone: Ticket,
    },
    {
        titulo: 'Chamar',
        texto: 'O motor híbrido chama a próxima senha respeitando 80+, prioridades legais, afinidade de guichê, transbordo e anti-inanição.',
        icone: Tv,
    },
    {
        titulo: 'Atender',
        texto: 'O atendente controla chamadas, rechamadas, ausências, transferências e pausas com atalhos de teclado e métricas de SLA.',
        icone: Headphones,
    },
];

const acessos = [
    {
        titulo: 'Emitir senha (Totem)',
        texto: 'Entrada pública otimizada para toque, impressão 58/80mm e acompanhamento pelo celular.',
        href: senhas(),
        icone: Ticket,
    },
    {
        titulo: 'Painel público (TV)',
        texto: 'Exibição 16:9 em tempo real com destaque da senha atual, todos os guichês, últimas chamadas e voz pt-BR.',
        href: painelPublico(),
        icone: Tv,
    },
    {
        titulo: 'Documentação',
        texto: 'Regras de prioridade legal, estratégias de fila, segurança, comandos e estrutura do sistema.',
        href: documentacao(),
        icone: BookOpen,
    },
];
</script>

<template>
    <Head title="Atendimentos · Gestão de filas e prioridades" />

    <main class="min-h-screen bg-background text-foreground">
        <header class="border-b bg-card/70">
            <div
                class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8"
            >
                <Link :href="senhas()" class="flex items-center gap-3">
                    <span
                        class="flex size-10 items-center justify-center rounded-lg border bg-muted"
                    >
                        <Ticket class="size-5" />
                    </span>
                    <span>
                        <span class="block text-sm font-semibold"
                            >Atendimentos</span
                        >
                        <span class="block text-xs text-muted-foreground"
                            >Gestão de filas, prioridades e guichês</span
                        >
                    </span>
                </Link>

                <nav class="flex items-center gap-2">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="dashboard()"
                        class="inline-flex h-10 items-center gap-2 rounded-md border px-3 text-sm font-medium hover:bg-muted"
                    >
                        <LayoutDashboard class="size-4" />
                        Dashboard
                    </Link>
                    <Link
                        v-else
                        :href="login()"
                        class="inline-flex h-10 items-center gap-2 rounded-md border px-3 text-sm font-medium hover:bg-muted"
                    >
                        <LogIn class="size-4" />
                        Entrar
                    </Link>
                </nav>
            </div>
        </header>

        <section
            class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[1fr_30rem] lg:px-8 lg:py-12"
        >
            <div class="flex flex-col justify-center">
                <div
                    class="mb-5 flex w-fit items-center gap-2 rounded-full border bg-card px-3 py-1 text-sm text-muted-foreground"
                >
                    <CheckCircle2 class="size-4 text-emerald-600" />
                    Aderente à legislação brasileira de atendimento prioritário
                </div>

                <h1
                    class="max-w-3xl text-4xl font-bold tracking-tight sm:text-5xl"
                >
                    Organize filas, guichês e prioridades legais com clareza em
                    tempo real.
                </h1>

                <p
                    class="mt-5 max-w-2xl text-base leading-7 text-muted-foreground"
                >
                    Pensado para órgãos públicos, bancos e empresas de grande
                    movimento: hierarquia legal (80+, prioritário legal, doador
                    de sangue e comum), modelo híbrido com transbordo, painel de
                    TV com voz e acompanhamento pelo celular.
                </p>

                <div class="mt-7 flex flex-wrap gap-3">
                    <Link
                        :href="senhas()"
                        class="inline-flex h-11 items-center gap-2 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                    >
                        Emitir senha
                        <ArrowRight class="size-4" />
                    </Link>
                    <Link
                        :href="painelPublico()"
                        class="inline-flex h-11 items-center gap-2 rounded-md border px-4 text-sm font-medium hover:bg-muted"
                    >
                        Ver painel público (TV)
                    </Link>
                    <Link
                        :href="$page.props.auth.user ? dashboard() : login()"
                        class="inline-flex h-11 items-center gap-2 rounded-md border px-4 text-sm font-medium hover:bg-muted"
                    >
                        Área administrativa
                    </Link>
                </div>
            </div>

            <div
                class="rounded-2xl border bg-slate-950 p-5 text-slate-50 shadow-xl"
            >
                <div
                    class="flex items-center justify-between border-b border-slate-800 pb-3"
                >
                    <div>
                        <div class="text-sm font-semibold">
                            Painel público (TV)
                        </div>
                        <div class="text-xs text-slate-400">Chamada atual</div>
                    </div>
                    <span
                        class="rounded-full border border-emerald-500/40 bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-300"
                    >
                        Ao vivo
                    </span>
                </div>

                <div class="grid place-items-center py-8 text-center">
                    <span
                        class="rounded-full border border-amber-400/70 bg-amber-500/20 px-3 py-0.5 text-xs font-bold tracking-wider text-amber-200 uppercase"
                    >
                        Especial 80+
                    </span>
                    <div
                        class="mt-3 text-7xl font-black tracking-tight tabular-nums"
                    >
                        SP004
                    </div>
                    <div class="mt-3 text-2xl font-bold">Guichê 04</div>
                </div>

                <div class="grid gap-2 text-sm">
                    <div
                        class="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-900 p-3"
                    >
                        <span class="font-bold tabular-nums">P018</span>
                        <span class="text-slate-400"
                            >Guichê 02 · Prioritário</span
                        >
                    </div>
                    <div
                        class="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-900 p-3"
                    >
                        <span class="font-bold tabular-nums">A041</span>
                        <span class="text-slate-400">Guichê 01 · Comum</span>
                    </div>
                    <div
                        class="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-900 p-3"
                    >
                        <span class="font-bold tabular-nums">A040</span>
                        <span class="text-slate-400">Guichê 03 · Livre</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="border-y bg-card/50">
            <div
                class="mx-auto grid max-w-7xl gap-4 px-4 py-6 sm:px-6 md:grid-cols-3 lg:px-8"
            >
                <div
                    v-for="etapa in etapas"
                    :key="etapa.titulo"
                    class="flex gap-3 rounded-lg border bg-background p-4"
                >
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-md border bg-muted"
                    >
                        <component :is="etapa.icone" class="size-5" />
                    </span>
                    <div>
                        <h2 class="font-medium">{{ etapa.titulo }}</h2>
                        <p class="mt-1 text-sm leading-6 text-muted-foreground">
                            {{ etapa.texto }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section
            class="mx-auto grid max-w-7xl gap-4 px-4 py-8 sm:px-6 md:grid-cols-3 lg:px-8"
        >
            <Link
                v-for="acesso in acessos"
                :key="acesso.titulo"
                :href="acesso.href"
                class="group rounded-lg border bg-card p-5 text-card-foreground transition hover:bg-muted/50"
            >
                <div class="flex items-center justify-between gap-3">
                    <span
                        class="flex size-10 items-center justify-center rounded-md border bg-background"
                    >
                        <component :is="acesso.icone" class="size-5" />
                    </span>
                    <ArrowRight
                        class="size-4 text-muted-foreground transition group-hover:translate-x-1"
                    />
                </div>
                <h2 class="mt-4 font-semibold tracking-tight">
                    {{ acesso.titulo }}
                </h2>
                <p class="mt-2 text-sm leading-6 text-muted-foreground">
                    {{ acesso.texto }}
                </p>
            </Link>
        </section>

        <section
            class="mx-auto grid max-w-7xl gap-4 px-4 pb-10 sm:px-6 lg:grid-cols-3 lg:px-8"
        >
            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="flex items-center gap-2 font-semibold">
                    <Scale class="size-5 text-muted-foreground" />
                    Hierarquia legal
                </h2>
                <p class="mt-3 text-sm leading-6 text-muted-foreground">
                    Especial 80+ (Lei nº 13.466/2017), Prioridade Legal (Lei nº
                    10.048/2000 e TEA), Doador de Sangue (120 dias, Lei nº
                    14.626/2023) e Comum.
                </p>
            </div>
            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="flex items-center gap-2 font-semibold">
                    <Clock class="size-5 text-muted-foreground" />
                    Modelo híbrido
                </h2>
                <p class="mt-3 text-sm leading-6 text-muted-foreground">
                    Guichês têm afinidade configurável com transbordo
                    automático, alternância N:M sem distorção por rechamadas e
                    proteção contra espera excessiva (aging).
                </p>
            </div>
            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="flex items-center gap-2 font-semibold">
                    <Settings2 class="size-5 text-muted-foreground" />
                    Operação e SLA
                </h2>
                <p class="mt-3 text-sm leading-6 text-muted-foreground">
                    Políticas por perfil (admin/atendente), dashboard com TME,
                    TMA, taxa de ausência, gráfico por hora e rotina diária de
                    expiração de senhas.
                </p>
            </div>
        </section>
    </main>
</template>
