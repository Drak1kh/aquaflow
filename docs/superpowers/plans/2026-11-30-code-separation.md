# Code Separation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. The coordinator owns routing; workers must not delegate recursively.

**Goal:** Separate substantial inline frontend code and ordinary-view business preparation while retaining all current behavior.

**Architecture:** Keep the Laravel/Blade/Livewire application. Extract the document viewer to a JavaScript module, load print CSS through its own Vite entry, and prepare service/payment data in the existing controllers. Preserve component markup, existing routes, authorization, financial calculations, and Livewire single-file components.

**Tech Stack:** Laravel 13, PHP 8.3+, Livewire 4, Flux 2, Alpine, Tailwind 4, Vite Plus, Pest.

---

Approved design: `docs/superpowers/specs/2026-11-30-code-separation-design.md`. User authorized execution; no further design or execution-choice prompt is needed. Do not commit. Leave untracked `tools/` untouched.

Before the first PHP verification command, check `php -v` and the installed dependency platform requirements in `vendor/composer/platform_check.php`/`composer.lock`. The default checkout runtime is PHP 8.4 and installed packages may require a newer version. If necessary, use an installed compatible PHP executable consistently in all commands below; never bypass the platform check or alter dependencies to force tests to run.

### Task 1: Extract document viewer behavior

**Files:** Create `resources/js/document-preview.js`; modify `resources/js/app.js`, `resources/views/components/document-preview.blade.php`, and `tests/Unit/DocumentPreviewInteractionTest.php`.

- [ ] Read the entire current viewer state object and its interaction test. Record existing test results before modifying this path: `php vendor/bin/pest tests/Unit/DocumentPreviewInteractionTest.php` (expect passing tests; document any environment failure).
- [ ] Move the existing state and methods from the Blade `x-data` object into a module factory, without rewriting its algorithm. Accept the translated default title as input. Preserve a fresh state object per component. Replace both embedded translated title expressions with that supplied value.
- [ ] Import/register the module through `resources/js/app.js`. Retain only a short factory invocation and existing event bindings in Blade. Check the installed Alpine/Flux integration before selecting registration; module code cannot assume a free `$flux` variable exists outside Alpine's expression scope. Use the supported component magic access or explicitly supply the existing modal callback. Confirm registration precedes component initialization and survives `wire:navigate` without duplicate global listeners.
- [ ] Adapt the existing Node-based behavioral fixture in `DocumentPreviewInteractionTest.php` to load the extracted module and inject its browser/Flux collaborators. Retain every current assertion: modified/external links, valid documents, MIME failures, image/PDF paths, stale loads, timeout cleanup, abort on destroy, and printing. Do not replace these assertions with source-string checks.
- [ ] Run `php vendor/bin/pest tests/Unit/DocumentPreviewInteractionTest.php tests/Feature/DocumentPreviewTest.php tests/Feature/AttachmentPreviewTest.php tests/Feature/ProviderPaymentAttachmentPreviewTest.php` and resolve regressions caused by the extraction.

### Task 2: Extract standalone document styling

**Files:** Create `resources/css/print-document.css`; modify `resources/views/components/print-document.blade.php` and `vite.config.js`.

- [ ] Copy the complete existing `<style>` contents verbatim into the new stylesheet. Add its path to the existing Laravel Vite input array. Replace the style block with `@vite('resources/css/print-document.css')` in this document's head.
- [ ] Keep this stylesheet out of `resources/css/app.css` and `resources/js/app.js`: its `body`, `table`, and button selectors are intentionally global within standalone document pages. Preserve `@page`, mobile rules, and embedded selectors exactly.
- [ ] Retain the single inline `window.print()` handler unless an already-needed document script makes removal natural; do not add the full application bundle or an otherwise unnecessary module for that line.
- [ ] Run `npm run build` before feature tests that resolve the new Vite manifest entry. Expect the dedicated stylesheet in the generated manifest. Run `php vendor/bin/pest tests/Feature/DocumentPreviewTest.php tests/Feature/MobileRecordsTest.php tests/Unit/MobileRecordsViewTest.php`. Change existing assertions only where they depend on the old asset location; preserve rendered-document behavior assertions.

### Task 3: Prepare service and payment data in controllers

**Files:** Modify `app/Http/Controllers/Provider/ModuleController.php`, `resources/views/provider/service.blade.php`, `app/Http/Controllers/Consumer/PortalController.php`, and `resources/views/consumer/payments.blade.php`. Relevant existing tests: `tests/Feature/ProviderModulesTest.php`, `tests/Feature/CombinedPaymentTest.php`, `tests/Feature/ClientPortalTest.php`.

- [ ] In `ModuleController::service()`, alongside the current service-options loop, prepare balances keyed by consumer ID from the existing grouped, eager-loaded `$bills`. Use the exact current `bcadd(..., 2)` reduction and `'0.00'` initial value from `provider/service.blade.php`. Pass the prepared balances to the view; render the corresponding consumer value with a `'0.00'` fallback. Do not change query scope, eligibility logic, or presentation-only action label selection.
- [ ] In the payments branch of `PortalController::page()`, after both selected-bill and retry-bill insertion, move the exact five assignments currently inside `consumer/payments.blade.php`'s form `@php` block into `$data` entries: `selectedBill`, `paymentScope`, `billBalances`, and both stages of `initialAmount`. Use the finalized `$data['bills']` and existing `$data['allBillsTotal']`. Preserve `old()` priority, `FILTER_VALIDATE_INT`, decimal strings, and `is_scalar()` guard. Delete only that template preparation block; retain the thin Alpine payment binding and its `fillAmount()` behavior.
- [ ] Preserve existing regression assertions in `CombinedPaymentTest.php`, especially `payment modal prefills remaining balance and retains an entered partial amount on retry` and the malformed/array old-input cases near the end. Extend an existing feature test only if a real preserved edge case is uncovered; do not add tests that merely assert which file contains the assignments.
- [ ] Run `php -l app/Http/Controllers/Provider/ModuleController.php` and `php -l app/Http/Controllers/Consumer/PortalController.php` (expect no syntax errors). Run `php vendor/bin/pest tests/Feature/ProviderModulesTest.php tests/Feature/CombinedPaymentTest.php tests/Feature/ClientPortalTest.php` (expect passing tests).

### Task 4: Integration check and review

- [ ] Review the diff for exact arithmetic, unchanged validation and access checks, untouched Livewire single-file components/chart logic, and no unrelated `tools/` changes. Run `git diff --check`.
- [ ] Browser-check a document link after a full load and after `wire:navigate`; verify modal opens, closes, reopens, and cancels an in-flight request without stale content or console errors. Check image and PDF attachments, print/save controls, and the original-document fallback.
- [ ] Check standalone and embedded bill/receipt/report pages at desktop and mobile widths and in print preview. Confirm styles are loaded from the dedicated asset and ordinary application pages retain their styling. Check partial payment retry values and a service consumer with multiple connections.
- [ ] If browser execution is unavailable, report that limitation explicitly; do not claim browser verification. Obtain the coordinator's independent review for the substantive refactor, with the stronger required review route because payment preparation is touched.
- [ ] Report changed responsibilities and actual test/build results. Do not claim measured performance improvements. Do not run `php artisan test`, `composer test`, or `composer ci:check` automatically.

## Plan self-review

The four approved responsibilities each have a task and concrete verification paths. Asset initialization, translation injection, print scoping, payment retry behavior, exact arithmetic, and existing test adaptation are covered. No additional dependency, API, authorization change, or framework migration is planned.
