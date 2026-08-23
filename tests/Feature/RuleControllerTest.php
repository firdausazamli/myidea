<?php

use App\Enums\RuleKind;
use App\Models\Rule;
use Inertia\Testing\AssertableInertia as Assert;

test('index lists rules in the order they were written', function () {
    $first = Rule::factory()->never()->create(['title' => 'Ship on a Friday']);
    $second = Rule::factory()->always()->create(['title' => 'Read the diff before merging']);

    $this->get('/rules')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Rules/Index')
            ->has('rules', 2)
            ->where('rules.0.id', $first->id)
            ->where('rules.0.kind', 'never')
            ->where('rules.1.id', $second->id)
            ->where('rules.1.kind', 'always')
            ->where('ruleKinds', ['always', 'never'])
        );
});

test('store creates a rule', function () {
    $this->post('/rules', [
        'title' => 'Start a third thing before the second is done',
        'kind' => 'never',
    ])->assertRedirect();

    $this->assertDatabaseHas('rules', [
        'title' => 'Start a third thing before the second is done',
        'kind' => 'never',
    ]);
});

test('store rejects a rule without a title', function () {
    $this->post('/rules', ['title' => '', 'kind' => 'always'])
        ->assertSessionHasErrors('title');

    expect(Rule::query()->count())->toBe(0);
});

test('store rejects an unknown kind', function () {
    $this->post('/rules', ['title' => 'Sometimes ship on a Friday', 'kind' => 'maybe'])
        ->assertSessionHasErrors('kind');

    expect(Rule::query()->count())->toBe(0);
});

test('update rewords a rule', function () {
    $rule = Rule::factory()->always()->create(['title' => 'Read the diff']);

    $this->put("/rules/{$rule->id}", [
        'title' => 'Read the diff before merging',
        'kind' => 'always',
    ])->assertRedirect();

    expect($rule->fresh())
        ->title->toBe('Read the diff before merging')
        ->kind->toBe(RuleKind::Always);
});

test('update moves a rule to the other block', function () {
    $rule = Rule::factory()->always()->create(['title' => 'Ship on a Friday']);

    $this->put("/rules/{$rule->id}", [
        'title' => 'Ship on a Friday',
        'kind' => 'never',
    ])->assertRedirect();

    expect($rule->fresh()->kind)->toBe(RuleKind::Never);
});

test('destroy deletes a rule', function () {
    $rule = Rule::factory()->create();

    $this->delete("/rules/{$rule->id}")->assertRedirect();

    $this->assertDatabaseMissing('rules', ['id' => $rule->id]);
});
