# Repository Guidelines

## Project Structure & Module Organization
This repository is a Laravel 13 application with Filament. Core backend code lives in `app/`, HTTP entry points in `routes/`, configuration in `config/`, and database assets in `database/` (`migrations/`, `factories/`, `seeders/`). Frontend assets are in `resources/` with CSS in `resources/css`, JavaScript in `resources/js`, and Blade views in `resources/views`. Public build output is served from `public/`. Tests live in `tests/Feature` and `tests/Unit`.

## Build, Test, and Development Commands
Use Composer for PHP workflows and npm for frontend assets.

- `composer setup`: install PHP and JS dependencies, create `.env`, generate the app key, migrate the database, and build assets.
- `composer dev`: start the local Laravel stack, queue listener, logs, and Vite concurrently.
- `composer test`: clear config cache and run the test suite.
- `composer lint:check`: run `pint` in check mode and `rector` in dry-run mode.
- `composer lint:fix`: apply `pint` formatting and Rector fixes.
- `composer lint:static`: run PHPStan via Larastan.
- `npm run dev`: start the Vite dev server.
- `npm run build`: create the production frontend build.

## Coding Style & Naming Conventions
Follow standard Laravel conventions: PSR-4 namespaces, one class per file, and descriptive class names such as `UserResource` or `CreateOrderAction`. Use 4 spaces for PHP indentation. Keep Blade view names lowercase with hyphen or dot separators when appropriate. Format PHP with `vendor/bin/pint`; use Rector for automated refactors and PHPStan for static analysis before opening a PR.

Do not add Laravel's default scaffold comments such as `Run the migrations.`, `Reverse the migrations.`, or `Get the attributes that should be cast.` when creating or editing files. In migrations, do not implement the `down()` method body; leave rollback logic out unless explicitly requested.

## Padrão para Models Eloquent
Toda model Eloquent deve possuir PHPDoc acima da classe.

O PHPDoc deve documentar:

- Todas as propriedades persistidas da tabela
- Campos nullable
- Campos de data usando `Illuminate\Support\Carbon`
- Relacionamentos com `@property-read`
- Collections de relacionamentos com `Illuminate\Database\Eloquent\Collection<int, Model>`

Exemplo:

```php
/**
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Charge> $charges
 */
class Customer extends Model
{
    // ...
}
```

Ao criar ou alterar uma model, o PHPDoc deve ser mantido atualizado com os campos, casts e relacionamentos da model.

## Testing Guidelines
The project uses Pest on top of PHPUnit (`tests/Pest.php`, `phpunit.xml`). Put request and integration tests in `tests/Feature`; isolated domain logic goes in `tests/Unit`. Name test files with the `*Test.php` suffix, for example `InvoiceCalculatorTest.php`. Run `composer test` locally before pushing. The default test environment uses in-memory SQLite.

For any considerable change, run `composer lint:check` and `composer lint:static` before finishing the task. If either command cannot be run, call that out explicitly in the final handoff.

## Commit & Pull Request Guidelines
Current history follows Conventional Commits (`feat: ...`), so prefer prefixes like `feat:`, `fix:`, `refactor:`, and `test:`. Keep commits focused and atomic. Pull requests should include a short description, any setup or migration notes, linked issues when relevant, and screenshots for UI changes in Filament or Blade views.

## Configuration Tips
Start from `.env.example`. Never commit secrets. If you add new environment variables, document them in the PR and keep defaults compatible with local development.
