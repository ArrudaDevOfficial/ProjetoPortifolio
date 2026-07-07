<p align="center">
  <img src="public/images/logo.png" width="90" alt="SGT logo">
</p>

<h1 align="center">SGT — Sistema de Gestão de Tarefas</h1>

<p align="center">
  Painel interno para agências de marketing/conteúdo: clientes, projetos, equipe, tarefas em Kanban e produtividade — tudo num só lugar.
</p>

---

## Sobre o projeto

O SGT nasceu para resolver um problema real de uma agência de marketing: coordenar clientes, projetos, entregas de conteúdo e a equipe responsável por cada peça, com aprovação de cliente e prazos visíveis para todo mundo. Este repositório é usado como portfólio técnico — o histórico de commits, as specs de design e os planos de implementação ficaram no repositório de propósito, para mostrar não só o resultado, mas o processo por trás dele.

## Principais funcionalidades

- **Clientes, projetos e equipe** — CRUD completo com papéis de acesso (`admin`, `manager`, `designer`, `copywriter`, `editor`) e atribuição de responsáveis por projeto.
- **Quadro Kanban por projeto** — colunas personalizáveis (título e cor), drag-and-drop real (dnd-kit), criação rápida de tarefa, checklist interno por card e aprovação de cliente com um clique.
- **Quadros independentes** — quadros Kanban de uso interno da equipe, sem cliente vinculado (ex. organização mensal/semanal), vivendo lado a lado com os quadros de projeto na mesma tela, sem misturar as métricas de um com o outro.
- **Agenda** — calendário unificado com eventos manuais, prazos de tarefas e prazos de projetos.
- **Produtividade** — relatório mensal por funcionário, cruzando horas estimadas por tipo de conteúdo com o tempo real até a aprovação, para medir eficiência e atraso.
- **Aprovação rápida** — toggle de aprovação/reprovação direto na listagem de projetos e tarefas, sem abrir a tela de edição.
- **Identidade visual própria** — paleta e tipografia de marca aplicadas de forma consistente do shell logado até a tela de login (nada de Bootstrap/Breeze genérico).

<p align="center">
  <img src="docs/screenshots/login.png" width="400" alt="Tela de login com a identidade visual da marca">
  &nbsp;
  <img src="docs/screenshots/dashboard.png" width="400" alt="Dashboard com indicadores de projetos e tarefas">
</p>

## Stack técnica

| Camada | Tecnologia |
|---|---|
| Backend | Laravel 13 (PHP 8.3), MySQL |
| Autorização | Middleware por papel + Laravel Gates |
| Frontend server-rendered | Blade + Alpine.js + Tailwind CSS |
| Frontend interativo | React 19 em "ilhas" (islands architecture) sobre as páginas Blade, com dnd-kit para o Kanban |
| Build | Vite |
| Testes | PHPUnit (feature tests com `RefreshDatabase`), TDD ponta a ponta nas features |

### Por que "ilhas" de React?

O app é majoritariamente Blade/Alpine (rápido de renderizar, sem build step para a maioria das telas). Só o quadro Kanban — onde drag-and-drop e estado local em tempo real realmente compensam a complexidade de um SPA — é montado como um componente React isolado dentro da página Blade (`data-react-island="KanbanBoard"`), hidratado por um mounter genérico e reutilizável para futuras ilhas.

## Processo de desenvolvimento

A pasta [`docs/superpowers/`](docs/superpowers) guarda o histórico real de como cada funcionalidade foi construída:

- `specs/` — documentos de design com contexto, decisões e trade-offs discutidos antes de qualquer código.
- `plans/` — planos de implementação quebrados em tarefas pequenas, cada uma com ciclo TDD (teste falhando → implementação mínima → teste passando → commit).

O histórico de commits reflete esse processo: commits pequenos, focados, com mensagens que explicam o *porquê* da mudança — não só o *o quê*.

## Rodando localmente

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate

# configure DB_* no .env, depois:
php artisan migrate --seed

npm run build   # ou `npm run dev` para hot-reload
php artisan serve
```

Login padrão criado pelo seed: `admin@sgt.com` / `password`.

## Testes

```bash
php artisan test
```
