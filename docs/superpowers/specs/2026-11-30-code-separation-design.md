# Approved code separation design

The user approved the focused scope on 2026-11-30: separate substantial inline code within the existing Laravel application while preserving behavior. This improves code organization; no performance gain is claimed without measurement.

## Boundaries

- Move the Alpine document viewer state and methods from `resources/views/components/document-preview.blade.php` into `resources/js/document-preview.js`, imported by `resources/js/app.js`. Keep markup, translated initial values, and declarative event bindings in Blade. Preserve initialization on full loads and Livewire navigation, Flux modal integration, cleanup, stale-request protection, timeout, attachment MIME checks, and native printing.
- Move the static style block from `resources/views/components/print-document.blade.php` to `resources/css/print-document.css`. Add it as a Vite entry and load it only in that standalone document template. Its global element rules must never reach ordinary application pages. Preserve screen, embedded, mobile, and print output.
- Move account-wide service balance calculation from `resources/views/provider/service.blade.php` to the existing `ModuleController::service()` preparation. Keep exact decimal arithmetic, provider scoping, and consumer-wide balances across connections.
- Move payment form initialization from `resources/views/consumer/payments.blade.php` to the payments branch of `PortalController::page()`, after selected and retry bills have been added. Preserve old input precedence, bill filtering, decimal strings, all-bills total, scalar amount guard, and empty-bill behavior.

Use existing controllers and asset entry points. No new dependency, service layer, API, database change, route change, or UI redesign. Intentional Livewire single-file components and chart presentation calculations stay as they are. Untracked `tools/` is unrelated and must remain untouched.

The standalone print button's one-line `window.print()` binding can remain: CSS extraction alone creates no natural JavaScript entry point for it. Remove the inline handler only if an already-needed print-document script can own it without loading the application bundle or introducing an otherwise unnecessary module.

## Verification and risks

Reuse the existing document viewer interaction assertions, adjusting their fixture to exercise the extracted module. Run targeted document, payment, service, and mobile regression tests directly through Pest, plus the production asset build and PHP syntax checks. Browser-check initial load and Livewire navigation, attachment errors, close/reopen cleanup, and standalone/embedded printing. Registration timing and global stylesheet leakage are the main new integration risks.

Never run `php artisan test` automatically, including through `composer test` or `composer ci:check`. No commits are required for this work. Execution is already authorized; this document records the approved scope rather than opening another approval gate.
