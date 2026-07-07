# Quadros independentes + botão voltar + limpeza de tabelas mortas

## Contexto

Segue direto do trabalho em andamento do Kanban por projeto (`docs/superpowers/specs/2026-07-06-kanban-board-design.md`). Duas lacunas foram identificadas pelo usuário ao usar a tela de Tarefas:

1. Ao entrar no quadro de um projeto (`/tasks/board/{project}`), não existe nenhum link para voltar à listagem.
2. A equipe também usa quadros Kanban que **não pertencem a nenhum projeto/cliente** — ex.: um quadro "Operação dos Clientes (Gerenciamento)" com colunas livres (Planejamento, Legendas, Artes Gráficas, Captação...) usado para gestão interna da agência, hoje só existe no Trello. O pedido é trazer isso para dentro do SGT, com identidade visual própria (não um clone 1:1 do Trello), numa seção abaixo da grade de projetos em `/tasks`, organizada em grid que cresce em mais linhas conforme mais quadros são criados.

Durante o brainstorming, o usuário também pediu uma auditoria de todos os models/tabelas do sistema para remover o que estiver morto, e decidiu incluir essa limpeza nesta mesma spec.

## Decisões (do brainstorming)

- **Arquitetura dos quadros independentes**: nova entidade `Board`, desacoplada de `Project` — não polui relatórios financeiros, agenda ou dashboard, que hoje consultam `Project` diretamente (`AgendaController`, `DashboardController`, `ProjectController`, `ProjectAssignment`). Reaproveita a infraestrutura de colunas/tarefas/checklist/drag-and-drop já existente (`TaskColumn`, `Task`, `TaskChecklistItem`), generalizada para aceitar tanto projeto quanto quadro independente, em vez de duplicar controllers/componentes React.
- **Campos simplificados**: tarefas de um quadro independente não têm tipo de conteúdo (Post/Story/Vídeo) nem fluxo de aprovação de cliente — esses conceitos só existem porque o projeto tem cliente. O card fica com: título, responsável, descrição, checklist, link do drive.
- **Permissões**: qualquer funcionário autenticado vê e interage com os quadros independentes (mesmo público que já acessa `/tasks`). Criar, renomear ou apagar um quadro é restrito a admin/manager — mesma regra já aplicada à criação/edição/exclusão de colunas.
- **Layout**: sem conceito de "workspace"/agrupamento (diferente da referência do Trello). Uma seção "Quadros Independentes" abaixo da grade de projetos em `/tasks`, com um grid simples de cards que cresce em mais linhas conforme mais quadros existem, e um card "+ Criar quadro" (visível só para admin/manager).
- **Identidade visual**: não replicar o visual do Trello (cards pretos lisos). Usar a paleta de marca já estabelecida no Kanban atual (gradientes roxo/magenta, `font-display` Anton, cor customizável por quadro/coluna via color picker, já existente para colunas).
- **Botão voltar**: aplicar o padrão `← Voltar` já usado em `projects/show.blade.php` / `clients/show.blade.php` / `employees/show.blade.php` ao cabeçalho da página de quadro (`tasks/board.blade.php`), tanto para quadros de projeto quanto independentes, apontando para `tasks.index`.
- **Limpeza de tabelas mortas** (auditoria completa feita em todos os 12 models / 19 migrations):
  - `TaskTimeEstimate` (model, controller, seeder, view `productivity/estimates.blade.php`, tabela `task_time_estimates`) — nunca teve rota registrada, morto desde o commit inicial, substituído por `ContentType`/`content_types`. Remoção total.
  - Tabela `users` (scaffold padrão do Breeze) — zero referências no código; autenticação é 100% via `Employee`/`employees` (`AUTH_MODEL=Employee`). Como ela é criada na mesma migration que `password_reset_tokens` e `sessions` (ambas em uso), a remoção é uma **migration nova** (`Schema::dropIfExists('users')`), sem tocar na migration original.
  - Bug encontrado de passagem (não é remoção de tabela, mas relacionado): `TaskController::update()` ainda escreve `'content_type' => $request->content_type`, um campo/coluna que não existe mais desde `2026_06_21_062254_convert_tasks_content_type_to_fk`. É um no-op silencioso hoje; corrigir removendo essa linha como parte da limpeza.
  - Todo o restante (`Client`, `Employee`, `Project`, `ProjectAssignment`, `Task`, `TaskColumn`, `TaskChecklistItem`, `Comment`, `History`, `Event`, `ContentType`) tem uso confirmado — mantidos como estão.

## Modelo de dados

### Migration: `create_boards_table`
```php
Schema::create('boards', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('color', 7)->default('#5b3df0');
    $table->foreignId('created_by')->nullable()->constrained('employees')->nullOnDelete();
    $table->timestamps();
});
```

### Migration: `add_board_id_to_task_columns_table`
```php
Schema::table('task_columns', function (Blueprint $table) {
    $table->foreignId('project_id')->nullable()->change();
    $table->foreignId('board_id')->nullable()->after('project_id')
        ->constrained('boards')->cascadeOnDelete();
});
```
Regra de aplicação (não é constraint de banco, segue o estilo do resto do projeto): uma `TaskColumn` pertence exatamente a um `project_id` OU a um `board_id`, nunca aos dois nem a nenhum — validado nos Form Requests de criação/edição de coluna.

### Migration: `make_project_and_content_type_nullable_on_tasks_table`
```php
Schema::table('tasks', function (Blueprint $table) {
    $table->foreignId('project_id')->nullable()->change();
    $table->foreignId('content_type_id')->nullable()->change();
});
```
Tarefas de quadro independente ficam com `project_id` e `content_type_id` nulos. Isso tem um efeito colateral desejado: relatórios que já filtram por projeto/cliente (`ProductivityController`, financeiro) continuam automaticamente excluindo essas tarefas, sem precisar de filtro extra — `ProductivityController` já só conta tarefas com `approved_at` preenchido, e tarefas de quadro independente nunca passam pelo fluxo de aprovação. `AgendaController` já tolera `project` nulo (não faz dereference de `$task->project` na montagem do array do calendário), então tarefas com prazo em quadros independentes aparecem na agenda normalmente — comportamento aceitável/desejado, não um bug.

### Migration: `drop_users_table`
```php
Schema::dropIfExists('users');
```
(Não mexe na migration original `0001_01_01_000000_create_users_table.php`, que continua responsável por `password_reset_tokens` e `sessions` — ambas em uso.)

### Migration: `drop_task_time_estimates_table` + remoção de arquivos
Dropa a tabela `task_time_estimates` e remove `app/Models/TaskTimeEstimate.php`, `app/Http/Controllers/TaskTimeEstimateController.php`, `database/seeders/TaskTimeEstimateSeeder.php`, `resources/views/productivity/estimates.blade.php`, e o `use App\Http\Controllers\TaskTimeEstimateController;` órfão em `routes/web.php`.

### Model: `Board`
```php
class Board extends Model
{
    protected $fillable = ['name', 'color', 'created_by'];

    public function columns() { return $this->hasMany(TaskColumn::class); }
    public function creator() { return $this->belongsTo(Employee::class, 'created_by'); }
}
```

### `TaskColumn` — adicionar
```php
protected $fillable = ['project_id', 'board_id', 'title', 'color', 'position'];
public function board() { return $this->belongsTo(Board::class); }
```

## Rotas

Dentro do grupo existente `role:admin,manager,designer,copywriter,editor` (`routes/web.php`, prefixo `tasks.`):
```php
Route::get('/boards/{board}', [BoardController::class, 'show'])->name('boards.show');

Route::middleware(['role:admin,manager'])->group(function () {
    Route::post('/boards', [BoardController::class, 'store'])->name('boards.store');
    Route::patch('/boards/{board}', [BoardController::class, 'update'])->name('boards.update');
    Route::delete('/boards/{board}', [BoardController::class, 'destroy'])->name('boards.destroy');
});
```
As rotas existentes `tasks.columns.store/update/destroy`, `tasks.quick-store`, `tasks.move`, `tasks.checklist.*` são generalizadas (mesmo endpoint, sem duplicar) para aceitar tanto `project_id` quanto `board_id`, conforme o contexto da coluna/tarefa envolvida. Não há necessidade de um `Gate` próprio de acesso a quadro independente — a visibilidade já é garantida pelo middleware de grupo (`role:admin,manager,designer,copywriter,editor`), já que a decisão foi "todos veem".

## Backend

- **`BoardController`** (novo): `show()` monta o mesmo formato de `$boardData` que `TaskBoardController::show()` já produz (colunas + tarefas serializadas), mas com `'board' => ['id', 'name']` no lugar de `'project'`, e sem semear colunas padrão automaticamente (o usuário cria as colunas que quiser, do zero — não faz sentido herdar "A Fazer/Em Progresso/Em Revisão/Aprovado" de um fluxo de aprovação de cliente que não existe aqui). `store/update/destroy` fazem CRUD simples do quadro (nome + cor); `destroy` apaga em cascata colunas/tarefas/checklist via FK (`cascadeOnDelete`), com confirmação no front-end antes de chamar a API.
- **`TaskBoardController::index()`**: passa a carregar também `Board::orderBy('name')->get()` e devolver pra view junto dos projetos.
- **`StoreTaskColumnRequest` / `UpdateTaskColumnRequest`**: aceitam `project_id` OU `board_id` (exatamente um dos dois, validado com `Rule::requiredIf`/regra customizada).
- **`StoreQuickTaskRequest`**: passa a derivar o contexto (projeto vs quadro) a partir do `column_id` enviado, em vez de exigir `project_id` sempre; `content_type_id` só é obrigatório quando a coluna pertence a um projeto.
- **`MoveTaskRequest`**: a regra `Rule::exists('task_columns','id')->where('project_id', $task->project_id)` passa a resolver o "board" (projeto ou quadro independente) a partir da coluna atual da tarefa, e comparar contra o board da coluna de destino.
- **`TaskController`** (fluxo antigo, tela completa de edição): passa a redirecionar de volta ao quadro se a tarefa não tiver `project_id` (tarefa de quadro independente), já que essa tela assume projeto/cliente e não faz sentido pra esse tipo de tarefa — reforça a decisão de esconder o link "Editar tarefa completa" no modal quando o quadro é independente.
- Corrigir o no-op em `TaskController::update()` (remover a escrita no campo `content_type` inexistente), achado pela auditoria.

## Frontend

- **`tasks/index.blade.php`**: mantém a grade de projetos como está; adiciona seção `⚡ Quadros Independentes` abaixo, grid `grid-cols-1 sm:grid-cols-2 lg:grid-cols-3` (mesmo padrão da grade de projetos) com um card por `Board` (nome + barra colorida) linkando para `tasks.boards.show`, e um card final "+ Criar quadro" (só admin/manager) que abre um modal Blade/Alpine (reaproveitando o componente `x-modal` já existente no projeto) com campos nome + color picker, submetendo para `tasks.boards.store`. Não precisa de um island React novo — é só um form simples.
- **`tasks/board.blade.php`**: vira genérico — recebe `$title` e usa `route('tasks.index')` no link "← Voltar" do cabeçalho, servindo tanto `TaskBoardController::show` (projeto) quanto `BoardController::show` (quadro independente).
- **`KanbanBoard.jsx` / `Column.jsx` / `TaskCard.jsx` / `TaskModal.jsx`**: recebem a informação de modo via `boardData` (ex.: `is_standalone: true/false` ou simplesmente ausência de `content_types`/`is_admin_or_manager` já cobre parte disso). Em modo quadro independente: formulário de criação rápida de tarefa não pede tipo de conteúdo; card não mostra o chip de tipo de conteúdo nem o botão "Aprovar"; modal não mostra o link "Editar tarefa completa".
- **`api.js`**: `createColumn`/`renameColumn` passam a aceitar `{ projectId }` ou `{ boardId }`; `quickCreateTask` não envia mais `project_id` fixo, envia só `column_id` (+ demais campos), deixando o backend derivar o contexto.

## Fora de escopo

- Agrupar quadros independentes em "workspaces"/categorias (decisão explícita: grid simples, sem agrupamento).
- Reordenar colunas inteiras (já era fora de escopo do Kanban original, continua sendo).
- Mover uma tarefa entre um quadro de projeto e um quadro independente (drag-and-drop continua dentro do mesmo quadro).
- Editar quadros de projeto para também terem múltiplos quadros por projeto (o pedido foi por quadros *independentes*, não por N quadros dentro de um mesmo projeto).
