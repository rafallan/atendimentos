# Sistema de Atendimentos

Sistema web para gerenciamento de filas, senhas, guiches e atendimentos. A aplicacao permite emitir senhas comuns e prioritarias, chamar pessoas em guiches, exibir chamadas em um painel publico e registrar o atendimento efetivo ate a finalizacao.

## Sobre o projeto

Este sistema foi desenvolvido para organizar fluxos de atendimento presencial com separacao entre:

- emissao de senha;
- fila de espera;
- chamada no guiche;
- repeticao de chamada;
- inicio do atendimento;
- finalizacao, ausencia ou cancelamento;
- painel publico de chamadas;
- cadastros administrativos;
- documentacao interna do sistema.

A regra inicial de chamada segue a configuracao padrao de **2 senhas comuns para 1 senha prioritaria**. Se uma das filas estiver vazia, o sistema continua chamando a fila que possui senhas aguardando.

## Funcionalidades

- Home publica com acesso rapido ao sistema.
- Emissao publica de senhas.
- Painel publico com chamada atual e ultimas chamadas.
- Autenticacao administrativa.
- Dashboard com metricas do dia.
- Painel do atendente para selecionar guiche, chamar, repetir, iniciar e finalizar atendimentos.
- Cadastros de grupos de atendimento.
- Cadastros de tipos de prioridade.
- Cadastros de guiches.
- Configuracoes de alternancia da fila.
- Documentacao interna acessivel pelo menu.

## Stack de desenvolvimento

### Back-end

- PHP 8.3 ou superior
- Laravel 13
- Laravel Fortify
- Laravel Wayfinder
- Inertia Laravel 3
- MySQL

### Front-end

- Vue.js 3
- Inertia.js 3
- Tailwind CSS 4
- Vite
- Lucide Icons

### Qualidade e testes

- Pest 4
- PHPStan / Larastan
- Laravel Pint
- ESLint
- Vue TSC
- Prettier

## Principais rotas

| Rota | Descricao |
| --- | --- |
| `/` | Home publica do sistema |
| `/senhas` | Emissao de senha |
| `/painel-publico` | Painel publico de chamadas |
| `/login` | Login administrativo |
| `/dashboard` | Dashboard autenticado |
| `/painel-atendimento` | Painel do atendente |
| `/grupos-atendimento` | Cadastros administrativos |
| `/documentacao` | Documentacao interna do sistema |

## Requisitos

Antes de instalar, tenha disponivel:

- PHP 8.3 ou superior
- Composer
- Node.js e npm
- MySQL

## Instalacao

Clone o repositorio:

```bash
git clone <url-do-repositorio>
cd atendimentos
```

Instale as dependencias PHP:

```bash
composer install
```

Instale as dependencias JavaScript:

```bash
npm install
```

Crie o arquivo de ambiente:

```bash
cp .env.example .env
```

Gere a chave da aplicacao:

```bash
php artisan key:generate
```

Configure o banco MySQL no `.env`:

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

Crie o banco de dados no MySQL:

```sql
CREATE DATABASE atendimentos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Execute as migrations e seeders:

```bash
php artisan migrate --seed
```

O seeder cria dados iniciais de grupos, prioridades, guiches, configuracao padrao e usuario administrativo.

Usuario inicial:

```txt
E-mail: test@example.com
Senha: password
```

## Rodando em desenvolvimento

Voce pode subir tudo pelo script do Composer:

```bash
composer run dev
```

Ou rodar os servidores separadamente.

Servidor Laravel:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Servidor Vite:

```bash
npm run dev
```

Se a porta padrao do Vite estiver ocupada, use outra porta:

```bash
npm run dev -- --host 127.0.0.1 --port 5174
```

Acesse:

```txt
http://127.0.0.1:8000
```

## Rodando testes e validacoes

Testes PHP:

```bash
php artisan test --compact
```

Analise estatica PHP:

```bash
composer run types:check
```

Formatacao PHP:

```bash
vendor/bin/pint
```

Typecheck do Vue:

```bash
npm run types:check
```

Lint do front-end:

```bash
npm run lint:check
```

Build de producao:

```bash
npm run build
```

## Estrutura de dados

As principais tabelas do sistema sao:

- `users`: usuarios administrativos e atendentes.
- `grupos_atendimento`: grupos de fila, como comum e prioritario.
- `tipos_prioridade`: motivos de prioridade.
- `guiches`: pontos de atendimento.
- `senhas`: senhas emitidas para a fila.
- `chamadas`: historico de chamadas e repeticoes.
- `atendimentos`: atendimento efetivo.
- `configuracoes_atendimento`: regras de alternancia e comportamento do painel.

## Fluxo principal

1. A pessoa acessa `/senhas` e emite uma senha.
2. A senha entra na fila com status `aguardando`.
3. O atendente acessa `/painel-atendimento` e seleciona um guiche.
4. O atendente chama a proxima senha.
5. O painel publico exibe a chamada.
6. O atendente pode repetir a chamada ou iniciar o atendimento.
7. O atendimento e finalizado como `finalizado`, `ausente` ou `cancelado`.

## Status das senhas

- `aguardando`: senha emitida e ainda nao chamada.
- `chamada`: senha chamada no guiche.
- `atendendo`: atendimento em andamento.
- `finalizada`: atendimento concluido.
- `ausente`: pessoa nao compareceu.
- `cancelada`: senha cancelada.

## Configuracoes de atendimento

As configuracoes controlam o comportamento da fila:

- `Qtd. comum`: quantidade de senhas comuns chamadas no ciclo.
- `Qtd. prioritaria`: quantidade de senhas prioritarias chamadas no ciclo.
- `Rechamada seg.`: tempo sugerido para repetir uma chamada.
- `Ultimas chamadas`: quantidade de chamadas exibidas no painel publico.
- `Audio`: indica se chamadas sonoras devem ser utilizadas quando o recurso estiver ativo.
- `Ativo`: define se a configuracao pode ser usada pelo sistema.

## Documentacao interna

A aplicacao possui uma pagina interna de documentacao em:

```txt
/documentacao
```

Ela fica disponivel para usuarios autenticados e resume o funcionamento do sistema, entidades, status, fluxo de atendimento e configuracoes.
