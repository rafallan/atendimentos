<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    BookOpen,
    CheckCircle2,
    Clock,
    Cog,
    Keyboard,
    LayoutDashboard,
    Lock,
    Scale,
    Settings2,
    Ticket,
    Tv,
    Volume2,
} from '@lucide/vue';
import { documentacao } from '@/routes';

const funcionalidades = [
    {
        titulo: 'Emitir senha (Totem)',
        icone: Ticket,
        texto: 'Tela pública otimizada para toque com seleção de serviço/fila, prioridades legais, roteamento automático, comprovante imprimível (58/80mm) e link de acompanhamento mobile.',
    },
    {
        titulo: 'Acompanhamento pelo celular',
        icone: Clock,
        texto: 'Rota pública /acompanhar/{token} com atualização automática, posição na fila, tempo estimado, alerta vibratório quando chamado e cancelamento seguro da própria senha.',
    },
    {
        titulo: 'Painel público (TV)',
        icone: Tv,
        texto: 'Layout 16:9 de alto contraste com senha e guichê em destaque, situação de todos os guichês, últimas chamadas sem duplicatas, atualização automática (usePoll), tela cheia e voz pt-BR.',
    },
    {
        titulo: 'Painel do atendente',
        icone: Keyboard,
        texto: 'Operação com atalhos (F2/F3/F4), fila ordenada exatamente conforme o motor real, pausas com motivo, transferência entre grupos, controle de rechamadas e rechamada de ausentes.',
    },
    {
        titulo: 'Dashboard de SLA',
        icone: LayoutDashboard,
        texto: 'Indicadores diários de TME (espera), TMA (atendimento), taxa de ausência, distribuição por nível legal, volume de chamadas por hora e produtividade por guichê.',
    },
    {
        titulo: 'Cadastros administrativos',
        icone: Settings2,
        texto: 'Abas dedicadas para grupos/serviços, tipos de prioridade (com base legal e LGPD), guichês (afinidade ou exclusivo) e regras da fila/TV. Restrito a administradores.',
    },
];

const niveisLegais = [
    [
        'Nível 1 · Especial (80+)',
        'Idosos com 80 anos ou mais. Tem prioridade especial sobre os demais grupos preferenciais (Estatuto da Pessoa Idosa — Lei nº 10.741/2003, alterada pela Lei nº 13.466/2017).',
    ],
    [
        'Nível 2 · Prioridade legal',
        'Idoso (60–79), PcD, Autista (TEA), Gestante, Lactante, Pessoa com criança de colo, Mobilidade reduzida e Pessoa obesa (Lei nº 10.048/2000, Lei nº 12.764/2012 e Lei nº 14.626/2023).',
    ],
    [
        'Nível 3 · Subsequente (Doador)',
        'Doador de sangue com comprovante válido por até 120 dias. Prioridade após os níveis 1 e 2 e antes da fila comum (Lei nº 14.626/2023).',
    ],
    [
        'Nível 4 · Geral (Comum)',
        'Demais cidadãos, atendidos por ordem de chegada (FIFO), com proteção contra espera excessiva (aging).',
    ],
];

const estrategias = [
    [
        'Híbrido com afinidade (Padrão)',
        'Cada guichê pode ter um grupo preferencial (ex.: Guichê 04 para Prioritário). Se a fila preferencial estiver vazia, atende outra fila automaticamente para não ficar ocioso. Atende 80+ imediatamente e escalona prioritários em atraso.',
    ],
    [
        'Alternância proporcional (N:M)',
        'Intercala comuns e prioritárias conforme quantidade_comum e quantidade_prioritaria (ex.: 2C:1P, 1C:1P, 2C:2P). Repetições (rechamadas) são ignoradas para não distorcer o ciclo.',
    ],
    [
        'Prioridade absoluta',
        'Chama sempre o maior nível legal disponível (1 → 2 → 3 → 4), mantendo o mecanismo de envelhecimento (aging) para evitar espera infinita na fila comum.',
    ],
    [
        'Ordem de chegada (FIFO)',
        'Atende estritamente pela ordem de emissão. Recomendado apenas para triagens ou serviços sem fila preferencial aplicável.',
    ],
];

const entidades = [
    [
        'users',
        'Usuários com tipo admin ou atendente (Enum UserTipo) e status ativo.',
    ],
    [
        'grupos_atendimento',
        'Filas/serviços com prefixo, eh_prioritario, nivel_prioridade, prioridade e ativo.',
    ],
    [
        'tipos_prioridade',
        'Motivos legais com nivel_prioridade, sigla, cor, exige_comprovante, exibir_no_painel (LGPD), base_legal e ordem.',
    ],
    [
        'guiches',
        'Pontos de atendimento com status (ativo/pausado/inativo), motivo_pausa, afinidade e flag exclusivo_grupo.',
    ],
    [
        'senhas',
        'Entradas da fila com codigo, token público único, nivel_prioridade, status (incluindo expirada), rechamadas_count e origem_guiche_id.',
    ],
    [
        'chamadas',
        'Histórico de chamadas originais e repetições (Enum ChamadaTipo), indexado por data e tipo.',
    ],
    [
        'atendimentos',
        'Atendimento efetivo com início, fim, status (Enum AtendimentoStatus) e observação.',
    ],
    [
        'configuracoes_atendimento',
        'Estratégia da fila, proporção N:M, limites de espera/rechamada e parâmetros visuais/áudio da TV.',
    ],
];

const statusSenha = [
    ['aguardando', 'Senha emitida e aguardando chamada na fila.'],
    ['chamada', 'Senha chamada no guichê, aguardando comparecimento.'],
    ['atendendo', 'Atendimento em andamento pelo atendente.'],
    ['finalizada', 'Atendimento concluído com sucesso.'],
    [
        'ausente',
        'Cidadão não compareceu (pode ser rechamado se permitido na regra).',
    ],
    [
        'cancelada',
        'Senha cancelada pelo cidadão (via token) ou pelo atendente.',
    ],
    [
        'expirada',
        'Senha pendente de dia anterior encerrada pelo comando atendimento:encerrar-dia.',
    ],
];

const configuracoes = [
    [
        'Estratégia da fila',
        'Define o algoritmo de escolha da próxima senha (híbrido, alternância, prioridade absoluta ou FIFO).',
    ],
    [
        'Qtd. comum / prioritária',
        'Proporção N:M usada nos ciclos de alternância (aceita 0 para priorização extrema).',
    ],
    [
        'Espera máx. comum (min)',
        'Aging anti-inanição: senhas comuns acima deste tempo ganham prioridade para não travar a fila geral.',
    ],
    [
        'Escalonar prioritário (min)',
        'No modo híbrido, faz outros guichês puxarem prioritários que atingiram este tempo de espera.',
    ],
    [
        'Rechamada seg. / Máx. rechamadas',
        'Tempo sugerido entre rechamadas e aviso visual quando o limite antes de marcar Ausente é atingido.',
    ],
    [
        'Permitir rechamar ausente',
        'Autoriza o atendente a trazer de volta uma senha marcada como ausente se o cidadão retornar.',
    ],
    [
        'Atualização TV / Últimas chamadas',
        'Intervalo do usePoll em segundos (mín. 2s) e quantidade de senhas no histórico (sem duplicar a atual).',
    ],
    [
        'Áudio e voz (TTS) / Tema',
        'Habilita campainha Web Audio + síntese de voz pt-BR e tema escuro/claro inicial da TV.',
    ],
    [
        'Nome da unidade / Mensagem',
        'Identificação no cabeçalho da TV/Totem e aviso institucional no rodapé da TV.',
    ],
];

const seguranca = [
    'Policies dedicadas para Grupos, Tipos de Prioridade, Guichês, Configurações, Senhas e Atendimentos.',
    'Área de Cadastros restrita exclusivamente a usuários com perfil admin (UserTipo::Admin).',
    'Cancelamento público protegido por token aleatório de 32 caracteres (/acompanhar/{token}/cancelar) e rate limiting (throttle).',
    'Rota DELETE /senhas/{senha} pública foi removida; cancelamento interno exige autenticação em /painel-atendimento/senhas/{senha}.',
    'Privacidade (LGPD): na TV pública, o motivo sensível da prioridade só aparece se exibir_no_painel estiver marcado.',
    'PHP Enums com chaves TitleCase em app/Enums/ eliminam magic strings e garantem consistência com Larastan e Pest.',
];

const fluxo = [
    'O cidadão emite uma senha em /senhas (ou na recepção), com roteamento automático para o nível legal correto.',
    'A senha recebe um token único e entra na fila com status aguardando, podendo ser impressa ou acompanhada em /acompanhar/{token}.',
    'O atendente seleciona um guichê ativo em /painel-atendimento e visualiza a fila ordenada exatamente conforme o motor.',
    'Ao chamar (F2), o FilaAtendimentoService aplica a estratégia ativa dentro de transação com lockForUpdate().',
    'O painel público (/painel-publico) atualiza automaticamente, destaca a senha e anuncia via campainha + voz pt-BR (quando ativado).',
    'O atendente pode repetir (F3), marcar como ausente, transferir para outro grupo ou iniciar o atendimento (F4).',
    'Ao finalizar, registra-se finalizado, ausente ou cancelado, alimentando o Dashboard de TME, TMA e produtividade.',
    'Às 00:05 diariamente, o comando agendado atendimento:encerrar-dia marca pendências antigas como expirada.',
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
                    <h1 class="text-2xl font-bold tracking-tight">
                        Documentação do sistema
                    </h1>
                    <p
                        class="mt-2 max-w-4xl text-sm leading-6 text-muted-foreground"
                    >
                        Sistema completo de gestão de filas, senhas, chamadas e
                        atendimento ao público, preparado para órgãos públicos,
                        bancos e empresas com grande volume diário e aderente à
                        legislação brasileira de atendimento prioritário.
                    </p>
                </div>
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div
                v-for="funcionalidade in funcionalidades"
                :key="funcionalidade.titulo"
                class="rounded-lg border bg-card p-4 text-card-foreground"
            >
                <component
                    :is="funcionalidade.icone"
                    class="size-5 text-muted-foreground"
                />
                <h2 class="mt-3 font-semibold tracking-tight">
                    {{ funcionalidade.titulo }}
                </h2>
                <p class="mt-2 text-sm leading-6 text-muted-foreground">
                    {{ funcionalidade.texto }}
                </p>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold">
                    <Scale class="size-5 text-muted-foreground" />
                    Hierarquia legal brasileira (NivelPrioridade)
                </h2>
                <div class="grid gap-2.5">
                    <div
                        v-for="[titulo, desc] in niveisLegais"
                        :key="titulo"
                        class="rounded-lg border p-3 text-sm"
                    >
                        <div class="font-semibold">{{ titulo }}</div>
                        <p class="mt-1 leading-6 text-muted-foreground">
                            {{ desc }}
                        </p>
                    </div>
                </div>
                <p class="mt-3 text-xs text-muted-foreground">
                    Nota: o tipo "Policial" é mantido inativo por padrão no
                    seeder — ative-o em Cadastros apenas se houver legislação
                    estadual/municipal ou política interna aplicável.
                </p>
            </div>

            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold">
                    <Cog class="size-5 text-muted-foreground" />
                    Estratégias do motor de fila (EstrategiaFila)
                </h2>
                <div class="grid gap-2.5">
                    <div
                        v-for="[titulo, desc] in estrategias"
                        :key="titulo"
                        class="rounded-lg border p-3 text-sm"
                    >
                        <div class="font-semibold">{{ titulo }}</div>
                        <p class="mt-1 leading-6 text-muted-foreground">
                            {{ desc }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-[1fr_24rem]">
            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="mb-4 text-lg font-semibold">
                    Fluxo operacional completo
                </h2>
                <ol class="grid gap-3">
                    <li
                        v-for="(item, index) in fluxo"
                        :key="item"
                        class="flex gap-3 text-sm leading-6"
                    >
                        <span
                            class="flex size-7 shrink-0 items-center justify-center rounded-full border bg-muted text-xs font-semibold"
                        >
                            {{ index + 1 }}
                        </span>
                        <span>{{ item }}</span>
                    </li>
                </ol>
            </div>

            <div class="grid gap-4">
                <div class="rounded-lg border bg-card p-5 text-card-foreground">
                    <h2
                        class="mb-3 flex items-center gap-2 text-base font-semibold"
                    >
                        <Keyboard class="size-5 text-muted-foreground" />
                        Atalhos do atendente
                    </h2>
                    <ul class="grid gap-2 text-sm text-muted-foreground">
                        <li>
                            <kbd
                                class="rounded border px-1.5 py-0.5 text-xs font-semibold text-foreground"
                                >F2</kbd
                            >
                            Chamar próxima senha
                        </li>
                        <li>
                            <kbd
                                class="rounded border px-1.5 py-0.5 text-xs font-semibold text-foreground"
                                >F3</kbd
                            >
                            Repetir chamada atual
                        </li>
                        <li>
                            <kbd
                                class="rounded border px-1.5 py-0.5 text-xs font-semibold text-foreground"
                                >F4</kbd
                            >
                            Iniciar atendimento
                        </li>
                    </ul>
                </div>

                <div class="rounded-lg border bg-card p-5 text-card-foreground">
                    <h2
                        class="mb-3 flex items-center gap-2 text-base font-semibold"
                    >
                        <Volume2 class="size-5 text-muted-foreground" />
                        Painel de TV (áudio e filtros)
                    </h2>
                    <p class="text-sm leading-6 text-muted-foreground">
                        Clique em <strong>Ativar som</strong> uma vez na TV para
                        liberar o autoplay do navegador. É possível filtrar uma
                        TV por setor usando
                        <code class="rounded bg-muted px-1"
                            >/painel-publico?grupo=P</code
                        >
                        ou o seletor no cabeçalho, além de usar tela cheia com
                        Wake Lock.
                    </p>
                </div>
            </div>
        </section>

        <section class="rounded-lg border bg-card p-5 text-card-foreground">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold">
                <Lock class="size-5 text-muted-foreground" />
                Segurança, LGPD e conformidade técnica
            </h2>
            <div class="grid gap-2.5 md:grid-cols-2">
                <div
                    v-for="item in seguranca"
                    :key="item"
                    class="flex gap-2.5 rounded-lg border p-3 text-sm"
                >
                    <CheckCircle2
                        class="mt-0.5 size-4 shrink-0 text-emerald-600"
                    />
                    <span class="leading-6">{{ item }}</span>
                </div>
            </div>
        </section>

        <section class="rounded-lg border bg-card p-5 text-card-foreground">
            <h2 class="mb-4 text-lg font-semibold">Entidades do banco</h2>
            <div class="grid gap-3 md:grid-cols-2">
                <div
                    v-for="[nome, descricao] in entidades"
                    :key="nome"
                    class="rounded-lg border p-3"
                >
                    <div class="font-mono text-sm font-semibold">
                        {{ nome }}
                    </div>
                    <p class="mt-1 text-sm leading-6 text-muted-foreground">
                        {{ descricao }}
                    </p>
                </div>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold">
                    <Clock class="size-5 text-muted-foreground" />
                    Status da senha (SenhaStatus)
                </h2>
                <div class="grid gap-2.5">
                    <div
                        v-for="[status, descricao] in statusSenha"
                        :key="status"
                        class="flex gap-3 rounded-lg border p-3 text-sm"
                    >
                        <CheckCircle2
                            class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                        />
                        <div>
                            <div class="font-mono font-medium">
                                {{ status }}
                            </div>
                            <p class="mt-0.5 leading-6 text-muted-foreground">
                                {{ descricao }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border bg-card p-5 text-card-foreground">
                <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold">
                    <Settings2 class="size-5 text-muted-foreground" />
                    Campos de configuração e TV
                </h2>
                <div class="grid gap-2.5">
                    <div
                        v-for="[campo, descricao] in configuracoes"
                        :key="campo"
                        class="rounded-lg border p-3 text-sm"
                    >
                        <div class="font-semibold">{{ campo }}</div>
                        <p class="mt-0.5 leading-6 text-muted-foreground">
                            {{ descricao }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section class="rounded-lg border bg-card p-5 text-card-foreground">
            <h2 class="mb-2 text-lg font-semibold">
                Comandos Artisan e agendamento
            </h2>
            <p class="text-sm leading-6 text-muted-foreground">
                O comando
                <code class="rounded bg-muted px-1.5 py-0.5"
                    >php artisan atendimento:encerrar-dia</code
                >
                está agendado em
                <code class="rounded bg-muted px-1.5 py-0.5"
                    >routes/console.php</code
                >
                para rodar diariamente às 00:05 e marcar como
                <code class="rounded bg-muted px-1.5 py-0.5">expirada</code>
                todas as senhas pendentes (<code
                    class="rounded bg-muted px-1.5 py-0.5"
                    >aguardando</code
                >
                ou <code class="rounded bg-muted px-1.5 py-0.5">chamada</code>)
                de datas anteriores.
            </p>
        </section>
    </div>
</template>
