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
    MonitorSpeaker,
    Settings2,
    Ticket,
} from '@lucide/vue';
import { dashboard, documentacao, login, painelPublico } from '@/routes';
import { index as senhas } from '@/routes/senhas';

const etapas = [
    {
        titulo: 'Emitir',
        texto: 'O visitante escolhe o grupo e recebe a senha.',
        icone: Ticket,
    },
    {
        titulo: 'Chamar',
        texto: 'O atendente seleciona o guiche e chama a proxima senha.',
        icone: MonitorSpeaker,
    },
    {
        titulo: 'Atender',
        texto: 'O atendimento e registrado com inicio, fim e status.',
        icone: Headphones,
    },
];

const acessos = [
    {
        titulo: 'Emitir senha',
        texto: 'Entrada publica para gerar uma senha da fila.',
        href: senhas(),
        icone: Ticket,
    },
    {
        titulo: 'Painel publico',
        texto: 'Visualizacao das chamadas em tempo real.',
        href: painelPublico(),
        icone: MonitorSpeaker,
    },
    {
        titulo: 'Documentacao',
        texto: 'Regras, fluxo, status e estrutura do sistema.',
        href: documentacao(),
        icone: BookOpen,
    },
];
</script>

<template>
    <Head title="Atendimento" />

    <main class="min-h-screen bg-background text-foreground">
        <header class="border-b bg-card/70">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <Link :href="senhas()" class="flex items-center gap-3">
                    <span class="flex size-10 items-center justify-center rounded-lg border bg-muted">
                        <Ticket class="size-5" />
                    </span>
                    <span>
                        <span class="block text-sm font-semibold">Atendimentos</span>
                        <span class="block text-xs text-muted-foreground">Gestao de filas e guiches</span>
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

        <section class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 lg:grid-cols-[1fr_30rem] lg:px-8 lg:py-12">
            <div class="flex flex-col justify-center">
                <div class="mb-5 flex w-fit items-center gap-2 rounded-full border bg-card px-3 py-1 text-sm text-muted-foreground">
                    <CheckCircle2 class="size-4 text-emerald-600" />
                    Fila comum e prioritaria em um unico fluxo
                </div>

                <h1 class="max-w-3xl text-4xl font-semibold tracking-normal sm:text-5xl">
                    Organize chamadas, guiches e atendimentos sem perder o ritmo da fila.
                </h1>

                <p class="mt-5 max-w-2xl text-base leading-7 text-muted-foreground">
                    Emita senhas, chame o proximo atendimento, registre ausencias e acompanhe tudo
                    no painel publico. A regra padrao alterna senhas comuns e prioritarias.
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
                        Ver painel publico
                    </Link>
                    <Link
                        v-if="$page.props.auth.user"
                        :href="dashboard()"
                        class="inline-flex h-11 items-center gap-2 rounded-md border px-4 text-sm font-medium hover:bg-muted"
                    >
                        Area administrativa
                    </Link>
                    <Link
                        v-else
                        :href="login()"
                        class="inline-flex h-11 items-center gap-2 rounded-md border px-4 text-sm font-medium hover:bg-muted"
                    >
                        Area administrativa
                    </Link>
                </div>
            </div>

            <div class="rounded-lg border bg-card p-4 text-card-foreground shadow-sm">
                <div class="rounded-md border bg-background p-4">
                    <div class="flex items-center justify-between gap-3 border-b pb-3">
                        <div>
                            <div class="text-sm font-medium">Painel publico</div>
                            <div class="text-xs text-muted-foreground">Chamada atual</div>
                        </div>
                        <span class="rounded-full border px-2 py-1 text-xs text-muted-foreground">Ao vivo</span>
                    </div>

                    <div class="grid place-items-center py-10 text-center">
                        <div class="text-7xl font-semibold tracking-normal">A042</div>
                        <div class="mt-4 text-2xl font-medium">Guiche 03</div>
                        <div class="mt-2 text-sm text-muted-foreground">Atendimento comum</div>
                    </div>

                    <div class="grid gap-2">
                        <div class="flex items-center justify-between rounded-md border p-3">
                            <span class="font-medium">P018</span>
                            <span class="text-sm text-muted-foreground">Guiche 04</span>
                        </div>
                        <div class="flex items-center justify-between rounded-md border p-3">
                            <span class="font-medium">A041</span>
                            <span class="text-sm text-muted-foreground">Guiche 02</span>
                        </div>
                        <div class="flex items-center justify-between rounded-md border p-3">
                            <span class="font-medium">A040</span>
                            <span class="text-sm text-muted-foreground">Guiche 01</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="border-y bg-card/50">
            <div class="mx-auto grid max-w-7xl gap-4 px-4 py-6 sm:px-6 md:grid-cols-3 lg:px-8">
                <div v-for="etapa in etapas" :key="etapa.titulo" class="flex gap-3 rounded-lg border bg-background p-4">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-md border bg-muted">
                        <component :is="etapa.icone" class="size-5" />
                    </span>
                    <div>
                        <h2 class="font-medium">{{ etapa.titulo }}</h2>
                        <p class="mt-1 text-sm leading-6 text-muted-foreground">{{ etapa.texto }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="mx-auto grid max-w-7xl gap-4 px-4 py-8 sm:px-6 md:grid-cols-3 lg:px-8">
            <Link
                v-for="acesso in acessos"
                :key="acesso.titulo"
                :href="acesso.href"
                class="group rounded-lg border bg-card p-5 text-card-foreground transition hover:bg-muted/50"
            >
                <div class="flex items-center justify-between gap-3">
                    <span class="flex size-10 items-center justify-center rounded-md border bg-background">
                        <component :is="acesso.icone" class="size-5" />
                    </span>
                    <ArrowRight class="size-4 text-muted-foreground transition group-hover:translate-x-1" />
                </div>
                <h2 class="mt-4 font-semibold tracking-normal">{{ acesso.titulo }}</h2>
                <p class="mt-2 text-sm leading-6 text-muted-foreground">{{ acesso.texto }}</p>
            </Link>
        </section>

        <section class="mx-auto grid max-w-7xl gap-4 px-4 pb-10 sm:px-6 lg:grid-cols-[1fr_1fr] lg:px-8">
            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="flex items-center gap-2 font-semibold tracking-normal">
                    <Clock class="size-5 text-muted-foreground" />
                    Regra de chamada
                </h2>
                <p class="mt-3 text-sm leading-6 text-muted-foreground">
                    A configuracao inicial chama 2 senhas comuns para cada 1 senha prioritaria,
                    mantendo o atendimento previsivel sem travar quando uma fila estiver vazia.
                </p>
            </div>

            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="flex items-center gap-2 font-semibold tracking-normal">
                    <Settings2 class="size-5 text-muted-foreground" />
                    Administracao
                </h2>
                <p class="mt-3 text-sm leading-6 text-muted-foreground">
                    No painel administrativo voce gerencia grupos, tipos de prioridade, guiches,
                    regra de alternancia, chamadas e documentacao do sistema.
                </p>
            </div>
        </section>
    </main>
</template>
