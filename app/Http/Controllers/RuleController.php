<?php

namespace App\Http\Controllers;

use App\Enums\RuleKind;
use App\Http\Requests\StoreRuleRequest;
use App\Http\Requests\UpdateRuleRequest;
use App\Models\Rule;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RuleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Rules/Index', [
            'rules' => Rule::query()->oldest('id')->get(),
            'ruleKinds' => RuleKind::cases(),
        ]);
    }

    public function store(StoreRuleRequest $request): RedirectResponse
    {
        Rule::create($request->validated());

        return back();
    }

    public function update(UpdateRuleRequest $request, Rule $rule): RedirectResponse
    {
        $rule->update($request->validated());

        return back();
    }

    public function destroy(Rule $rule): RedirectResponse
    {
        $rule->delete();

        return back();
    }
}
