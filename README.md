# Animal Rating

Small Symfony application that lets visitors record their favourite animal with a
score, and view aggregated statistics.

- `/` — submit your name, an animal and a score (0–100).
  Animal names are case-insensitive and stored consistently. Invalid input is not
  saved and the error is shown to the user.
- `/admin` — animals ranked by popularity (most-cited first), with the number of
  people who cited each animal and their average score. Ties on the vote count are
  broken by the higher average score.

## Favourite-animals rule

Each user keeps at most **3 animals**:

- Submitting a new animal adds it to the user's list.
- Resubmitting an animal the user already has updates its score and marks it as the
  latest submission.
- When the user exceeds 3 animals, the list is trimmed: the **last submitted animal
  is always kept**, plus the **2 others with the highest score**. The remaining
  entries are removed automatically.

A user cannot have the same animal twice, enforced by a unique `(name, animal)`
index. The trimming logic lives in `App\Service\VoteManager`.

## Requirements

- PHP 8.2+
- Composer
- SQLite (`ext-pdo_sqlite`)

## Installation

```bash
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console tailwind:build   # downloads the standalone Tailwind binary on first run
```

## Run

```bash
symfony server:start
# or, without the Symfony CLI:
php -S localhost:8000 -t public
```

During development you can rebuild the CSS automatically:

```bash
php bin/console tailwind:build --watch
```

Then open http://localhost:8000/ and http://localhost:8000/admin.

## Tests

The test suite uses a dedicated SQLite database (`var/data_test.db`, configured in
`.env.test`) and rebuilds the schema before each test, so no manual migration is
required.

```bash
php bin/phpunit
```

## Tech stack

- PHP 8.2+ / Symfony 7
- Doctrine ORM + SQLite
- Symfony Form + Validator (with CSRF protection)
- Twig + Tailwind CSS (via AssetMapper and `symfonycasts/tailwind-bundle`)
- Functional tests with `WebTestCase`
