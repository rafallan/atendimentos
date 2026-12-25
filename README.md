# Sistema de Atendimentos — Gestão de Filas e Prioridades

Sistema web completo para gestão de filas, emissão de senhas, chamadas em guichês, painel público para TV e acompanhamento de SLA, desenvolvido para **órgãos públicos, bancos e empresas** com grande volume diário de atendimento e **aderente à legislação brasileira de atendimento prioritário**.

![Painel Público (TV)](docs/images/painel-publico.svg)

---

## Sumário

- [Propósito do sistema](#propósito-do-sistema)
- [Demonstração das telas](#demonstração-das-telas)
- [Funcionalidades](#funcionalidades)
- [Prioridades legais brasileiras](#prioridades-legais-brasileiras)
- [Estratégias do motor de fila](#estratégias-do-motor-de-fila)
- [Perfis de acesso e credenciais](#perfis-de-acesso-e-credenciais)
- [Stack de desenvolvimento](#stack-de-desenvolvimento)
- [Principais rotas](#principais-rotas)
- [Requisitos e instalação](#requisitos-e-instalação)
- [Seeder demonstrativo](#seeder-demonstrativo)
- [Testes e qualidade de código](#testes-e-qualidade-de-código)
- [Segurança e LGPD](#segurança-e-lgpd)
- [Estrutura de dados e status](#estrutura-de-dados-e-status)
- [Comandos Artisan e agendamento](#comandos-artisan-e-agendamento)

---

## Propósito do sistema

Organizar o fluxo completo de atendimento presencial — da retirada da senha até o encerramento e a medição de SLA — garantindo:

- **Conformidade legal:** hierarquia correta entre **Especial 80+**, **Prioridade Legal**, **Doador de Sangue (120 dias)** e **Comum**.
- **Eficiência operacional:** modelo híbrido em que guichês preferenciais atendem outras filas quando ociosos, evitando filas paradas e subutilização de equipe.
- **Transparência para o cidadão:** painel de TV de alto contraste com anúncio por voz (`pt-BR`), comprovante térmico (`58mm/80mm`) e acompanhamento em tempo real pelo celular.
- **Gestão baseada em dados:** indicadores diários de TME (espera), TMA (atendimento), taxa de ausência, volume por hora e produtividade por guichê.

---

## Demonstração das telas

### Painel Público para TV (`/painel-publico`)
Layout widescreen 16:9 de alto contraste (tema escuro/claro), atualização automática via `usePoll`, destaque animado para novas chamadas e rechamadas, grade com a situação de todos os guichês, histórico sem duplicatas, relógio em tempo real, modo tela cheia com Wake Lock, filtro por setor (`?grupo=P`) e campainha + síntese de voz (`pt-BR`).

![Painel Público (TV)](docs/images/painel-publico.svg)

### Emissão de Senhas / Totem (`/senhas`)
Interface otimizada para toque com seleção de serviço e prioridade legal, roteamento automático, comprovante pronto para impressão térmica (`58mm/80mm` via `@media print`) e link seguro para acompanhamento mobile. Quando acessada por usuário autenticado, mantém o menu lateral administrativo; visitantes (ou `/senhas?totem=1`) visualizam em tela cheia.

![Emissão de Senha](docs/images/emitir-senha.svg)

### Painel de Atendimento (`/painel-atendimento`)
Estação do atendente com seleção de guichê, pausa com motivo, atalhos de teclado (`F2` Chamar, `F3` Repetir, `F4` Iniciar), cronômetros de espera/atendimento, controle de rechamadas, transferência entre setores, lista de ausentes recentes e fila ordenada **exatamente** conforme a próxima chamada do motor.

![Painel de Atendimento](docs/images/painel-atendimento.svg)

### Dashboard de SLA (`/dashboard`)
Visão operacional do dia com KPIs de fila, TME, TMA, taxa de ausência, gráfico de chamadas por hora, distribuição por nível legal de prioridade, produtividade por guichê e histórico recente.

![Dashboard de SLA](docs/images/dashboard-sla.svg)

> *Nota: as prévias acima em `docs/images/*.svg` ilustram fielmente o layout e o cenário gerado pelo `AtendimentoDemoSeeder`. Você pode substituí-las a qualquer momento por capturas reais do navegador mantendo os mesmos nomes de arquivo.*

---

## Funcionalidades

- **Totem / Emissão pública (`/senhas`)** com roteamento automático por prioridade, impressão térmica e link de acompanhamento mobile.
- **Acompanhamento pelo celular (`/acompanhar/{token}`)** com atualização automática, posição na fila, tempo estimado, alerta vibratório ao ser chamado e cancelamento seguro da própria senha.
- **Painel Público TV (`/painel-publico`)** com chamada em destaque, todos os guichês ativos/pausados, últimas chamadas sem duplicatas, aviso institucional no rodapé, filtro por setor, áudio Web Audio + voz TTS `pt-BR`.
- **Painel de Atendimento (`/painel-atendimento`)** com atalhos `F2`/`F3`/`F4`, pausa com motivo, transferência entre grupos, marcação/rechamada de ausentes, alerta de máximo de rechamadas e cancelamento de senhas.
- **Cadastros em abas (`/grupos-atendimento`)** (somente `admin`) para grupos/serviços, tipos de prioridade, guichês (afinidade ou exclusivo) e regras da fila/TV.
- **Dashboard de SLA (`/dashboard`)** com TME, TMA, taxa de ausência, volume por hora e produtividade por guichê.
- **Documentação interna (`/documentacao`)** acessível pelo menu para usuários autenticados.
- **Expiração diária automática** de senhas pendentes de dias anteriores (`atendimento:encerrar-dia`).

---

## Prioridades legais brasileiras

A hierarquia é controlada pelo enum [`NivelPrioridade`](app/Enums/NivelPrioridade.php) e configurável em **Cadastros → Tipos de prioridade**:

| Nível | Categoria | Base legal | Regra de fila |
| --- | --- | --- | --- |
| **1** | **Especial (80+)** | Estatuto da Pessoa Idosa — Lei nº 10.741/2003 (alterada pela Lei nº 13.466/2017) | Passa à frente inclusive dos demais prioritários |
| **2** | **Prioridade legal** | Lei nº 10.048/2000, Lei nº 12.764/2012 (TEA), Lei nº 13.146/2015 (LBI) e Lei nº 14.626/2023 | Idoso (60–79), PcD, Autista (TEA), Gestante, Lactante, Criança de colo, Mobilidade reduzida e Obeso |
| **3** | **Subsequente (Doador)** | Lei nº 14.626/2023 | Doador de sangue (comprovante válido por 120 dias): após níveis 1 e 2, antes da fila comum |
| **4** | **Geral (Comum)** | — | Ordem de chegada, com proteção contra espera excessiva (*aging*) |

> O tipo **Policial** é mantido desativado por padrão no seeder — ative em Cadastros apenas se houver legislação estadual/municipal ou política interna aplicável.

---

## Estratégias do motor de fila

Configurável em **Cadastros → Regras e Painel TV** (enum [`EstrategiaFila`](app/Enums/EstrategiaFila.php)):

| Estratégia | Comportamento |
| --- | --- |
| **`hibrido_com_afinidade`** *(padrão)* | Guichês têm preferência por um grupo (ex.: Guichê 04 para Prioritário). Se a fila preferencial estiver vazia, atendem outra fila automaticamente para não ficar ociosos. Prioridade 80+ é atendida imediatamente e prioritários em atraso são escalonados para outros guichês. |
| **`alternancia`** | Intercala comuns e prioritárias na proporção `quantidade_comum : quantidade_prioritaria` (ex.: `2:1`, `1:1`, `2:2`), **ignorando repetições** para não distorcer o ciclo. |
| **`prioridade_absoluta`** | Chama sempre o maior nível legal disponível (`1 → 2 → 3 → 4`), respeitando o tempo máximo de espera (*aging*) da fila comum. |
| **`ordem_chegada`** | Atende estritamente por ordem de emissão (FIFO), indicado para triagens ou serviços sem fila preferencial aplicável. |

Guichês também podem ser marcados como **exclusivos** (`exclusivo_grupo = true`) quando necessário (ex.: atendimento assistido 80+, rampa de acessibilidade ou serviço específico).

---

## Perfis de acesso e credenciais

O controle de acesso utiliza o enum [`UserTipo`](app/Enums/UserTipo.php) e Policies em `app/Policies/`:

| Perfil | Permissões |
| --- | --- |
| **Visitante / Cidadão** *(sem login)* | Emitir senha (`/senhas`), acompanhar pelo celular (`/acompanhar/{token}`), cancelar apenas a própria senha via token e visualizar o painel público (`/painel-publico`). |
| **Atendente (`atendente`)** | Acessar Dashboard, Painel de Atendimento (selecionar guichê, pausar, chamar, repetir, iniciar, marcar ausente, rechamar ausente, transferir, cancelar e finalizar atendimentos do próprio guichê) e Documentação. |
| **Administrador (`admin`)** | Tudo que o atendente acessa + módulo completo de **Cadastros** (grupos/serviços, tipos de prioridade, guichês e configurações de fila/TV). |

### Credenciais padrão após rodar os seeders

**Seeder base (`DatabaseSeeder` / `AtendimentoSeeder`):**
- **Admin:** `test@example.com` / `password`

**Seeder demonstrativo (`AtendimentoDemoSeeder`):**
- **Admin:** `elena.rocha@atendimentos.local` / `password`
- **Atendentes:** `ana.souza@atendimentos.local`, `bruno.lima@atendimentos.local`, `carla.mendes@atendimentos.local`, `diego.alves@atendimentos.local`, `felipe.costa@atendimentos.local` (todos com senha `password`)

---

## Stack de desenvolvimento

### Back-end
- **PHP** 8.3+ (testado em 8.5)
- **Laravel** 13
- **Laravel Fortify** (autenticação, 2FA e passkeys)
- **Laravel Wayfinder** (rotas e actions tipadas em TypeScript)
- **Inertia Laravel** v3
- **MySQL** (compatível com SQLite nos testes)

### Front-end
- **Vue.js** 3 + TypeScript
- **Inertia.js** v3 (`<Form>`, `usePoll`, flash toasts)
- **Tailwind CSS** v4 + Reka UI
- **Lucide Icons** (`@lucide/vue`)
- **Vite**

### Qualidade e testes
- **Pest** 4
- **Larastan / PHPStan** (nível 7)
- **Laravel Pint**
- **ESLint**, **Prettier** e **vue-tsc**

---

## Principais rotas

| Rota | Acesso | Descrição |
| --- | --- | --- |
| `/` | Público | Página inicial |
| `/senhas` | Público / Admin | Emissão de senha (com sidebar se logado; tela cheia se visitante ou `?totem=1`) |
| `/acompanhar/{token}` | Público | Acompanhamento mobile e cancelamento da própria senha |
| `/painel-publico` | Público | Painel de TV (aceita filtro `?grupo=P`) |
| `/login` | Público | Login administrativo |
| `/dashboard` | Autenticado | Métricas diárias de SLA, gráfico por hora e produtividade |
| `/painel-atendimento` | Autenticado | Estação de chamada e atendimento do guichê |
| `/grupos-atendimento` | Admin | Cadastros em abas (grupos, prioridades, guichês e regras/TV) |
| `/documentacao` | Autenticado | Documentação técnica e operacional interna |

---

## Requisitos e instalação

Pré-requisitos: **PHP 8.3+**, **Composer**, **Node.js / npm** e **MySQL**.

```bash
git clone <url-do-repositorio>
cd atendimentos

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Configure o banco no `.env`:

```env
APP_NAME="Atendimentos"
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=atendimentos
DB_USERNAME=root
DB_PASSWORD=root
```

Crie o banco no MySQL:

```sql
CREATE DATABASE atendimentos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Execute as migrations e o seeder base:

```bash
php artisan migrate --seed
```

### Executando em desenvolvimento

```bash
composer run dev
```

Ou separadamente:

```bash
php artisan serve --host=127.0.0.1 --port=8000
npm run dev
```

Para build de produção (lembre-se de remover `public/hot` caso não esteja rodando o `npm run dev`):

```bash
npm run build
```

---

## Seeder demonstrativo

Para testar rapidamente o sistema cheio — com **6 guichês** (geral, preferência prioritária com transbordo, exclusivo 80+ e pausado), **6 usuários** e **29 senhas** cobrindo **todos os públicos legais** e **todos os 7 status** — execute:

```bash
php artisan db:seed --class=AtendimentoDemoSeeder
```

O seeder é **idempotente**: pode ser executado repetidamente sem duplicar registros.

---

## Testes e qualidade de código

```bash
# Testes Pest (em SQLite em memória, se MySQL de teste não estiver ativo)
php artisan test --compact
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --compact

# Análise estática PHP (PHPStan nível 7)
composer run types:check

# Formatação PHP (Laravel Pint)
vendor/bin/pint

# Front-end: tipos, lint, formatação e build
npm run types:check
npm run lint:check
npm run format:check
npm run build
```

---

## Segurança e LGPD

- **Policies dedicadas** para grupos, tipos de prioridade, guichês, configurações, senhas e atendimentos.
- **Cancelamento público seguro:** a rota `DELETE /senhas/{id}` não existe mais; o cidadão só pode cancelar a própria senha usando o `token` aleatório de 32 caracteres (`/acompanhar/{token}/cancelar`).
- **Rate limiting (`throttle`)** nas rotas públicas de emissão e cancelamento.
- **Privacidade na TV (LGPD):** por padrão, o painel público exibe apenas o nível neutro (`Especial 80+`, `Prioritário`, `Prioritário (Doador)`, `Comum`). O motivo específico só aparece na TV se `exibir_no_painel` estiver marcado no tipo de prioridade.
- **Transações com `lockForUpdate()`** para evitar duplicidade de numeração ou duas chamadas simultâneas da mesma senha.

---

## Estrutura de dados e status

Principais tabelas:

- `users`: administradores e atendentes (`tipo`, `ativo`).
- `grupos_atendimento`: filas/serviços (`prefixo`, `eh_prioritario`, `nivel_prioridade`, `prioridade`, `ativo`).
- `tipos_prioridade`: categorias legais (`nivel_prioridade`, `sigla`, `cor`, `exige_comprovante`, `exibir_no_painel`, `base_legal`, `ordem`).
- `guiches`: pontos de atendimento (`status`, `motivo_pausa`, `grupo_atendimento_id`, `exclusivo_grupo`, `ativo`).
- `senhas`: entradas da fila (`codigo`, `token`, `nivel_prioridade`, `status`, `rechamadas_count`, `origem_guiche_id`, `observacao_triagem`).
- `chamadas`: histórico de chamadas originais e repetições (`tipo`: `chamada` / `repeticao`).
- `atendimentos`: registro efetivo (`iniciado_em`, `finalizado_em`, `status`, `observacao`).
- `configuracoes_atendimento`: estratégia da fila, proporção N:M, limites de espera/rechamada e ajustes visuais/áudio da TV.

Status possíveis da senha ([`SenhaStatus`](app/Enums/SenhaStatus.php)):
`aguardando` · `chamada` · `atendendo` · `finalizada` · `ausente` · `cancelada` · `expirada`

---

## Comandos Artisan e agendamento

```bash
# Encerra senhas pendentes (aguardando/chamada) de dias anteriores como expirada
php artisan atendimento:encerrar-dia
```

Agendado diariamente às `00:05` em [`routes/console.php`](routes/console.php). Em produção, certifique-se de configurar o cron do scheduler do Laravel (`php artisan schedule:run`).
