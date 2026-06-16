<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { BookOpen, CheckCircle2, Clock, Cog, MonitorSpeaker, Settings2, Ticket } from '@lucide/vue';
import { documentacao } from '@/routes';

const funcionalidades = [
    {
        titulo: 'Emitir senha',
        icone: Ticket,
        texto: 'Tela publica para emitir senhas por grupo de atendimento. Quando houver prioridade, o motivo pode ser informado.',
    },
    {
        titulo: 'Painel publico',
        icone: MonitorSpeaker,
        texto: 'Tela exibida ao publico com a chamada atual e a lista das ultimas chamadas.',
    },
    {
        titulo: 'Painel de atendimento',
        icone: MonitorSpeaker,
        texto: 'Tela do atendente para selecionar guiche, chamar a proxima senha, repetir chamada, iniciar e finalizar atendimento.',
    },
    {
        titulo: 'Cadastros',
        icone: Settings2,
        texto: 'Area administrativa para grupos, tipos de prioridade, configuracoes de alternancia e guiches.',
    },
];

const entidades = [
    ['users', 'Usuarios do sistema. Possuem tipo admin ou atendente e podem ser vinculados a guiches e atendimentos.'],
    ['grupos_atendimento', 'Filas principais, como Comum e Prioritario. Definem prefixo, prioridade e peso.'],
    ['tipos_prioridade', 'Motivos de prioridade, como Idoso, PcD, Autista e outros.'],
    ['guiches', 'Pontos fisicos ou mesas de atendimento. Podem atender um grupo especifico ou todos.'],
    ['senhas', 'Entradas da fila. Guardam codigo, numero, data, grupo, prioridade e status atual.'],
    ['chamadas', 'Historico de cada chamada e repeticao de senha por guiche e atendente.'],
    ['atendimentos', 'Registro do atendimento efetivo, com inicio, fim, status e observacao.'],
    ['configuracoes_atendimento', 'Regra ativa da fila, incluindo alternancia comum/prioritaria e painel publico.'],
];

const statusSenha = [
    ['aguardando', 'Senha emitida e ainda nao chamada.'],
    ['chamada', 'Senha chamada no guiche, aguardando inicio do atendimento.'],
    ['atendendo', 'Atendimento iniciado pelo atendente.'],
    ['finalizada', 'Atendimento encerrado com sucesso.'],
    ['ausente', 'Pessoa nao compareceu ao guiche.'],
    ['cancelada', 'Senha cancelada.'],
];

const configuracoes = [
    ['Qtd. comum', 'Quantidade de senhas comuns chamadas antes de priorizar a fila preferencial.'],
    ['Qtd. prioritaria', 'Quantidade de senhas prioritarias chamadas no ciclo de alternancia.'],
    ['Rechamada seg.', 'Tempo sugerido, em segundos, antes de repetir uma chamada.'],
    ['Ultimas chamadas', 'Quantidade de chamadas exibidas no painel publico.'],
    ['Audio', 'Indica se a chamada sonora deve ser usada quando o audio estiver implementado.'],
    ['Ativo', 'Define se a regra pode ser usada pelo sistema. A regra ativa mais recente e considerada.'],
];

const fluxo = [
    'O usuario emite uma senha na tela publica de emissao.',
    'A senha entra na fila com status aguardando.',
    'O atendente seleciona um guiche no painel de atendimento.',
    'Ao chamar, o sistema escolhe a proxima senha conforme a regra de alternancia.',
    'A chamada e registrada no historico e aparece no painel publico.',
    'O atendente pode repetir a chamada ou iniciar o atendimento.',
    'Ao finalizar, a senha muda para finalizada, ausente ou cancelada.',
];

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Documentação',
                href: documentacao(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Documentação" />

    <div class="grid gap-4 p-4">
        <section class="rounded-lg border bg-card p-5 text-card-foreground">
            <div class="flex items-start gap-3">
                <BookOpen class="mt-1 size-5 text-muted-foreground" />
                <div>
                    <h1 class="text-2xl font-semibold tracking-normal">Documentação do sistema</h1>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-muted-foreground">
                        Este sistema controla a emissao de senhas, chamadas em guiche, atendimento efetivo,
                        painel publico e cadastros de regras para uma fila com atendimento comum e prioritario.
                    </p>
                </div>
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div v-for="funcionalidade in funcionalidades" :key="funcionalidade.titulo" class="rounded-lg border bg-card p-4 text-card-foreground">
                <component :is="funcionalidade.icone" class="size-5 text-muted-foreground" />
                <h2 class="mt-3 font-semibold tracking-normal">{{ funcionalidade.titulo }}</h2>
                <p class="mt-2 text-sm leading-6 text-muted-foreground">{{ funcionalidade.texto }}</p>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-[1fr_22rem]">
            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="mb-4 text-lg font-semibold tracking-normal">Fluxo principal</h2>
                <ol class="grid gap-3">
                    <li v-for="(item, index) in fluxo" :key="item" class="flex gap-3 text-sm leading-6">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full border bg-muted text-xs font-medium">
                            {{ index + 1 }}
                        </span>
                        <span>{{ item }}</span>
                    </li>
                </ol>
            </div>

            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold tracking-normal">
                    <Cog class="size-5 text-muted-foreground" />
                    Regra padrao
                </h2>
                <p class="text-sm leading-6 text-muted-foreground">
                    A configuracao inicial usa 2 senhas comuns para 1 prioritaria. Exemplo:
                    A001, A002, P001, A003, A004, P002. Se uma das filas estiver vazia,
                    o sistema continua chamando a fila que possui senhas aguardando.
                </p>
            </div>
        </section>

        <section class="rounded-lg border bg-card p-5 text-card-foreground">
            <h2 class="mb-4 text-lg font-semibold tracking-normal">Entidades do banco</h2>
            <div class="grid gap-3 md:grid-cols-2">
                <div v-for="[nome, descricao] in entidades" :key="nome" class="rounded-lg border p-3">
                    <div class="font-medium">{{ nome }}</div>
                    <p class="mt-1 text-sm leading-6 text-muted-foreground">{{ descricao }}</p>
                </div>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold tracking-normal">
                    <Clock class="size-5 text-muted-foreground" />
                    Status da senha
                </h2>
                <div class="grid gap-3">
                    <div v-for="[status, descricao] in statusSenha" :key="status" class="flex gap-3 rounded-lg border p-3 text-sm">
                        <CheckCircle2 class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                        <div>
                            <div class="font-medium">{{ status }}</div>
                            <p class="mt-1 leading-6 text-muted-foreground">{{ descricao }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold tracking-normal">
                    <Settings2 class="size-5 text-muted-foreground" />
                    Campos de configuracao
                </h2>
                <div class="grid gap-3">
                    <div v-for="[campo, descricao] in configuracoes" :key="campo" class="rounded-lg border p-3 text-sm">
                        <div class="font-medium">{{ campo }}</div>
                        <p class="mt-1 leading-6 text-muted-foreground">{{ descricao }}</p>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
