# Implementation Plan: Custom PC Builder

## 1. Overview & User Problem
- **Problem Solved:** I want users to be able to build a custom PC configuration. They will choose different components (CPU, GPU, RAM, etc.) and the app will validate compatibility, provide a summary of the build and calculate a total cost.
- **Target Users / Roles:** There will currently be no login, no user accounts. Accounts will be added in the future.
- **Core User Flows:**
  1. The user starts adding components to their build. If a certain component is not compatible with the current build, the app will show a warning and prevent the user from adding it.
  2. The user reviews the active build summary, sees real-time total cost and wattage estimates, swaps or removes parts, and gets a shareable URL for their saved configuration.

## 2. Data Model, Migrations & Seeders
- **Models & Key Columns:**
  - `Category`:
    - `id`: `bigIncrements`
    - `name`: `string, unique` (e.g., CPU, Motherboard, RAM, GPU, Storage, PSU, Case, Cooler)
    - `slug`: `string, unique, indexed`
    - `sort_order`: `unsignedTinyInteger, default 0`
    - `is_required`: `boolean, default true`
    - `allows_multiple`: `boolean, default false` (true for Storage/RAM sticks if modeled individually)
  - `Component`:
    - `id`: `bigIncrements`
    - `category_id`: `foreignId, constrained, cascadeOnDelete`
    - `name`: `string`
    - `brand`: `string, indexed`
    - `sku`: `string, unique`
    - `price_cents`: `unsignedInteger` (store currency in cents to prevent float rounding errors)
    - `wattage`: `unsignedSmallInteger, default 0` (TDP / power draw for PSU sizing; max output for PSUs)
    - `image_url`: `string, nullable`
    - `specs`: `json` (structured attributes used by the compatibility engine: e.g., `socket`, `ram_type`, `form_factor`, `max_gpu_length_mm`, `length_mm`, `ram_slots`, `max_ram_gb`, `tdp`)
    - `is_active`: `boolean, default true`
  - `Build`:
    - `id`: `bigIncrements`
    - `uuid`: `uuid, unique, indexed` (used for public shareable URLs without exposing sequential IDs)
    - `session_id`: `string, nullable, indexed` (links guest session to active build)
    - `user_id`: `foreignId, nullable, constrained, nullOnDelete` (schema ready for future authentication)
    - `name`: `string, default 'Untitled Build'`
    - `total_price_cents`: `unsignedInteger, default 0`
    - `estimated_wattage`: `unsignedSmallInteger, default 0`
  - `BuildComponent` (Pivot Model):
    - `id`: `bigIncrements`
    - `build_id`: `foreignId, constrained, cascadeOnDelete`
    - `component_id`: `foreignId, constrained, restrictOnDelete`
    - `quantity`: `unsignedTinyInteger, default 1`
    - `unique(['build_id', 'component_id'])`
- **Relationships:**
  - `Category` `hasMany` `Component`
  - `Component` `belongsTo` `Category`
  - `Build` `belongsToMany` `Component` (`using(BuildComponent::class)->withPivot('quantity')->withTimestamps()`)
  - `Build` `hasMany` `BuildComponent`
- **Factories & Seeder Data:**
  - `CategorySeeder`: Seeds the 8 core PC categories in logical build order (`CPU`, `CPU Cooler`, `Motherboard`, `Memory (RAM)`, `Storage`, `Graphics Card (GPU)`, `Power Supply (PSU)`, `Case`).
  - `ComponentSeeder`: Seeds 30–40 realistic parts spanning two distinct ecosystems (e.g., AMD AM5 / DDR5 and Intel LGA1700 / DDR4) plus varying form factors (ATX, Micro-ATX, Mini-ITX), GPU lengths, and PSU wattages so compatibility blocks can be tested immediately.
  - `ComponentFactory` & `BuildFactory`: Generate valid `specs` JSON structures per category for automated tests.

## 3. Routes, Controllers / Components & Validation
- **Web / API Routes:**
  - `GET /` -> `BuildController@index` (Resolves or initializes the guest's current `Build` from session, renders the main PC Builder workspace)
  - `GET /builds/{build:uuid}` -> `BuildController@show` (Loads a shared build in read-only or cloneable mode)
  - `POST /builds/{build:uuid}/clone` -> `BuildController@clone` (Duplicates a shared build into the current guest session)
  - `GET /api/components` -> `ComponentController@index` (Returns filtered components for a category, annotated with compatibility status against the current build)
  - `POST /build/components` -> `BuildComponentController@store` (Validates compatibility, attaches/replaces component on the session build, recalculates totals)
  - `DELETE /build/components/{component}` -> `BuildComponentController@destroy` (Removes component from the session build, recalculates totals)
  - `PATCH /build` -> `BuildController@update` (Updates the build title)
  - `POST /build/reset` -> `BuildController@reset` (Clears all selected components from the current session build)
- **Domain Service (`App\Services\CompatibilityEngine`):**
  - Evaluates candidate component against existing build items across deterministic rules:
    1. **CPU ↔ Motherboard:** `cpu.specs.socket === motherboard.specs.socket`
    2. **RAM ↔ Motherboard:** `ram.specs.ram_type === motherboard.specs.ram_type` and `ram.quantity <= motherboard.specs.ram_slots`
    3. **Case ↔ Motherboard:** `case.specs.supported_form_factors` contains `motherboard.specs.form_factor`
    4. **Case ↔ GPU:** `gpu.specs.length_mm <= case.specs.max_gpu_length_mm`
    5. **Case ↔ CPU Cooler:** `cooler.specs.height_mm <= case.specs.max_cooler_height_mm`
    6. **PSU ↔ Total System Wattage:** `psu.wattage >= (total_build_wattage * 1.2)` (enforces 20% headroom)
  - Returns a structured `CompatibilityResult` DTO (`bool $isCompatible`, `array $reasons`).
- **Form Requests / Validation Rules:**
  - `AddComponentRequest`:
    - `component_id`: `required|integer|exists:components,id`
    - `quantity`: `sometimes|integer|min:1|max:4`
    - Custom `after()` validation hook invoking `CompatibilityEngine`: fails with HTTP `422` and returns specific human-readable incompatibility messages if rules fail.
  - `UpdateBuildRequest`:
    - `name`: `required|string|min:1|max:100`
- **Authorization / Security Boundaries:**
  - Guest build isolation via `BuildPolicy`: mutations (`addComponent`, `removeComponent`, `update`, `reset`) are authorized only if `$build->session_id === request()->session()->getId()` (and `$build->user_id === null` until auth is added).
  - Viewing `/builds/{build:uuid}` is public via unguessable v4 UUID; mutations on another session's UUID are blocked with `403 Forbidden`.
  - Rate limiting (`throttle:60,1`) applied to build mutation endpoints to prevent session/DB spam.

## 4. UI & Frontend Behavior
- **Pages / Views / Components:**
  - `resources/views/builder/index.blade.php` (or Livewire `PcBuilder` + `ComponentPickerModal` / Inertia page): Split-pane layout with the active build slot list on the left/center and a sticky summary sidebar on the right.
  - `ComponentSlotRow`: Displays category name, selected part (thumbnail, name, key specs, price), or an `+ Add [Category]` button.
  - `ComponentSelectorModal` / Drawer: Opens when selecting a category; lists catalog parts with search, brand/price filters, and a toggle for *"Hide incompatible parts"* (checked by default, or showing incompatible parts greyed out with an inline warning badge explaining why).
  - `BuildSummaryPanel`: Sticky card displaying itemized cost breakdown, formatted total price, estimated wattage vs. PSU capacity bar, missing required parts checklist, and a *"Copy Share Link"* button.
- **UX Details:**
  - **Single-Slot Replacement:** Adding a component to a single-slot category (e.g., CPU, Motherboard, Case, PSU) automatically replaces any existing part in that slot rather than duplicating it.
  - **Incompatible Part Prevention:** Incompatible items in the catalog modal have disabled "Add" buttons and display a clear amber/red inline alert (e.g., *"Incompatible: Requires Socket AM5, current Motherboard is LGA1700"*). Direct POST attempts return a toast/flash banner with the exact conflict reason.
  - **Empty & Loading States:** Skeleton loaders while fetching filtered components; empty build state includes a quick-start prompt or category guide.

## 5. Automated Tests (Pest)
- **Happy Path Tests:**
  - Visiting `/` initializes a guest session and creates an empty `Build`.
  - Adding compatible CPU, Motherboard, RAM, GPU, Case, and PSU succeeds, updates `total_price_cents` and `estimated_wattage`, and renders in the summary.
  - Adding a second CPU replaces the first CPU and recalculates totals accurately.
  - Visiting `/builds/{uuid}` renders the shared configuration and allows cloning into a new session.
- **Validation & Edge Case Tests:**
  - Attempting to add an AM5 CPU when an LGA1700 Motherboard is already selected returns `422` with a socket mismatch error and does not attach the component.
  - Attempting to add DDR4 RAM to a DDR5 Motherboard is rejected.
  - Attempting to add a 340mm GPU to a Case with `max_gpu_length_mm: 300` is rejected.
  - Attempting to add a 450W PSU to a build drawing 420W (exceeding the 20% headroom rule) is rejected.
  - Attempting to add a deactivated component (`is_active = false`) fails validation.
- **Domain-Specific Tests:**
  - **Session Isolation:** Session B cannot `POST`, `PATCH`, or `DELETE` components on Session A's `Build` (assert `403 Forbidden`).
  - **Price & Wattage Integrity:** Removing a component accurately decrements `total_price_cents` and `estimated_wattage` back to zero when empty.

## 6. Execution Phases & Checklist
- [ ] **Phase 1 — Database & Models:** Create migrations for `categories`, `components`, `builds`, and `build_component`; configure Eloquent models, JSON casts for `specs`, UUID generation on `Build`, relationships, factories, and `CategorySeeder` / `ComponentSeeder`; run `php artisan migrate:fresh --seed`.
- [ ] **Phase 2 — Domain Logic, Validation & Security:** Implement `CompatibilityEngine` and `CompatibilityResult` DTO; create `AddComponentRequest` and `UpdateBuildRequest`; register `BuildPolicy` enforcing session ownership; write unit tests for every compatibility rule.
- [ ] **Phase 3 — Routes & UI / Endpoints:** Implement `BuildController`, `BuildComponentController`, and `ComponentController`; build the split-pane builder UI, component picker modal with compatibility warnings/badges, sticky cost/wattage summary, and share-link flow.
- [ ] **Phase 4 — Pest Test Suite & Verification:** Write full feature and policy tests in `tests/Feature/BuildTest.php` and `tests/Unit/CompatibilityEngineTest.php`; run `php artisan test`, verify zero N+1 queries, inspect `git status` / diffs, and test end-to-end flows in the browser.