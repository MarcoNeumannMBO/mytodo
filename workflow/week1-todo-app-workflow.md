# Week 1 – Todo App Workflow

## 1. Context en leerdoelen

We starten vanuit een bestaand Laravel 12-project (Livewire starter kit) met:

- Authenticatie en een dashboard-pagina.
- Bestaande layouts via de Blade-component `x-layouts.app`.
- Pest als testframework.

Leerdoelen voor week 1:

1. Een nieuw Laravel-project kunnen opzetten met routes, controllers en views.
2. Een model en migration kunnen maken.
3. Taken (tasks) kunnen opslaan, aanpassen en verwijderen (CRUD).
4. Validatie in de controller toepassen.
5. (Optioneel) Een “Mark as done” toggle toevoegen.
6. Een eenvoudige testsuite (Pest) kunnen draaien.

We vertalen dit naar een concrete Todo-functionaliteit rondom één domeinmodel: **Task**.

---

## 2. Domein bepalen: wat is een Task?

Eerst bepalen we het domein en de data die we nodig hebben.

**Entiteit: Task**

- Velden:
  - `title` (string, verplicht)
  - `description` (text, optioneel)
  - `is_done` (boolean, default `false`)

**Ontwerpkeuzes:**

- `description` is nullable zodat taken zonder beschrijving mogelijk zijn.
- `is_done` is een boolean met default `false` zodat nieuwe taken standaard "open" zijn.
- We casten `is_done` in het model naar boolean zodat we in PHP en views altijd een echte boolean hebben.

Dit domeinmodel vormt de basis voor:

- De database (migration)
- De Eloquent-laag (model)
- De controller-logica
- De weergave (views)

---

## 3. Model en migration opzetten

### 3.1 Task-model

Bestand: `app/Models/Task.php`

Belangrijkste punten:

- Gebruik van `HasFactory` zodat we later eenvoudig factories en tests kunnen schrijven.
- `protected $fillable = ['title', 'description', 'is_done'];` om veilig mass assignment toe te staan (`Task::create($validated)`).
- `protected $casts = ['is_done' => 'boolean'];` zodat `is_done` altijd als boolean terugkomt.

Koppeling aan leerdoelen:

- “Ik kan een model maken.”
- “Ik kan taken opslaan, aanpassen en verwijderen” met Eloquent.

### 3.2 Migration voor de `tasks`-tabel

Bestand: `database/migrations/2026_01_04_000000_create_tasks_table.php`

Belangrijkste statements:

- `Schema::create('tasks', function (Blueprint $table) { ... });`
- Kolommen:
  - `id`
  - `title` (string, verplicht)
  - `description` (text, nullable)
  - `is_done` (boolean, default `false`)
  - `timestamps` (`created_at`, `updated_at`)

**Discussiepunten met studenten:**

- Waarom `string` vs `text` voor `title`.
- Waarom `description` nullable is.
- Waarom een default van `false` voor `is_done` (gebruiksgemak bij `create`).

**Command om uit te voeren:**

- `php artisan migrate` – maakt de `tasks`-tabel in de database.

---

## 4. Routing en beveiliging (auth)

We gaan verder in `routes/web.php`.

Er is al een groep met middleware:

```php
Route::middleware(['auth'])->group(function () {
    // bestaande settings- en dashboard-routes
});
```

We plaatsen onze Task-routes binnen deze groep zodat ze alleen toegankelijk zijn voor ingelogde gebruikers.

**Toevoegingen:**

- `use App\Http\Controllers\TaskController;`
- Binnen de `auth`-group:
  - `Route::resource('tasks', TaskController::class);`
  - `Route::patch('tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');`

**Waarom `Route::resource`?**

- Het genereert in één keer alle CRUD-routes:
  - index, create, store, show, edit, update, destroy
- In deze app gebruiken we: index, create, store, edit, update, destroy.
- Voor de extra actie (toggle) voegen we een eigen route toe.

**Belangrijk concept:**

- Auth-middleware beschermt al deze routes: gasten worden doorgestuurd naar de login-page.

---

## 5. Controller: TaskController en validatie

Bestand: `app/Http/Controllers/TaskController.php`

We bouwen een klassieke CRUD-controller met Laravel route-model-binding.

### 5.1 `index()`

**Doel:** alle taken tonen.

- Haalt taken op met `Task::orderByDesc('created_at')->get();`
- Retourneert `tasks.index` met de variabele `$tasks`.

Belangrijk:

- Eenvoudig Eloquent-gebruik.
- Data wordt via `compact('tasks')` naar de view gestuurd.

### 5.2 `create()`

**Doel:** formulier tonen om een nieuwe taak aan te maken.

- Retourneert alleen de view `tasks.create`.
- Geen extra logica.

### 5.3 `store(Request $request)`

Hier introduceren we server-side validatie.

1. **Validatie:**

   ```php
   $validated = $request->validate([
       'title' => ['required', 'string', 'max:255'],
       'description' => ['nullable', 'string'],
   ]);
   ```

   - Als validatie faalt:
     - Laravel stuurt de gebruiker terug naar het formulier.
     - Fouten worden in de sessie gezet en zijn beschikbaar in `$errors`.

2. **Logica:**

   - Zet `is_done` standaard op `false` bij het aanmaken van een nieuwe taak.
   - `Task::create($validated);`

3. **Feedback aan de gebruiker:**

   - Redirect naar `tasks.index` met een statusbericht (`with('status', 'Task created successfully.')`).

Dit illustreert:

- Validatie in de controller (in plaats van in de view).
- Gebruik van flash-messages voor user feedback.

### 5.4 `edit(Task $task)`

**Doel:** een bestaand task-formulier tonen, gevuld met huidige waarden.

- Dankzij route-model-binding krijgen we automatisch een `Task`-instantie op basis van het `{task}`-id in de URL.
- Stuurt `task` naar de view `tasks.edit`.

### 5.5 `update(Request $request, Task $task)`

1. **Validatie:**

   ```php
   $validated = $request->validate([
       'title' => ['required', 'string', 'max:255'],
       'description' => ['nullable', 'string'],
       'is_done' => ['sometimes', 'boolean'],
   ]);
   ```

   - `is_done` gebruikt `sometimes|boolean`:
     - Checkboxen sturen geen veld mee als ze uitstaan.
     - Met `sometimes` is dat geen error.

2. **Omgaan met ontbrekende `is_done`:**

   ```php
   if (! array_key_exists('is_done', $validated)) {
       $validated['is_done'] = $task->is_done;
   }
   ```

   - Zo veranderen we `is_done` alleen als het veld aanwezig is.
   - Belangrijk leerpunt over HTML-forms en checkboxes.

3. **Updaten:**

   - `$task->update($validated);`
   - Redirect naar index met status.

### 5.6 `destroy(Task $task)`

**Doel:** een taak verwijderen.

- `$task->delete();`
- Redirect naar index met status.

Dit laat het volledige CRUD-patroon zien: `index`, `create`, `store`, `edit`, `update`, `destroy`.

### 5.7 `toggle(Task $task)` – optionele mini-opdracht

**Doel:** de taakstatus omschakelen tussen "open" en "done".

- `is_done` omdraaien:

  ```php
  $task->update([
      'is_done' => ! $task->is_done,
  ]);
  ```

- Redirect naar index met status.

Dit is een voorbeeld van een domeinspecifieke actie, naast de standaard CRUD-acties.

---

## 6. Views: Blade-templates voor CRUD

We maken drie views:

- `resources/views/tasks/index.blade.php`
- `resources/views/tasks/create.blade.php`
- `resources/views/tasks/edit.blade.php`

Alle views gebruiken de bestaande layout-component:

```blade
<x-layouts.app :title="__('Tasks')">
    ...
</x-layouts.app>
```

Zo blijft de UI consistent met de rest van de applicatie.

### 6.1 Overzichtspagina: `index`

Belangrijkste onderdelen:

- Titel "Tasks" en een knop "+ New Task" (link naar `tasks.create`).
- Blok voor:
  - `session('status')` – succesberichten.
  - `$errors` – validatiefouten.
- Tabel met kolommen:
  - Title
  - Description
  - Status
  - Actions

Per taak tonen we:

- `title` en `description` (met fallback `—`).
- Status-badge:
  - Groen "Done" als `is_done` true is.
  - Geel "Open" als `is_done` false is.
- Acties:
  - Form `PATCH` naar `tasks.toggle`: knop "Mark as done/open".
  - Link naar `tasks.edit`.
  - Form `DELETE` naar `tasks.destroy` met bevestigingsprompt.

Concepten:

- Gebruik van `@forelse` voor lijsten.
- Forms met `@method('PATCH')` en `@method('DELETE')`.
- Weergave van sessie-messages en errors.

### 6.2 Create-pagina: `create`

- Form `POST` naar `tasks.store`.
- Velden:
  - `title` (required, met `old('title')`).
  - `description` (textarea, met `old('description')`).
- `@error('title')` en `@error('description')` tonen foutmeldingen onder de velden.
- Knoppen:
  - "Cancel" (link naar `tasks.index`).
  - "Save task" (submit).

Belangrijke ideeën:

- `old()` zorgt dat waarden bewaard blijven na validatiefout.
- Eenvoudige, maar consistente styling met Tailwind-classes.

### 6.3 Edit-pagina: `edit`

Lijkt sterk op `create`, met extra elementen:

- Form `PUT` naar `tasks.update`.
- Velden zijn ingevuld met `old('...', $task->...)`.
- Checkbox `is_done`:

  ```blade
  <input
      id="is_done"
      name="is_done"
      type="checkbox"
      value="1"
      @checked(old('is_done', $task->is_done))
  >
  ```

- Hiermee kun je vanuit de edit-pagina de taak als "done" markeren.
- Checkbox behoudt zijn waarde bij validatiefouten.

---

## 7. Dashboard-koppeling

Bestand: `resources/views/dashboard.blade.php`

Aanpassing:

- Titel "Dashboard".
- Knop "Go to tasks" met link naar `route('tasks.index')`.
- Achtergrond blijft een placeholder-pattern.

Doel:

- Een duidelijke navigatie van dashboard naar de Task-CRUD.
- Studenten zien direct de flow: inloggen → dashboard → tasks.

---

## 8. Tests: Pest en TaskFactory

### 8.1 Pest-configuratie begrijpen

Bestand: `tests/Pest.php`

Belangrijk:

- `pest()->extend(Tests\TestCase::class)->use(RefreshDatabase::class)->in('Feature');`

Betekent:

- Alle Feature-tests gebruiken de Laravel `Tests\TestCase`.
- De database wordt voor elke test ververst (`RefreshDatabase`).

### 8.2 TaskFactory

Bestand: `database/factories/TaskFactory.php`

- Maakt het mogelijk om `Task::factory()->create()` te gebruiken.
- Standaarddata:
  - `title`: korte zin.
  - `description`: optionele paragraaf.
  - `is_done`: standaard `false`.

Voordelen:

- Minder herhaling in tests.
- Simpele setup van testdata.

### 8.3 Feature-tests voor Task

Bestand: `tests/Feature/TaskTest.php`

We dekken meerdere scenario's af.

#### 8.3.1 Auth: gasten vs gebruikers

- `redirects guests to login for task routes`
  - Maakt een Task via de factory.
  - Probeert `/tasks`, `/tasks/create`, `/tasks/{task}/edit` als gast.
  - Verwacht redirect naar `route('login')`.

- `shows the task index for authenticated users`
  - Maakt een `User` via de factory.
  - Doet `actingAs($user)` en `get(route('tasks.index'))`.
  - Verwacht HTTP 200 (OK).

#### 8.3.2 Create

- `can create a new task`
  - Ingelogde user.
  - `POST` naar `tasks.store` met geldige data.
  - Verwacht redirect naar `tasks.index` + `session('status')`.
  - `assertDatabaseHas('tasks', [..., 'is_done' => false])`.

- `validates required title when creating a task`
  - Ingelogde user.
  - `POST` met lege `title`.
  - Verwacht `assertSessionHasErrors('title')`.

#### 8.3.3 Update

- `can update a task`
  - Ingelogde user.
  - Task via factory met oude waarden.
  - `PUT` naar `tasks.update` met nieuwe waarden, inclusief `is_done => true`.
  - Verwacht redirect + status.
  - `assertDatabaseHas` controleert dat de rij is bijgewerkt.

#### 8.3.4 Delete

- `can delete a task`
  - Ingelogde user.
  - Task via factory.
  - `DELETE` naar `tasks.destroy`.
  - Verwacht redirect + status.
  - `assertDatabaseMissing('tasks', ['id' => $task->id])`.

#### 8.3.5 Toggle

- `can toggle a task as done and open again`
  - Ingelogde user.
  - Task start met `is_done = false`.
  - `PATCH` naar `tasks.toggle` → verwacht dat `is_done` `true` wordt.
  - Nogmaals `PATCH` → verwacht dat `is_done` weer `false` wordt.

**Concepten voor studenten:**

- HTTP-verzoeken simuleren in tests: `get`, `post`, `put`, `delete`, `patch`.
- Werken met redirects, sessie en database-asserties.
- Tests gebruiken om gedrag formeel vast te leggen.

**Tests draaien:**

- `php artisan test`

---

## 9. Lesbespreking met studenten

### 9.1 Start bij de leerdoelen

Laat studenten zelf aanwijzen in de code:

- Waar zie je: routes, controllers, views?
- Waar staat het model en de migration?
- Waar gebeurt validatie?

### 9.2 Doorloop de user-flow

1. Student logt in.
2. Gaat naar het dashboard.
3. Klikt op "Go to tasks".
4. Ziet het overzicht, maakt een taak aan, bewerkt of verwijdert een taak.
5. Probeert "Mark as done" en ziet status veranderen.

### 9.3 Zoom in op één laag per keer

- Eerst: model + migration.
- Daarna: routes + controller-signatures.
- Vervolgens: views.
- Dan: validatie en feedback (sessie, errors).
- Tot slot: tests.

### 9.4 Laat studenten zelf kleine uitbreidingen bedenken

Voorbeelden:

- Voeg een `due_date` toe:
  - Nieuwe kolom in migration.
  - Aanpassen van `$fillable` en `$casts` in het model.
  - Nieuwe inputvelden in create-/edit-views.
  - Extra validatieregels in de controller.
  - Nieuwe test in `TaskTest`.

- Voeg een filter toe op open/done taken op de index-pagina.

### 9.5 Reflectievragen

- Waarom doen we validatie in de controller en niet in de view?
- Wat gebeurt er als we `is_done` niet als boolean casten in het model?
- Waarom plaatsen we de Task-routes in de `auth`-group?
- Hoe helpen tests wanneer we later de code willen refactoren?

---

## 10. Samenvatting

In kleine, logische stappen hebben we:

- Een domein-entiteit (Task) gedefinieerd en vertaald naar een model + migration.
- Binnen een bestaand Laravel-project routes toegevoegd en beveiligd met auth.
- Een volledige CRUD-controller met validatie gebouwd.
- Drie views gemaakt (index, create, edit) in de bestaande layout.
- Een optionele "Mark as done" toggle toegevoegd.
- Een TaskFactory en meerdere Pest Feature-tests geschreven om gedrag te verifiëren.

Dit document kan gebruikt worden als:

- Lesbespreking (docent loopt de secties langs).
- Naslag voor studenten.
- Basis voor nieuwe opdrachten (zoals extra velden, filters of relaties).
