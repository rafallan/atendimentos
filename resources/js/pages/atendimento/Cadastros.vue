<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Save, Trash2 } from '@lucide/vue';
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
    ativo: boolean;
};

type TipoPrioridade = {
    id: number;
    nome: string;
    descricao: string | null;
    ativo: boolean;
};

type Guiche = {
    id: number;
    nome: string;
    numero: number;
    status: string;
    grupo_atendimento_id: number | null;
    user_id: number | null;
    ativo: boolean;
    grupo_atendimento?: { nome: string } | null;
    user?: { name: string } | null;
};

type Configuracao = {
    id: number;
    nome: string;
    quantidade_comum: number;
    quantidade_prioritaria: number;
    tempo_rechamada_segundos: number | null;
    quantidade_ultimas_chamadas: number;
    usar_audio: boolean;
    ativo: boolean;
};

type Atendente = {
    id: number;
    name: string;
};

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
    atendentes: Atendente[];
}>();
</script>

<template>
    <Head title="Cadastros" />

    <div class="grid gap-4 p-4">
        <section class="rounded-lg border bg-card p-4 text-card-foreground">
            <h1 class="mb-4 text-xl font-semibold tracking-normal">Grupos de atendimento</h1>

            <Form
                :action="GrupoAtendimentoController.store().url"
                method="post"
                class="grid gap-3 border-b pb-4 md:grid-cols-[1fr_7rem_7rem_7rem_auto]"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="grupo-nome">Nome</Label>
                    <Input id="grupo-nome" name="nome" required />
                    <InputError :message="errors.nome" />
                </div>
                <div class="grid gap-2">
                    <Label for="grupo-prefixo">Prefixo</Label>
                    <Input id="grupo-prefixo" name="prefixo" maxlength="5" required />
                    <InputError :message="errors.prefixo" />
                </div>
                <div class="grid gap-2">
                    <Label for="grupo-prioridade">Prioridade</Label>
                    <Input id="grupo-prioridade" name="prioridade" type="number" min="1" value="1" required />
                </div>
                <div class="grid gap-2">
                    <Label for="grupo-peso">Peso</Label>
                    <Input id="grupo-peso" name="peso_chamada" type="number" min="1" value="1" required />
                </div>
                <div class="flex items-end">
                    <input type="hidden" name="ativo" value="0" />
                    <input type="hidden" name="descricao" value="" />
                    <Button :disabled="processing">Criar</Button>
                </div>
            </Form>

            <div class="mt-4 overflow-x-auto">
                <div class="grid min-w-[760px] gap-3">
                    <Form
                        v-for="grupo in grupos"
                        :key="grupo.id"
                        :action="GrupoAtendimentoController.update(grupo.id).url"
                        method="patch"
                        class="grid gap-3 rounded-lg border p-3 md:grid-cols-[1fr_7rem_7rem_7rem_6rem_auto]"
                    >
                        <div class="grid gap-2">
                            <Label :for="`grupo-${grupo.id}-nome`">Nome</Label>
                            <Input :id="`grupo-${grupo.id}-nome`" name="nome" :default-value="grupo.nome" required />
                        </div>
                        <div class="grid gap-2">
                            <Label :for="`grupo-${grupo.id}-prefixo`">Prefixo</Label>
                            <Input :id="`grupo-${grupo.id}-prefixo`" name="prefixo" :default-value="grupo.prefixo" maxlength="5" required />
                        </div>
                        <div class="grid gap-2">
                            <Label :for="`grupo-${grupo.id}-prioridade`">Prioridade</Label>
                            <Input :id="`grupo-${grupo.id}-prioridade`" name="prioridade" type="number" min="1" :default-value="grupo.prioridade" required />
                        </div>
                        <div class="grid gap-2">
                            <Label :for="`grupo-${grupo.id}-peso`">Peso</Label>
                            <Input :id="`grupo-${grupo.id}-peso`" name="peso_chamada" type="number" min="1" :default-value="grupo.peso_chamada" required />
                        </div>
                        <div class="grid gap-2">
                            <Label :for="`grupo-${grupo.id}-ativo`">Status</Label>
                            <label class="flex h-10 items-center gap-2 text-muted-foreground">
                                <input :id="`grupo-${grupo.id}-ativo`" type="checkbox" name="ativo" value="1" :checked="grupo.ativo" />
                                Ativo
                            </label>
                        </div>
                        <div class="flex items-end justify-end gap-2">
                            <input type="hidden" name="descricao" :value="grupo.descricao ?? ''" />
                            <Button size="icon" variant="outline" aria-label="Salvar">
                                <Save class="size-4" />
                            </Button>
                            <Button
                                size="icon"
                                variant="destructive"
                                type="submit"
                                formmethod="post"
                                :formaction="GrupoAtendimentoController.destroy(grupo.id).url"
                                name="_method"
                                value="delete"
                                aria-label="Remover"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </Form>
                </div>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-lg border bg-card p-4 text-card-foreground">
                <h2 class="mb-4 text-lg font-semibold tracking-normal">Tipos de prioridade</h2>
                <Form
                    :action="TipoPrioridadeController.store().url"
                    method="post"
                    class="mb-4 grid gap-3 sm:grid-cols-[1fr_auto]"
                >
                    <div class="grid gap-2">
                        <Label for="prioridade-nome">Nome</Label>
                        <Input id="prioridade-nome" name="nome" required />
                    </div>
                    <div class="flex items-end">
                        <input type="hidden" name="descricao" value="" />
                        <input type="hidden" name="ativo" value="1" />
                        <Button>Criar</Button>
                    </div>
                </Form>

                <div class="grid gap-2">
                    <Form
                        v-for="tipoPrioridade in tiposPrioridade"
                        :key="tipoPrioridade.id"
                        :action="TipoPrioridadeController.update(tipoPrioridade.id).url"
                        method="patch"
                        class="grid grid-cols-[1fr_6rem_auto] items-center gap-2 rounded-lg border p-2"
                    >
                        <Input name="nome" :default-value="tipoPrioridade.nome" required />
                        <label class="flex items-center gap-2 text-sm text-muted-foreground">
                            <input type="checkbox" name="ativo" value="1" :checked="tipoPrioridade.ativo" />
                            Ativo
                        </label>
                        <div class="flex justify-end gap-2">
                            <input type="hidden" name="descricao" :value="tipoPrioridade.descricao ?? ''" />
                            <Button size="icon" variant="outline" aria-label="Salvar">
                                <Save class="size-4" />
                            </Button>
                            <Button
                                size="icon"
                                variant="destructive"
                                type="submit"
                                formmethod="post"
                                :formaction="TipoPrioridadeController.destroy(tipoPrioridade.id).url"
                                name="_method"
                                value="delete"
                                aria-label="Remover"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </Form>
                </div>
            </div>

            <div class="rounded-lg border bg-card p-4 text-card-foreground">
                <h2 class="mb-4 text-lg font-semibold tracking-normal">Configuracoes</h2>
                <Form
                    :action="ConfiguracaoAtendimentoController.store().url"
                    method="post"
                    class="mb-4 grid gap-3 sm:grid-cols-2"
                >
                    <div class="grid gap-2">
                        <Label for="configuracao-nome">Nome</Label>
                        <Input id="configuracao-nome" name="nome" required />
                    </div>
                    <div class="grid gap-2">
                        <Label for="configuracao-comum">Qtd. comum</Label>
                        <Input id="configuracao-comum" name="quantidade_comum" type="number" min="1" value="2" required />
                    </div>
                    <div class="grid gap-2">
                        <Label for="configuracao-prioritaria">Qtd. prioritaria</Label>
                        <Input id="configuracao-prioritaria" name="quantidade_prioritaria" type="number" min="1" value="1" required />
                    </div>
                    <div class="grid gap-2">
                        <Label for="configuracao-rechamada">Rechamada seg.</Label>
                        <Input id="configuracao-rechamada" name="tempo_rechamada_segundos" type="number" min="1" value="30" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="configuracao-ultimas">Ultimas chamadas</Label>
                        <Input id="configuracao-ultimas" name="quantidade_ultimas_chamadas" type="number" min="1" value="5" required />
                    </div>
                    <div class="grid gap-2">
                        <Label for="configuracao-audio">Audio</Label>
                        <div class="flex h-10 items-center justify-between gap-3">
                            <label class="flex items-center gap-2 text-sm text-muted-foreground">
                                <input id="configuracao-audio" type="checkbox" name="usar_audio" value="1" checked />
                                Habilitado
                            </label>
                            <input type="hidden" name="ativo" value="1" />
                            <Button>Criar</Button>
                        </div>
                    </div>
                </Form>

                <div class="grid gap-2">
                    <Form
                        v-for="configuracao in configuracoes"
                        :key="configuracao.id"
                        :action="ConfiguracaoAtendimentoController.update(configuracao.id).url"
                        method="patch"
                        class="grid gap-2 rounded-lg border p-3"
                    >
                        <div class="grid gap-2 sm:grid-cols-3">
                            <div class="grid gap-2">
                                <Label :for="`configuracao-${configuracao.id}-nome`">Nome</Label>
                                <Input :id="`configuracao-${configuracao.id}-nome`" name="nome" :default-value="configuracao.nome" required />
                            </div>
                            <div class="grid gap-2">
                                <Label :for="`configuracao-${configuracao.id}-comum`">Qtd. comum</Label>
                                <Input :id="`configuracao-${configuracao.id}-comum`" name="quantidade_comum" type="number" min="1" :default-value="configuracao.quantidade_comum" required />
                            </div>
                            <div class="grid gap-2">
                                <Label :for="`configuracao-${configuracao.id}-prioritaria`">Qtd. prioritaria</Label>
                                <Input :id="`configuracao-${configuracao.id}-prioritaria`" name="quantidade_prioritaria" type="number" min="1" :default-value="configuracao.quantidade_prioritaria" required />
                            </div>
                            <div class="grid gap-2">
                                <Label :for="`configuracao-${configuracao.id}-rechamada`">Rechamada seg.</Label>
                                <Input :id="`configuracao-${configuracao.id}-rechamada`" name="tempo_rechamada_segundos" type="number" min="1" :default-value="configuracao.tempo_rechamada_segundos ?? ''" />
                            </div>
                            <div class="grid gap-2">
                                <Label :for="`configuracao-${configuracao.id}-ultimas`">Ultimas chamadas</Label>
                                <Input :id="`configuracao-${configuracao.id}-ultimas`" name="quantidade_ultimas_chamadas" type="number" min="1" :default-value="configuracao.quantidade_ultimas_chamadas" required />
                            </div>
                            <div class="grid gap-2">
                                <Label :for="`configuracao-${configuracao.id}-audio`">Audio / status</Label>
                                <div class="flex h-10 items-center justify-between gap-3">
                                    <label class="flex items-center gap-2 text-sm text-muted-foreground">
                                        <input :id="`configuracao-${configuracao.id}-audio`" type="checkbox" name="usar_audio" value="1" :checked="configuracao.usar_audio" />
                                        Audio
                                    </label>
                                    <label class="flex items-center gap-2 text-sm text-muted-foreground">
                                        <input type="checkbox" name="ativo" value="1" :checked="configuracao.ativo" />
                                        Ativo
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2">
                            <Button size="icon" variant="outline" aria-label="Salvar">
                                <Save class="size-4" />
                            </Button>
                            <Button
                                size="icon"
                                variant="destructive"
                                type="submit"
                                formmethod="post"
                                :formaction="ConfiguracaoAtendimentoController.destroy(configuracao.id).url"
                                name="_method"
                                value="delete"
                                aria-label="Remover"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </Form>
                </div>
            </div>
        </section>

        <section class="rounded-lg border bg-card p-4 text-card-foreground">
            <h2 class="mb-4 text-lg font-semibold tracking-normal">Guiches</h2>

            <Form
                :action="GuicheController.store().url"
                method="post"
                class="grid gap-3 border-b pb-4 md:grid-cols-[1fr_6rem_9rem_1fr_1fr_auto]"
            >
                <Input name="nome" placeholder="Nome" required />
                <Input name="numero" type="number" min="1" placeholder="Numero" required />
                <select name="status" class="h-10 rounded-md border border-input bg-background px-3 text-sm">
                    <option value="ativo">Ativo</option>
                    <option value="inativo">Inativo</option>
                    <option value="pausado">Pausado</option>
                </select>
                <select name="grupo_atendimento_id" class="h-10 rounded-md border border-input bg-background px-3 text-sm">
                    <option value="">Todos grupos</option>
                    <option v-for="grupo in grupos" :key="grupo.id" :value="grupo.id">{{ grupo.nome }}</option>
                </select>
                <select name="user_id" class="h-10 rounded-md border border-input bg-background px-3 text-sm">
                    <option value="">Sem atendente</option>
                    <option v-for="atendente in atendentes" :key="atendente.id" :value="atendente.id">{{ atendente.name }}</option>
                </select>
                <div class="flex items-center justify-end">
                    <input type="hidden" name="ativo" value="1" />
                    <Button>Criar</Button>
                </div>
            </Form>

            <div class="mt-4 grid gap-2">
                <Form
                    v-for="guiche in guiches"
                    :key="guiche.id"
                    :action="GuicheController.update(guiche.id).url"
                    method="patch"
                    class="grid gap-2 rounded-lg border p-3 md:grid-cols-[1fr_6rem_9rem_1fr_1fr_6rem_auto]"
                >
                    <Input name="nome" :default-value="guiche.nome" required />
                    <Input name="numero" type="number" min="1" :default-value="guiche.numero" required />
                    <select name="status" class="h-10 rounded-md border border-input bg-background px-3 text-sm" :default-value="guiche.status">
                        <option value="ativo">Ativo</option>
                        <option value="inativo">Inativo</option>
                        <option value="pausado">Pausado</option>
                    </select>
                    <select name="grupo_atendimento_id" class="h-10 rounded-md border border-input bg-background px-3 text-sm" :default-value="guiche.grupo_atendimento_id ?? ''">
                        <option value="">Todos grupos</option>
                        <option v-for="grupo in grupos" :key="grupo.id" :value="grupo.id">{{ grupo.nome }}</option>
                    </select>
                    <select name="user_id" class="h-10 rounded-md border border-input bg-background px-3 text-sm" :default-value="guiche.user_id ?? ''">
                        <option value="">Sem atendente</option>
                        <option v-for="atendente in atendentes" :key="atendente.id" :value="atendente.id">{{ atendente.name }}</option>
                    </select>
                    <StatusBadge :status="guiche.status" />
                    <div class="flex justify-end gap-2">
                        <label class="sr-only">
                            Ativo
                            <input type="checkbox" name="ativo" value="1" :checked="guiche.ativo" />
                        </label>
                        <Button size="icon" variant="outline" aria-label="Salvar">
                            <Save class="size-4" />
                        </Button>
                        <Button
                            size="icon"
                            variant="destructive"
                            type="submit"
                            formmethod="post"
                            :formaction="GuicheController.destroy(guiche.id).url"
                            name="_method"
                            value="delete"
                            aria-label="Remover"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </Form>
            </div>
        </section>
    </div>
</template>
