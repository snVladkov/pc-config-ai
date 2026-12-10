<?php

use App\Models\Build;
use App\Models\Component;
use Database\Seeders\CategorySeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Livewire;

it('creates a guest build when visiting the builder', function () {
    $this->seed(CategorySeeder::class);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('CPU');

    $build = Build::sole();

    expect(session('build_id'))->toBe($build->id)
        ->and($build->session_id)->not->toBeEmpty();
});

it('adds a compatible component and recalculates totals', function () {
    $cpu = Component::factory()->cpu('AM5', 105)->create(['price_cents' => 20000]);

    Livewire::test('pages::builder')
        ->call('openPicker', 'cpu')
        ->call('addComponent', $cpu->id)
        ->assertSee($cpu->name);

    $build = Build::findOrFail(session('build_id'));

    expect($build->buildComponents)->toHaveCount(1)
        ->and($build->total_price_cents)->toBe(20000)
        ->and($build->estimated_wattage)->toBe(105);
});

it('replaces an existing component in a single-slot category', function () {
    $first = Component::factory()->cpu('AM5')->create(['price_cents' => 10000]);
    $second = Component::factory()->cpu('AM5')->create(['price_cents' => 25000]);

    Livewire::test('pages::builder')
        ->call('addComponent', $first->id)
        ->call('addComponent', $second->id);

    $build = Build::findOrFail(session('build_id'));

    expect($build->buildComponents)->toHaveCount(1)
        ->and($build->buildComponents->first()->component_id)->toBe($second->id)
        ->and($build->total_price_cents)->toBe(25000);
});

it('rejects a component that is incompatible with the build', function () {
    $motherboard = Component::factory()->motherboard('LGA1700', 'DDR4')->create();
    $cpu = Component::factory()->cpu('AM5')->create();

    Livewire::test('pages::builder')
        ->call('addComponent', $motherboard->id)
        ->call('addComponent', $cpu->id);

    $build = Build::findOrFail(session('build_id'));

    expect($build->buildComponents)->toHaveCount(1)
        ->and($build->buildComponents->first()->component_id)->toBe($motherboard->id)
        ->and($build->total_price_cents)->toBe($motherboard->price_cents);
});

it('rejects an inactive component', function () {
    $component = Component::factory()->cpu()->inactive()->create();

    Livewire::test('pages::builder')->call('addComponent', $component->id);

    expect(Build::findOrFail(session('build_id'))->buildComponents)->toHaveCount(0);
});

it('removes components and resets totals to zero', function () {
    $cpu = Component::factory()->cpu()->create(['price_cents' => 15000]);

    $test = Livewire::test('pages::builder')->call('addComponent', $cpu->id);

    $build = Build::findOrFail(session('build_id'));
    $item = $build->buildComponents->first();

    $test->call('removeComponent', $item->id);

    $build->refresh();

    expect($build->buildComponents)->toHaveCount(0)
        ->and($build->total_price_cents)->toBe(0)
        ->and($build->estimated_wattage)->toBe(0);
});

it('resets the whole build', function () {
    $cpu = Component::factory()->cpu()->create();
    $gpu = Component::factory()->gpu()->create();

    Livewire::test('pages::builder')
        ->call('addComponent', $cpu->id)
        ->call('addComponent', $gpu->id)
        ->call('resetBuild');

    $build = Build::findOrFail(session('build_id'));

    expect($build->buildComponents)->toHaveCount(0)
        ->and($build->total_price_cents)->toBe(0);
});

it('updates the build name', function () {
    Livewire::test('pages::builder')
        ->set('buildName', 'My Gaming Rig')
        ->call('saveName');

    expect(Build::findOrFail(session('build_id'))->name)->toBe('My Gaming Rig');
});

it('renders a shared build and clones it into the session', function () {
    $source = Build::factory()->create(['session_id' => 'someone-else', 'name' => 'Shared Rig']);
    $cpu = Component::factory()->cpu()->create();
    $source->buildComponents()->create(['component_id' => $cpu->id, 'quantity' => 1]);
    $source->recalculateTotals();

    $this->get(route('builds.show', $source->uuid))
        ->assertOk()
        ->assertSee('Shared Rig')
        ->assertSee($cpu->name);

    Livewire::test('pages::shared-build', ['build' => $source])
        ->call('cloneBuild')
        ->assertRedirect(route('home'));

    $clone = Build::findOrFail(session('build_id'));

    expect($clone->id)->not->toBe($source->id)
        ->and($clone->name)->toBe('Shared Rig')
        ->and($clone->buildComponents)->toHaveCount(1)
        ->and($clone->total_price_cents)->toBe($cpu->price_cents);
});

it('filters the picker catalog by search and hides incompatible parts by default', function () {
    $motherboard = Component::factory()->motherboard('LGA1700', 'DDR4')->create();
    Component::factory()->cpu('LGA1700')->create(['name' => 'Alpha CPU']);
    Component::factory()->cpu('AM5')->create(['name' => 'Beta CPU']);

    $test = Livewire::test('pages::builder')
        ->call('addComponent', $motherboard->id)
        ->call('openPicker', 'cpu')
        ->assertSee('Alpha CPU')
        ->assertDontSee('Beta CPU');

    $test->set('hideIncompatible', false)
        ->assertSee('Beta CPU');

    $test->set('search', 'Alpha')
        ->assertSee('Alpha CPU')
        ->assertDontSee('Beta CPU');
});

it('filters the picker catalog by maximum price', function () {
    Component::factory()->cpu()->create(['name' => 'Budget CPU', 'price_cents' => 9000]);
    Component::factory()->cpu()->create(['name' => 'Premium CPU', 'price_cents' => 40000]);

    Livewire::test('pages::builder')
        ->call('openPicker', 'cpu')
        ->set('maxPrice', 100)
        ->assertSee('Budget CPU')
        ->assertDontSee('Premium CPU');
});

it('does not run one query per catalog part when opening the picker', function () {
    $this->seed();

    DB::enableQueryLog();

    Livewire::test('pages::builder')->call('openPicker', 'gpu');

    $componentQueries = collect(DB::getQueryLog())
        ->pluck('query')
        ->filter(fn (string $query): bool => preg_match('/from\s+["`]?components["`]?/i', $query) === 1);

    expect($componentQueries->count())->toBeLessThanOrEqual(3);
});

it('stacks multi-slot quantities but enforces the motherboard slot limit', function () {
    $motherboard = Component::factory()->motherboard('AM5', 'DDR5', ramSlots: 2)->create();
    $ram = Component::factory()->ram('DDR5')->create();

    $test = Livewire::test('pages::builder')
        ->call('addComponent', $motherboard->id)
        ->call('addComponent', $ram->id);

    $item = Build::findOrFail(session('build_id'))
        ->buildComponents()
        ->where('component_id', $ram->id)
        ->sole();

    $test->call('changeQuantity', $item->id, 1);
    expect($item->fresh()->quantity)->toBe(2);

    $test->call('changeQuantity', $item->id, 1);
    expect($item->fresh()->quantity)->toBe(2);
});

it('returns not found for an unknown shared build', function () {
    $this->get('/builds/'.Str::uuid())->assertNotFound();
});

it('forbids mutating another session build while keeping sharing public', function () {
    $this->get(route('home'))->assertOk();

    $build = Build::sole();

    expect(Gate::allows('update', $build))->toBeTrue();

    $this->app['session.store']->setId('another-session');

    expect(Gate::allows('update', $build))->toBeFalse()
        ->and(Gate::allows('view', $build))->toBeTrue();
});
