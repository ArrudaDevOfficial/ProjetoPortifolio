# Quadro Kanban de Tarefas (por projeto)

## Contexto

Primeira de três melhorias pedidas pelo usuário para o SGT (as outras duas — aprovação rápida via AJAX em Projetos/Tarefas, e acesso rápido ao WhatsApp em Clientes — ficam para specs próprias, depois desta). Esta spec cobre só a substituição da listagem de tarefas (`tasks.index`, hoje uma tabela paginada) por um quadro Kanban por projeto, com colunas customizáveis, drag-and-drop e checklist interno.

É também a primeira "ilha React" do projeto: o SGT hoje é 100% Blade + Alpine renderizado no servidor (Alpine usado só nos componentes padrão do Breeze — dropdown, modal, navigation.blade.php órfão). O usuário decidiu adotar React gradualmente a partir desta tela, então esta spec inclui o desenho de um padrão reutilizável de montagem de componentes React dentro de páginas Blade ("ilha"), pensado para ser reaproveitado por futuras telas (chat, notificações, etc.), não só para o Kanban.

## Decisões (do brainstorming)

- O Kanban **substitui** a listagem atual de `/tasks` (não convive com ela).
- Colunas são por **projeto** (`task_columns.project_id`). A tela `/tasks` vira um seletor de projetos; escolher um projeto abre o quadro daquele projeto.
- Projeto sem colunas ainda (novo ou já existente no banco): ao abrir o quadro pela primeira vez, o sistema semeia automaticamente 4 colunas — **"A Fazer"**, **"Em Progresso"**, **"Em Revisão"**, **"Aprovado"** (posições 0-3) — e atribui todas as tarefas do projeto que ainda não têm `column_id` à primeira coluna ("A Fazer"), ordenadas por `created_at`, com `position` sequencial.
- A coluna é puramente organizacional: mover um card **não** altera `client_approval_status` da tarefa (são conceitos independentes). Mesmo um card na coluna "Aprovado" mantém seu `client_approval_status` como está até ser mudado explicitamente (na tela de edição, ou pela feature de aprovação rápida — spec futura).
- Reordenar as **colunas em si** (arrastar a coluna inteira) fica fora do escopo — colunas aparecem na ordem em que foram criadas. Criar, renomear e apagar colunas está no escopo.
- Apagar uma coluna só é permitido se ela estiver **vazia** (sem tarefas); a validação bloqueia a exclusão caso contrário.
- Acesso ao quadro de um projeto: admin/manager acessam qualquer projeto; os demais cargos (designer/copywriter/editor) só acessam projetos onde têm pelo menos 1 tarefa atribuída (`employee_id`), mesma regra hoje usada em `/tasks`. Dentro do quadro, todos que têm acesso veem todos os cards (contexto), mas quem não é admin/manager só pode mover/editar os próprios cards.
- CRUD de colunas (criar/renomear/apagar) é restrito a admin/manager — é estrutural, diferente de mover/criar tarefas.
- Mover tarefa é **drag-and-drop** de verdade (não um dropdown "mover para").
- O checklist aparece em um **modal** ao clicar no card (o card no quadro mostra só um resumo, ex.: "2/5 itens").
- O modal do card é enxuto: título, descrição, checklist interativo, e um link "Editar tarefa completa" para a tela cheia existente (`tasks/{id}/edit`, que continua como está — responsável, tipo de conteúdo, prazo, link do drive e feedback do cliente continuam editados lá).
- Criar tarefa a partir do quadro: mini-formulário no rodapé de cada coluna. Como `content_type_id` é uma FK obrigatória no banco (`tasks.content_type_id` NOT NULL), esse mini-formulário precisa de **3 campos**: título, responsável e tipo de conteúdo (não dá para reduzir a 2 sem alterar uma constraint existente).
- **Front-end: React**, não Alpine — decisão explícita do usuário para começar a padronizar React no projeto a partir desta tela, adotando um padrão de "ilha" reutilizável.

## Modelo de dados

### Migration: `create_task_columns_table`
```php
Schema::create('task_columns', function (Blueprint $table) {
    $table->id();
    $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
    $table->string('title');
    $table->unsignedInteger('position')->default(0);
    $table->timestamps();
});
```

### Migration: `add_column_id_and_position_to_tasks_table`
```php
Schema::table('tasks', function (Blueprint $table) {
    $table->foreignId('column_id')->nullable()->after('project_id')
        ->constrained('task_columns')->nullOnDelete();
    $table->unsignedInteger('position')->default(0)->after('column_id');
});
```
(`nullOnDelete` é uma rede de segurança; a exclusão de coluna com tarefas já é bloqueada na camada de aplicação.)

### Migration: `create_task_checklist_items_table`
```php
Schema::create('task_checklist_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
    $table->string('description');
    $table->boolean('is_done')->default(false);
    $table->unsignedInteger('position')->default(0);
    $table->timestamps();
});
```

### Models
- `App\Models\TaskColumn`: `belongsTo(Project::class)`, `hasMany(Task::class)->orderBy('position')`.
- `App\Models\TaskChecklistItem`: `belongsTo(Task::class)`.
- `Task`: adiciona `column_id`, `position` ao `$fillable`; adiciona `belongsTo(TaskColumn::class, 'column_id')` e `hasMany(TaskChecklistItem::class)->orderBy('position')`.

## Autorização

`Gate::define('access-project', ...)` em `AppServiceProvider::boot()`:
```php
Gate::define('access-project', function (Employee $employee, Project $project) {
    if (in_array($employee->role, ['admin', 'manager'])) {
        return true;
    }
    return $project->tasks()->where('employee_id', $employee->id)->exists();
});
```
Usado por `TaskBoardController::show()` e por todos os FormRequests de mutação (move, quick-create, checklist) para validar que o funcionário tem acesso ao projeto dono da tarefa/coluna envolvida.

CRUD de colunas usa o middleware `role:admin,manager` já existente (`CheckRole`), igual ao padrão usado hoje em `admin.*`.

## Endpoints

Tudo em `routes/web.php`, sessão + CSRF (o projeto não usa `routes/api.php`/Sanctum — não introduzir isso aqui). Resposta JSON padronizada em todos os endpoints AJAX: `{status: "success"|"error", message: string, data: mixed}`.

```php
// dentro do grupo já existente role:admin,manager,designer,copywriter,editor
Route::prefix('tasks')->name('tasks.')->group(function () {
    Route::get('/', [TaskBoardController::class, 'index'])->name('index');
    Route::get('/board/{project}', [TaskBoardController::class, 'show'])->name('board');
    Route::post('/quick', [TaskBoardController::class, 'quickStore'])->name('quick-store');
    Route::patch('/{task}/move', [TaskMoveController::class, 'move'])->name('move');
    Route::post('/{task}/checklist', [TaskChecklistController::class, 'store'])->name('checklist.store');
    Route::patch('/checklist/{item}', [TaskChecklistController::class, 'update'])->name('checklist.update');
    Route::delete('/checklist/{item}', [TaskChecklistController::class, 'destroy'])->name('checklist.destroy');

    Route::middleware(['role:admin,manager'])->group(function () {
        Route::post('/columns', [TaskColumnController::class, 'store'])->name('columns.store');
        Route::patch('/columns/{column}', [TaskColumnController::class, 'update'])->name('columns.update');
        Route::delete('/columns/{column}', [TaskColumnController::class, 'destroy'])->name('columns.destroy');
    });
});
```

`Route::resource('tasks', TaskController::class)` (já existente) precisa virar `->except(['index'])` para não colidir com o novo `tasks.index` acima — `create/store/show/edit/update/destroy/publish` continuam intactos e inalterados.

### Controllers
- `TaskBoardController::index()` — lista os projetos acessíveis ao funcionário (usa a mesma regra do Gate) com link para o quadro de cada um.
- `TaskBoardController::show(Project $project)` — `Gate::authorize('access-project', $project)`; se o projeto não tem colunas, semeia as 4 colunas padrão e atribui as tarefas órfãs à primeira (transação única); monta o payload inicial (ver formato abaixo) e renderiza `tasks/board.blade.php`.
- `TaskBoardController::quickStore(StoreQuickTaskRequest $request)` — cria a tarefa com `client_approval_status = 'Pendente'`, `position` = última da coluna + 1.
- `TaskMoveController::move(MoveTaskRequest $request, Task $task)` — ver algoritmo de reindexação abaixo.
- `TaskColumnController::store/update/destroy`.
- `TaskChecklistController::store/update/destroy`.

### FormRequests
Todos estendem uma base comum:
```php
abstract class JsonFormRequest extends FormRequest
{
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'status' => 'error',
            'message' => 'Dados inválidos.',
            'data' => ['errors' => $validator->errors()],
        ], 422));
    }

    protected function failedAuthorization()
    {
        throw new HttpResponseException(response()->json([
            'status' => 'error',
            'message' => 'Acesso não autorizado.',
            'data' => null,
        ], 403));
    }
}
```
- `MoveTaskRequest`: `authorize()` checa `Gate::allows('access-project', $this->route('task')->project)` e, se o funcionário não é admin/manager, que `$this->route('task')->employee_id === auth()->id()`. `rules()`: `column_id` deve existir em `task_columns` **e** pertencer ao mesmo `project_id` da tarefa (`Rule::exists('task_columns','id')->where('project_id', $task->project_id)`); `position` inteiro ≥ 0.
- `StoreQuickTaskRequest`: `authorize()` checa acesso ao projeto informado. `rules()`: `project_id`, `column_id` (mesma regra de pertencimento ao projeto), `title`, `employee_id` (`exists:employees,id`), `content_type_id` (`exists:content_types,id`). Igual à criação de tarefa atual (`tasks.create`), qualquer um dos 5 cargos pode criar uma tarefa atribuída a **qualquer** funcionário ativo — não é restrito a si mesmo (mantém o comportamento já existente, só muda o formato/local do formulário).
- `StoreChecklistItemRequest` / `UpdateChecklistItemRequest`: `authorize()` checa acesso ao projeto da tarefa dona do item.
- `StoreTaskColumnRequest` / `UpdateTaskColumnRequest`: `title` obrigatório; autorização já coberta pelo middleware `role:admin,manager` da rota.

### Algoritmo de reordenação ao mover um card
Em uma transação: remover a tarefa da lista ordenada da coluna de origem (reindexar as restantes `0..n-1`), inserir na lista da coluna destino na posição informada (reindexar as que ficam depois dela), salvar `column_id`+`position` de todas as tarefas afetadas. O(n) por movimentação — irrelevante na escala esperada (dezenas de tarefas por coluna).

### Payload inicial do quadro (`TaskBoardController::show`)
```json
{
  "project": { "id": 1, "title": "..." },
  "columns": [
    {
      "id": 10, "title": "A Fazer", "position": 0,
      "tasks": [
        {
          "id": 55, "title": "...", "position": 0,
          "employee": { "id": 3, "name": "..." },
          "content_type": { "id": 2, "name": "Post" },
          "due_date": "2026-07-10",
          "checklist_total": 5, "checklist_done": 2,
          "can_edit": true
        }
      ]
    }
  ],
  "employees": [{ "id": 3, "name": "..." }],
  "content_types": [{ "id": 2, "name": "Post" }],
  "is_admin_or_manager": false
}
```
`can_edit` por card = admin/manager, ou `employee_id === auth()->id()`. O front usa isso para decidir se o card é arrastável/editável.

## Front-end: padrão de "ilha React"

Novas dependências: `react`, `react-dom`, `@vitejs/plugin-react`, `@dnd-kit/core`, `@dnd-kit/sortable` (drag-and-drop; `react-beautiful-dnd` está descontinuada).

Padrão genérico, pensado para ser reaproveitado por futuras telas, não só o Kanban:
- `resources/js/islands/mount.jsx`: no load, escaneia `document.querySelectorAll('[data-react-island]')`; para cada um, lê `dataset.reactIsland` (nome do componente) e `dataset.initialProps` (JSON), resolve o componente via `registry.js` com `import()` dinâmico (code-splitting — páginas sem ilha não baixam o bundle do componente) e monta com `createRoot(el).render(<Component {...props} />)`.
- `resources/js/islands/registry.js`: `{ KanbanBoard: () => import('./kanban/KanbanBoard.jsx') }`. Cada ilha futura soma uma linha aqui.
- `vite.config.js` ganha `@vitejs/plugin-react` e uma segunda entrada (`resources/js/islands/mount.jsx`), carregada só nas páginas que têm ilha via `@push('scripts')` num `@stack('scripts')` adicionado a `layouts/app.blade.php` (não em todas as páginas).
- A view Blade só precisa de:
  ```html
  <div data-react-island="KanbanBoard" data-initial-props="{{ json_encode($boardData) }}"></div>
  @push('scripts') @vite(['resources/js/islands/mount.jsx']) @endpush
  ```
- Componentes do Kanban: `KanbanBoard` (estado via `useState`/`useReducer`, recebe o payload inicial) → `Column` → `TaskCard`; `TaskModal` (checklist); `kanban/api.js` centraliza as chamadas `axios` (mover, criar, checklist).
- CSRF: configurado uma vez em `resources/js/bootstrap.js` — `window.axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content`.

## Fora de escopo (registrado para depois)

- Reordenar colunas por drag-and-drop.
- Apagar coluna com tarefas dentro (é bloqueado, sem fluxo de "mover tarefas órfãs").
- Reordenar itens do checklist (só adicionar/marcar/remover, na ordem de criação).
- Sincronização em tempo real entre usuários vendo o mesmo quadro simultaneamente (sem WebSockets/polling — mudanças de outro usuário só aparecem após recarregar).
- Alterações em `tasks/create.blade.php` e `tasks/edit.blade.php` (continuam como estão).
- As outras duas features do pedido original (aprovação rápida, WhatsApp) — specs próprias, depois desta.

## Teste / verificação

Mudança com lógica de negócio real (autorização, reindexação, seeding). Verificação:
- Migrations rodam limpo (`php artisan migrate`) em ambiente com dados existentes (projetos/tarefas já cadastrados) sem quebrar FKs.
- Fluxo end-to-end manual: abrir `/tasks`, escolher um projeto sem colunas → confirma seed automático das 4 colunas + tarefas existentes caindo em "A Fazer"; arrastar um card entre colunas → posição persiste após reload; criar tarefa pelo mini-form da coluna; abrir modal e mexer no checklist; tentar mover/editar card de outro funcionário logado como cargo não-admin → deve ser bloqueado (403 JSON); tentar apagar coluna com tarefas → deve ser bloqueado (422 JSON).
- Testes de FormRequest/autorização podem ser escritos como Feature tests com `Employee::factory()` (não `User::factory()`, que é do scaffold antigo e não corresponde ao model autenticável real) — mas isso depende do ambiente ter `pdo_mysql`/DB de teste disponível, o que já se mostrou funcional neste projeto (diferente do `pdo_sqlite`, ausente).
