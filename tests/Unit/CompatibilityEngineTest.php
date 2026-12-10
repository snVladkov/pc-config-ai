<?php

use App\Models\Build;
use App\Models\Component;
use App\Services\CompatibilityEngine;

function compatibilityEngine(): CompatibilityEngine
{
    return app(CompatibilityEngine::class);
}

function makeBuildWith(Component ...$components): Build
{
    $build = Build::factory()->create();

    foreach ($components as $component) {
        $build->buildComponents()->create(['component_id' => $component->id]);
    }

    return $build;
}

it('rejects a CPU whose socket does not match the motherboard', function () {
    $build = makeBuildWith(
        Component::factory()->motherboard('LGA1700', 'DDR4')->create(),
    );

    $result = compatibilityEngine()->evaluate($build, Component::factory()->cpu('AM5')->create());

    expect($result->isCompatible)->toBeFalse()
        ->and($result->reasons)->toHaveCount(1)
        ->and($result->reasons[0])->toContain('socket');
});

it('accepts a CPU whose socket matches the motherboard', function () {
    $build = makeBuildWith(
        Component::factory()->motherboard('AM5', 'DDR5')->create(),
    );

    $result = compatibilityEngine()->evaluate($build, Component::factory()->cpu('AM5')->create());

    expect($result->isCompatible)->toBeTrue()
        ->and($result->reasons)->toBe([]);
});

it('rejects memory that does not match the motherboard memory type', function () {
    $build = makeBuildWith(
        Component::factory()->motherboard('AM5', 'DDR5')->create(),
    );

    $result = compatibilityEngine()->evaluate($build, Component::factory()->ram('DDR4')->create());

    expect($result->isCompatible)->toBeFalse()
        ->and($result->reasons[0])->toContain('DDR4')
        ->and($result->reasons[0])->toContain('DDR5');
});

it('rejects memory when the motherboard has no free slots', function () {
    $build = makeBuildWith(
        Component::factory()->motherboard('AM5', 'DDR5', ramSlots: 2)->create(),
    );

    $build->buildComponents()->create([
        'component_id' => Component::factory()->ram('DDR5')->create()->id,
        'quantity' => 2,
    ]);

    $result = compatibilityEngine()->evaluate($build, Component::factory()->ram('DDR5')->create());

    expect($result->isCompatible)->toBeFalse()
        ->and($result->reasons[0])->toContain('slots');
});

it('counts existing memory quantity when checking slots', function () {
    $build = makeBuildWith(
        Component::factory()->motherboard('AM5', 'DDR5', ramSlots: 2)->create(),
    );

    $build->buildComponents()->create([
        'component_id' => Component::factory()->ram('DDR5')->create()->id,
        'quantity' => 1,
    ]);

    $result = compatibilityEngine()->evaluate($build, Component::factory()->ram('DDR5')->create(), 2);

    expect($result->isCompatible)->toBeFalse();
});

it('rejects a motherboard the case does not support', function () {
    $build = makeBuildWith(
        Component::factory()->pcCase(supportedFormFactors: ['Mini-ITX'])->create(),
    );

    $result = compatibilityEngine()->evaluate(
        $build,
        Component::factory()->motherboard('AM5', 'DDR5', 'ATX')->create(),
    );

    expect($result->isCompatible)->toBeFalse()
        ->and($result->reasons[0])->toContain('ATX');
});

it('rejects a GPU that is too long for the case', function () {
    $build = makeBuildWith(
        Component::factory()->pcCase(maxGpuLengthMm: 300)->create(),
    );

    $result = compatibilityEngine()->evaluate($build, Component::factory()->gpu(340)->create());

    expect($result->isCompatible)->toBeFalse()
        ->and($result->reasons[0])->toContain('340')
        ->and($result->reasons[0])->toContain('300');
});

it('rejects a CPU cooler that is too tall for the case', function () {
    $build = makeBuildWith(
        Component::factory()->pcCase(maxCoolerHeightMm: 70)->create(),
    );

    $result = compatibilityEngine()->evaluate($build, Component::factory()->cooler(155)->create());

    expect($result->isCompatible)->toBeFalse()
        ->and($result->reasons[0])->toContain('155')
        ->and($result->reasons[0])->toContain('70');
});

it('rejects a power supply without twenty percent headroom', function () {
    $build = makeBuildWith(
        Component::factory()->gpu(300, 420)->create(),
    );

    $result = compatibilityEngine()->evaluate($build, Component::factory()->psu(450)->create());

    expect($result->isCompatible)->toBeFalse()
        ->and($result->reasons[0])->toContain('450')
        ->and($result->reasons[0])->toContain('504');
});

it('rejects a component that exceeds the selected power supply', function () {
    $build = makeBuildWith(
        Component::factory()->psu(650)->create(),
    );

    $result = compatibilityEngine()->evaluate($build, Component::factory()->gpu(300, 600)->create());

    expect($result->isCompatible)->toBeFalse()
        ->and($result->reasons[0])->toContain('650');
});

it('accepts a power supply with enough headroom', function () {
    $build = makeBuildWith(
        Component::factory()->gpu(300, 250)->create(),
    );

    $result = compatibilityEngine()->evaluate($build, Component::factory()->psu(650)->create());

    expect($result->isCompatible)->toBeTrue();
});

it('checks a replacement against the rest of the build instead of the old part', function () {
    $build = makeBuildWith(
        Component::factory()->motherboard('AM5', 'DDR5')->create(),
        Component::factory()->cpu('AM5')->create(),
    );

    $result = compatibilityEngine()->evaluate(
        $build,
        Component::factory()->motherboard('LGA1700', 'DDR4')->create(),
    );

    expect($result->isCompatible)->toBeFalse()
        ->and($result->reasons[0])->toContain('socket');
});
