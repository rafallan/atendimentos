<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Save, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import ConfiguracaoAtendimentoController from '@/actions/App/Http/Controllers/ConfiguracaoAtendimentoController';
import GrupoAtendimentoController from '@/actions/App/Http/Controllers/GrupoAtendimentoController';
import GuicheController from '@/actions/App/Http/Controllers/GuicheController';
import TipoPrioridadeController from '@/actions/App/Http/Controllers/TipoPrioridadeController';
import StatusBadge from '@/components/atendimento/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as gruposIndex } from '@/routes/grupos-atendimento';

type Grupo = {
    id: number;
    nome: string;
    prefixo: string;
    descricao: string | null;
    prioridade: number;
    peso_chamada: number;
    eh_prioritario: boolean;
    nivel_prioridade: number;
    ativo: boolean;
};

type TipoPrioridade = {
    id: number;
    nome: string;
    descricao: string | null;
    nivel_prioridade: number;
    sigla: string | null;
    cor: string;
    exige_comprovante: boolean;
    exibir_no_painel: boolean;
    base_legal: string | null;
    ordem: number;
    ativo: boolean;
};

type Guiche = {
    id: number;
    nome: string;
    numero: number;
    status: string;
    grupo_atendimento_id: number | null;
    exclusivo_grupo: boolean;
    user_id: number | null;
    ativo: boolean;
};

type Configuracao = {
    id: number;
    nome: string;
    estrategia: string;
    quantidade_comum: number;
    quantidade_prioritaria: number;
    tempo_maximo_espera_comum_minutos: number;
    tempo_maximo_espera_prioritario_minutos: number;
    tempo_rechamada_segundos: number | null;
    maximo_rechamadas: number;
    permitir_rechamada_ausente: boolean;
    quantidade_ultimas_chamadas: number;
    usar_audio: boolean;
    nome_unidade: string;
    mensagem_painel: string | null;
    tema_painel: 'escuro' | 'claro';
    exibir_fila_painel: boolean;
    exibir_tempo_estimado_painel: boolean;
    intervalo_atualizacao_segundos: number;
    ativo: boolean;
};

type Opcao = { value: string | number; label: string; description?: string };

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Cadastros',
                href: gruposIndex(),
            },
        ],
    },
});

defineProps<{
    grupos: Grupo[];
    tiposPrioridade: TipoPrioridade[];
    guiches: Guiche[];
    configuracoes: Configuracao[];
    atendentes: { id: number; name: string }[];
    niveisPrioridade: Opcao[];
    estrategias: Opcao[];
    statusGuicheOpcoes: Opcao[];
}>();

const abaAtiva = ref<'grupos' | 'prioridades' | 'guiches' | 'configuracoes'>(
    'grupos',
);
</script>

<template>
    <Head title="Cadastros" />

    <div class="grid gap-4 p-4">
        <div class="flex flex-wrap items-center gap-2 border-b pb-3">
            <Button
                v-for="aba in [
                    { id: 'grupos', label: 'Grupos e serviços' },
                    { id: 'prioridades', label: 'Tipos de prioridade' },
                    { id: 'guiches', label: 'Guichês' },
                    { id: 'configuracoes', label: 'Regras e Painel TV' },
                ]"
                :key="aba.id"
                :variant="abaAtiva === aba.id ? 'default' : 'outline'"
                size="sm"
                @click="abaAtiva = aba.id as typeof abaAtiva"
            >
                {{ aba.label }}
            </Button>
        </div>

        <!-- ABA: Grupos e serviços -->
        <section
            v-if="abaAtiva === 'grupos'"
            class="rounded-lg border bg-card p-4 text-card-foreground"
        >
            <h1 class="mb-1 text-xl font-semibold tracking-tight">
                Grupos de atendimento
            </h1>
            <p class="mb-4 text-sm text-muted-foreground">
                Filas principais de emissão (ex.: Comum, Prioritário, Especial
                80+ ou serviços como Caixa e Protocolo).
            </p>

            <Form
                :action="GrupoAtendimentoController.store().url"
                method="post"
                reset-on-success
                class="grid gap-3 border-b pb-4 md:grid-cols-6"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-1.5 md:col-span-2">
                    <Label for="grupo-nome">Nome</Label>
                    <Input
                        id="grupo-nome"
                        name="nome"
                        placeholder="Ex.: Atendimento Geral"
                        required
                    />
                    <InputError :message="errors.nome" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="grupo-prefixo">Prefixo</Label>
                    <Input
                        id="grupo-prefixo"
                        name="prefixo"
                        maxlength="5"
                        placeholder="A"
                        required
                    />
                    <InputError :message="errors.prefixo" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="grupo-nivel">Nível</Label>
                    <select
                        id="grupo-nivel"
                        name="nivel_prioridade"
                        class="h-10 rounded-md border border-input bg-background px-2.5 text-sm"
                        value="4"
                    >
                        <option
                            v-for="nivel in niveisPrioridade"
                            :key="nivel.value"
                            :value="nivel.value"
                        >
                            {{ nivel.label }}
                        </option>
                    </select>
                    <InputError :message="errors.nivel_prioridade" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="grupo-prioridade">Ordem</Label>
                    <Input
                        id="grupo-prioridade"
                        name="prioridade"
                        type="number"
                        min="1"
                        value="1"
                        required
                    />
                </div>
                <div class="flex items-end gap-2">
                    <input type="hidden" name="peso_chamada" value="1" />
                    <input type="hidden" name="descricao" value="" />
                    <input type="hidden" name="eh_prioritario" value="0" />
                    <input type="hidden" name="ativo" value="1" />
                    <Button class="w-full" :disabled="processing"
                        >Criar grupo</Button
                    >
                </div>
            </Form>

            <div class="mt-4 grid gap-3">
                <Form
                    v-for="grupo in grupos"
                    :key="grupo.id"
                    :action="GrupoAtendimentoController.update(grupo.id).url"
                    method="patch"
                    class="grid gap-3 rounded-lg border p-3 md:grid-cols-[1.4fr_5rem_11rem_5rem_7rem_auto]"
                    v-slot="{ errors }"
                >
                    <div class="grid gap-1">
                        <Label :for="`grupo-${grupo.id}-nome`">Nome</Label>
                        <Input
                            :id="`grupo-${grupo.id}-nome`"
                            name="nome"
                            :default-value="grupo.nome"
                            required
                        />
                        <InputError :message="errors.nome" />
                    </div>
                    <div class="grid gap-1">
                        <Label :for="`grupo-${grupo.id}-prefixo`"
                            >Prefixo</Label
                        >
                        <Input
                            :id="`grupo-${grupo.id}-prefixo`"
                            name="prefixo"
                            :default-value="grupo.prefixo"
                            maxlength="5"
                            required
                        />
                    </div>
                    <div class="grid gap-1">
                        <Label :for="`grupo-${grupo.id}-nivel`"
                            >Nível legal</Label
                        >
                        <select
                            :id="`grupo-${grupo.id}-nivel`"
                            name="nivel_prioridade"
                            :value="grupo.nivel_prioridade"
                            class="h-10 rounded-md border border-input bg-background px-2 text-sm"
                        >
                            <option
                                v-for="nivel in niveisPrioridade"
                                :key="nivel.value"
                                :value="nivel.value"
                            >
                                {{ nivel.label }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1">
                        <Label :for="`grupo-${grupo.id}-ordem`">Ordem</Label>
                        <Input
                            :id="`grupo-${grupo.id}-ordem`"
                            name="prioridade"
                            type="number"
                            min="1"
                            :default-value="grupo.prioridade"
                            required
                        />
                    </div>
                    <div
                        class="flex flex-col justify-end gap-1 text-xs text-muted-foreground"
                    >
                        <label class="flex items-center gap-1.5">
                            <input
                                type="hidden"
                                name="eh_prioritario"
                                value="0"
                            />
                            <input
                                type="checkbox"
                                name="eh_prioritario"
                                value="1"
                                :checked="grupo.eh_prioritario"
                            />
                            Prioritário
                        </label>
                        <label class="flex items-center gap-1.5">
                            <input type="hidden" name="ativo" value="0" />
                            <input
                                type="checkbox"
                                name="ativo"
                                value="1"
                                :checked="grupo.ativo"
                            />
                            Ativo
                        </label>
                    </div>
                    <div class="flex items-end justify-end gap-2">
                        <input
                            type="hidden"
                            name="peso_chamada"
                            :value="grupo.peso_chamada"
                        />
                        <input
                            type="hidden"
                            name="descricao"
                            :value="grupo.descricao ?? ''"
                        />
                        <Button
                            size="icon"
                            variant="outline"
                            aria-label="Salvar grupo"
                        >
                            <Save class="size-4" />
                        </Button>
                        <Button
                            size="icon"
                            variant="destructive"
                            type="submit"
                            formmethod="post"
                            :formaction="
                                GrupoAtendimentoController.destroy(grupo.id).url
                            "
                            name="_method"
                            value="delete"
                            aria-label="Remover grupo"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </Form>
            </div>
        </section>

        <!-- ABA: Tipos de prioridade -->
        <section
            v-if="abaAtiva === 'prioridades'"
            class="rounded-lg border bg-card p-4 text-card-foreground"
        >
            <h1 class="mb-1 text-xl font-semibold tracking-tight">
                Tipos de prioridade (Legislação brasileira)
            </h1>
            <p class="mb-4 text-sm text-muted-foreground">
                Por padrão (LGPD), o motivo específico não é exposto na TV
                pública — apenas o nível neutro (Especial 80+, Prioritário,
                etc.), a menos que você marque "Exibir no painel".
            </p>

            <Form
                :action="TipoPrioridadeController.store().url"
                method="post"
                reset-on-success
                class="grid gap-3 border-b pb-4 md:grid-cols-6"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-1.5 md:col-span-2">
                    <Label for="prio-nome">Nome</Label>
                    <Input
                        id="prio-nome"
                        name="nome"
                        placeholder="Ex.: Gestante"
                        required
                    />
                    <InputError :message="errors.nome" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="prio-nivel">Nível</Label>
                    <select
                        id="prio-nivel"
                        name="nivel_prioridade"
                        class="h-10 rounded-md border border-input bg-background px-2 text-sm"
                        value="2"
                    >
                        <option
                            v-for="nivel in niveisPrioridade"
                            :key="nivel.value"
                            :value="nivel.value"
                        >
                            {{ nivel.label }}
                        </option>
                    </select>
                </div>
                <div class="grid gap-1.5">
                    <Label for="prio-sigla">Sigla</Label>
                    <Input
                        id="prio-sigla"
                        name="sigla"
                        maxlength="5"
                        placeholder="GS"
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="prio-cor">Cor</Label>
                    <select
                        id="prio-cor"
                        name="cor"
                        class="h-10 rounded-md border border-input bg-background px-2 text-sm"
                        value="sky"
                    >
                        <option value="amber">Âmbar (80+)</option>
                        <option value="sky">Azul (Legal)</option>
                        <option value="violet">Violeta (Doador)</option>
                        <option value="emerald">Verde</option>
                        <option value="neutral">Neutro</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <input type="hidden" name="descricao" value="" />
                    <input
                        type="hidden"
                        name="base_legal"
                        value="Lei nº 10.048/2000"
                    />
                    <input type="hidden" name="ordem" value="10" />
                    <input type="hidden" name="ativo" value="1" />
                    <Button class="w-full" :disabled="processing">Criar</Button>
                </div>
            </Form>

            <div class="mt-4 grid gap-2.5">
                <Form
                    v-for="tipo in tiposPrioridade"
                    :key="tipo.id"
                    :action="TipoPrioridadeController.update(tipo.id).url"
                    method="patch"
                    class="grid gap-3 rounded-lg border p-3"
                >
                    <div
                        class="grid gap-2 md:grid-cols-[1.5fr_5rem_11rem_7rem_1.2fr_4.5rem]"
                    >
                        <Input
                            name="nome"
                            :default-value="tipo.nome"
                            required
                        />
                        <Input
                            name="sigla"
                            :default-value="tipo.sigla ?? ''"
                            maxlength="5"
                            placeholder="Sigla"
                        />
                        <select
                            name="nivel_prioridade"
                            :value="tipo.nivel_prioridade"
                            class="h-10 rounded-md border border-input bg-background px-2 text-sm"
                        >
                            <option
                                v-for="nivel in niveisPrioridade"
                                :key="nivel.value"
                                :value="nivel.value"
                            >
                                {{ nivel.label }}
                            </option>
                        </select>
                        <select
                            name="cor"
                            :value="tipo.cor"
                            class="h-10 rounded-md border border-input bg-background px-2 text-sm"
                        >
                            <option value="amber">Âmbar</option>
                            <option value="sky">Azul</option>
                            <option value="violet">Violeta</option>
                            <option value="emerald">Verde</option>
                            <option value="neutral">Neutro</option>
                        </select>
                        <Input
                            name="base_legal"
                            :default-value="tipo.base_legal ?? ''"
                            placeholder="Base legal"
                        />
                        <Input
                            name="ordem"
                            type="number"
                            min="0"
                            :default-value="tipo.ordem"
                            title="Ordem de exibição"
                        />
                    </div>
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div
                            class="flex flex-wrap items-center gap-4 text-xs text-muted-foreground"
                        >
                            <label class="flex items-center gap-1.5">
                                <input
                                    type="hidden"
                                    name="exige_comprovante"
                                    value="0"
                                />
                                <input
                                    type="checkbox"
                                    name="exige_comprovante"
                                    value="1"
                                    :checked="tipo.exige_comprovante"
                                />
                                Exige comprovante
                            </label>
                            <label class="flex items-center gap-1.5">
                                <input
                                    type="hidden"
                                    name="exibir_no_painel"
                                    value="0"
                                />
                                <input
                                    type="checkbox"
                                    name="exibir_no_painel"
                                    value="1"
                                    :checked="tipo.exibir_no_painel"
                                />
                                Exibir nome na TV pública
                            </label>
                            <label class="flex items-center gap-1.5">
                                <input type="hidden" name="ativo" value="0" />
                                <input
                                    type="checkbox"
                                    name="ativo"
                                    value="1"
                                    :checked="tipo.ativo"
                                />
                                Ativo
                            </label>
                        </div>
                        <div class="flex gap-2">
                            <input
                                type="hidden"
                                name="descricao"
                                :value="tipo.descricao ?? ''"
                            />
                            <Button size="sm" variant="outline">
                                <Save class="size-3.5" />
                                Salvar
                            </Button>
                            <Button
                                size="icon"
                                variant="destructive"
                                type="submit"
                                formmethod="post"
                                :formaction="
                                    TipoPrioridadeController.destroy(tipo.id)
                                        .url
                                "
                                name="_method"
                                value="delete"
                                aria-label="Remover tipo de prioridade"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </div>
                </Form>
            </div>
        </section>

        <!-- ABA: Guichês -->
        <section
            v-if="abaAtiva === 'guiches'"
            class="rounded-lg border bg-card p-4 text-card-foreground"
        >
            <h1 class="mb-1 text-xl font-semibold tracking-tight">
                Guichês de atendimento
            </h1>
            <p class="mb-4 text-sm text-muted-foreground">
                Deixe "Exclusivo" desmarcado para o modelo híbrido recomendado:
                o guichê dá preferência ao grupo escolhido, mas atende outra
                fila quando estiver ocioso.
            </p>

            <Form
                :action="GuicheController.store().url"
                method="post"
                reset-on-success
                class="grid gap-3 border-b pb-4 md:grid-cols-[1fr_5rem_8rem_1fr_1fr_auto]"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-1">
                    <Input name="nome" placeholder="Guichê 05" required />
                    <InputError :message="errors.nome" />
                </div>
                <Input
                    name="numero"
                    type="number"
                    min="1"
                    placeholder="Nº"
                    required
                />
                <select
                    name="status"
                    class="h-10 rounded-md border border-input bg-background px-2 text-sm"
                    value="ativo"
                >
                    <option
                        v-for="st in statusGuicheOpcoes"
                        :key="st.value"
                        :value="st.value"
                    >
                        {{ st.label }}
                    </option>
                </select>
                <select
                    name="grupo_atendimento_id"
                    class="h-10 rounded-md border border-input bg-background px-2 text-sm"
                >
                    <option value="">Todos os grupos</option>
                    <option
                        v-for="grupo in grupos"
                        :key="grupo.id"
                        :value="grupo.id"
                    >
                        {{ grupo.nome }}
                    </option>
                </select>
                <select
                    name="user_id"
                    class="h-10 rounded-md border border-input bg-background px-2 text-sm"
                >
                    <option value="">Sem atendente fixo</option>
                    <option
                        v-for="atendente in atendentes"
                        :key="atendente.id"
                        :value="atendente.id"
                    >
                        {{ atendente.name }}
                    </option>
                </select>
                <div class="flex items-center gap-2">
                    <input type="hidden" name="exclusivo_grupo" value="0" />
                    <input type="hidden" name="ativo" value="1" />
                    <Button :disabled="processing">Criar</Button>
                </div>
            </Form>

            <div class="mt-4 grid gap-2.5">
                <Form
                    v-for="guiche in guiches"
                    :key="guiche.id"
                    :action="GuicheController.update(guiche.id).url"
                    method="patch"
                    class="grid gap-3 rounded-lg border p-3"
                >
                    <div
                        class="grid gap-2 md:grid-cols-[1fr_5rem_8rem_1fr_1fr_auto]"
                    >
                        <Input
                            name="nome"
                            :default-value="guiche.nome"
                            required
                        />
                        <Input
                            name="numero"
                            type="number"
                            min="1"
                            :default-value="guiche.numero"
                            required
                        />
                        <select
                            name="status"
                            :value="guiche.status"
                            class="h-10 rounded-md border border-input bg-background px-2 text-sm"
                        >
                            <option
                                v-for="st in statusGuicheOpcoes"
                                :key="st.value"
                                :value="st.value"
                            >
                                {{ st.label }}
                            </option>
                        </select>
                        <select
                            name="grupo_atendimento_id"
                            :value="guiche.grupo_atendimento_id ?? ''"
                            class="h-10 rounded-md border border-input bg-background px-2 text-sm"
                        >
                            <option value="">Todos os grupos</option>
                            <option
                                v-for="grupo in grupos"
                                :key="grupo.id"
                                :value="grupo.id"
                            >
                                {{ grupo.nome }}
                            </option>
                        </select>
                        <select
                            name="user_id"
                            :value="guiche.user_id ?? ''"
                            class="h-10 rounded-md border border-input bg-background px-2 text-sm"
                        >
                            <option value="">Sem atendente fixo</option>
                            <option
                                v-for="atendente in atendentes"
                                :key="atendente.id"
                                :value="atendente.id"
                            >
                                {{ atendente.name }}
                            </option>
                        </select>
                        <StatusBadge :status="guiche.status" />
                    </div>
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div
                            class="flex flex-wrap items-center gap-4 text-xs text-muted-foreground"
                        >
                            <label class="flex items-center gap-1.5">
                                <input
                                    type="hidden"
                                    name="exclusivo_grupo"
                                    value="0"
                                />
                                <input
                                    type="checkbox"
                                    name="exclusivo_grupo"
                                    value="1"
                                    :checked="guiche.exclusivo_grupo"
                                />
                                Exclusivo deste grupo (sem transbordo)
                            </label>
                            <label class="flex items-center gap-1.5">
                                <input type="hidden" name="ativo" value="0" />
                                <input
                                    type="checkbox"
                                    name="ativo"
                                    value="1"
                                    :checked="guiche.ativo"
                                />
                                Ativo
                            </label>
                        </div>
                        <div class="flex gap-2">
                            <Button size="sm" variant="outline">
                                <Save class="size-3.5" />
                                Salvar
                            </Button>
                            <Button
                                size="icon"
                                variant="destructive"
                                type="submit"
                                formmethod="post"
                                :formaction="
                                    GuicheController.destroy(guiche.id).url
                                "
                                name="_method"
                                value="delete"
                                aria-label="Remover guichê"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </div>
                </Form>
            </div>
        </section>

        <!-- ABA: Configurações e Painel TV -->
        <section
            v-if="abaAtiva === 'configuracoes'"
            class="rounded-lg border bg-card p-4 text-card-foreground"
        >
            <h1 class="mb-1 text-xl font-semibold tracking-tight">
                Regras de fila e Painel Público (TV)
            </h1>
            <p class="mb-4 text-sm text-muted-foreground">
                A regra ativa mais recente controla o motor de chamadas, prazos
                de escalonamento e a exibição do painel de TV.
            </p>

            <div class="grid gap-4">
                <Form
                    v-for="cfg in configuracoes"
                    :key="cfg.id"
                    :action="
                        ConfiguracaoAtendimentoController.update(cfg.id).url
                    "
                    method="patch"
                    class="grid gap-4 rounded-xl border p-4"
                >
                    <div class="grid gap-3 md:grid-cols-3">
                        <div class="grid gap-1.5">
                            <Label :for="`cfg-${cfg.id}-nome`"
                                >Nome da regra</Label
                            >
                            <Input
                                :id="`cfg-${cfg.id}-nome`"
                                name="nome"
                                :default-value="cfg.nome"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label :for="`cfg-${cfg.id}-unidade`"
                                >Nome da unidade (TV / Totem)</Label
                            >
                            <Input
                                :id="`cfg-${cfg.id}-unidade`"
                                name="nome_unidade"
                                :default-value="cfg.nome_unidade"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label :for="`cfg-${cfg.id}-estrategia`"
                                >Estratégia da fila</Label
                            >
                            <select
                                :id="`cfg-${cfg.id}-estrategia`"
                                name="estrategia"
                                :value="cfg.estrategia"
                                class="h-10 rounded-md border border-input bg-background px-2 text-sm"
                            >
                                <option
                                    v-for="est in estrategias"
                                    :key="est.value"
                                    :value="est.value"
                                >
                                    {{ est.label }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-4">
                        <div class="grid gap-1.5">
                            <Label>Qtd. comum (ciclo)</Label>
                            <Input
                                name="quantidade_comum"
                                type="number"
                                min="0"
                                max="100"
                                :default-value="cfg.quantidade_comum"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Qtd. prioritária (ciclo)</Label>
                            <Input
                                name="quantidade_prioritaria"
                                type="number"
                                min="0"
                                max="100"
                                :default-value="cfg.quantidade_prioritaria"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Espera máx. comum (min)</Label>
                            <Input
                                name="tempo_maximo_espera_comum_minutos"
                                type="number"
                                min="0"
                                :default-value="
                                    cfg.tempo_maximo_espera_comum_minutos
                                "
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Escalonar prioritário (min)</Label>
                            <Input
                                name="tempo_maximo_espera_prioritario_minutos"
                                type="number"
                                min="0"
                                :default-value="
                                    cfg.tempo_maximo_espera_prioritario_minutos
                                "
                                required
                            />
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-5">
                        <div class="grid gap-1.5">
                            <Label>Rechamada sug. (seg)</Label>
                            <Input
                                name="tempo_rechamada_segundos"
                                type="number"
                                min="1"
                                :default-value="
                                    cfg.tempo_rechamada_segundos ?? ''
                                "
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Máx. rechamadas</Label>
                            <Input
                                name="maximo_rechamadas"
                                type="number"
                                min="1"
                                max="20"
                                :default-value="cfg.maximo_rechamadas"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Últimas chamadas (TV)</Label>
                            <Input
                                name="quantidade_ultimas_chamadas"
                                type="number"
                                min="1"
                                max="50"
                                :default-value="cfg.quantidade_ultimas_chamadas"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Atualização TV (seg)</Label>
                            <Input
                                name="intervalo_atualizacao_segundos"
                                type="number"
                                min="2"
                                max="60"
                                :default-value="
                                    cfg.intervalo_atualizacao_segundos
                                "
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Tema da TV</Label>
                            <select
                                name="tema_painel"
                                :value="cfg.tema_painel"
                                class="h-10 rounded-md border border-input bg-background px-2 text-sm"
                            >
                                <option value="escuro">
                                    Escuro (alto contraste)
                                </option>
                                <option value="claro">Claro</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid gap-1.5">
                        <Label>Mensagem institucional no rodapé da TV</Label>
                        <Input
                            name="mensagem_painel"
                            maxlength="255"
                            :default-value="cfg.mensagem_painel ?? ''"
                            placeholder="Ex.: Atendimento prioritário garantido conforme legislação vigente."
                        />
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-t pt-3"
                    >
                        <div
                            class="flex flex-wrap items-center gap-4 text-xs text-muted-foreground"
                        >
                            <label class="flex items-center gap-1.5">
                                <input
                                    type="hidden"
                                    name="usar_audio"
                                    value="0"
                                />
                                <input
                                    type="checkbox"
                                    name="usar_audio"
                                    value="1"
                                    :checked="cfg.usar_audio"
                                />
                                Áudio e voz (TTS) na TV
                            </label>
                            <label class="flex items-center gap-1.5">
                                <input
                                    type="hidden"
                                    name="exibir_fila_painel"
                                    value="0"
                                />
                                <input
                                    type="checkbox"
                                    name="exibir_fila_painel"
                                    value="1"
                                    :checked="cfg.exibir_fila_painel"
                                />
                                Exibir total da fila
                            </label>
                            <label class="flex items-center gap-1.5">
                                <input
                                    type="hidden"
                                    name="exibir_tempo_estimado_painel"
                                    value="0"
                                />
                                <input
                                    type="checkbox"
                                    name="exibir_tempo_estimado_painel"
                                    value="1"
                                    :checked="cfg.exibir_tempo_estimado_painel"
                                />
                                Exibir espera estimada
                            </label>
                            <label class="flex items-center gap-1.5">
                                <input
                                    type="hidden"
                                    name="permitir_rechamada_ausente"
                                    value="0"
                                />
                                <input
                                    type="checkbox"
                                    name="permitir_rechamada_ausente"
                                    value="1"
                                    :checked="cfg.permitir_rechamada_ausente"
                                />
                                Permitir rechamar ausente
                            </label>
                            <label
                                class="flex items-center gap-1.5 font-medium text-foreground"
                            >
                                <input type="hidden" name="ativo" value="0" />
                                <input
                                    type="checkbox"
                                    name="ativo"
                                    value="1"
                                    :checked="cfg.ativo"
                                />
                                Regra ativa
                            </label>
                        </div>

                        <div class="flex gap-2">
                            <Button size="sm">
                                <Save class="size-3.5" />
                                Salvar regra
                            </Button>
                            <Button
                                size="icon"
                                variant="destructive"
                                type="submit"
                                formmethod="post"
                                :formaction="
                                    ConfiguracaoAtendimentoController.destroy(
                                        cfg.id,
                                    ).url
                                "
                                name="_method"
                                value="delete"
                                aria-label="Remover configuração"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </div>
                </Form>

                <div class="rounded-xl border border-dashed p-4">
                    <h2 class="mb-3 text-sm font-semibold">
                        Referência das estratégias disponíveis
                    </h2>
                    <div class="grid gap-2 md:grid-cols-2">
                        <div
                            v-for="est in estrategias"
                            :key="est.value"
                            class="rounded-lg border bg-muted/30 p-3 text-xs"
                        >
                            <div class="font-semibold">{{ est.label }}</div>
                            <p class="mt-1 text-muted-foreground">
                                {{ est.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
