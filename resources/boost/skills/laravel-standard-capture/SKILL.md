---
name: laravel-standard-capture
description: Turn the owner's code-standard feedback into a global rule of andremellow/laravel-standard. Use when the owner corrects how Laravel code is written ("always...", "never...", "this should be...", a review comment about structure, naming, layers, tests or style) and the point is not specific to this project's business.
---

# Capture a Laravel standard rule

The standard lives in the private package `andremellow/laravel-standard`. Every Laravel project receives it through Boost, so a rule written there reaches every project and every agent.

## When

The owner gives feedback about how code is written, not about what the product does. Examples: where a query belongs, how a class is named, which folder something goes in, how a test is built.

## Steps

1. Fix the code in front of you first, as asked.
2. Ask the owner, as a multiple-choice question: "Should this become a global rule of laravel-standard?" Options: global rule; only this project (goes to this repository's AGENTS.md or `.ai/guidelines`); just this once.
3. If global:
   - Clone or update `git@github.com:andremellow/laravel-standard.git` (locally at `~/Code/laravel-standard` when present).
   - Create a branch `rule/<short-slug>` from `origin/main`.
   - Edit `resources/boost/guidelines/core.blade.php`: put the rule in the section it belongs to, in one or two plain sentences, as an instruction. Architecture-specific rules go inside the matching `@if ($architecture === ...)` block. Escape Blade directives in prose (`@@can`).
   - If the rule can be checked mechanically, add an expectation to `stubs/ArchitectureTest.php.stub`.
   - Add a line to `CHANGELOG.md` under "Unreleased".
   - Commit, push and open a pull request for the owner to approve. Never merge it.
4. Tell the owner the pull request link. Once it is merged and tagged, projects get the rule with `composer update andremellow/laravel-standard && php artisan boost:update`.

## Do not

- Write business rules of one product into the standard.
- Change an existing rule without saying in the pull request what it said before and what it says now.
