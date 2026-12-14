# APXTRACT: notes for coding agents

- Read `README.md` and `docs/04-technology-stack.md` first. The stack is locked: Laravel 13 + Livewire 4 + Blade + Alpine + Tailwind v4 + MySQL. Do not add a JS SPA framework or a JSON API.
- UI: use APX UI components (`resources/views/components/ui`). Add new components there and show them on `/styleguide`. Use semantic theme tokens, never raw hex. Do not add third-party UI kits (Flux, WireUI, Mary UI).
- Livewire: class-based components in `app/Livewire`. Lock record IDs with `#[Locked]`, authorize inside every action, keep filter state in the URL with `#[Url]`. Use `wire:model.live.blur`, not `.blur`, for validate-on-blur.
- Authorization: check permissions (`App\Enums\Permission`), not role names, where a permission exists. Staff tools go in the one permission-driven dashboard (D-11), built with APX UI and Livewire, not on public pages. No Filament.
- Before finishing: `composer check` (Pint + Pest) and `npm run build` must pass. `public/build` is committed: run `npm run build` before every commit that touches CSS, JS or Blade classes, and commit the result.
