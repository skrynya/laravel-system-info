# Laravel System Info

[English version](README.md)

Типізована діагностика Laravel, середовища виконання, бази даних, сховища та сервісів лише для читання. Без frontend, маршрутів, міграцій, планових задач або автоматичних мережевих перевірок. Підходить для захищеної дозволами сторінки інформації про систему чи задачі моніторингу застосунку.

**Вимоги:** PHP 8.3+, Laravel 12/13. Для PostgreSQL підтримується розмір бази даних; для інших PDO-драйверів відображається підключення та доступна версія сервера. SDK Meilisearch та підтримка Redis потрібні лише для відповідних перевірок.

## Встановлення

```bash
composer require skrynya/laravel-system-info
php artisan vendor:publish --tag=system-info-config
```

Laravel автоматично виявляє service provider.

## Знімок системи

Викликай сервіс явно зі свого контролера, команди або задачі. Діагностика має глобальний масштаб, тому перевіряй відповідний дозвіл перед поверненням даних.

```php
use Illuminate\Http\Request;
use Skrynya\Laravel\SystemInfo\SystemInfo;

public function __invoke(Request $request, SystemInfo $systemInfo)
{
    // Перевір глобальний дозвіл на перегляд інформації про систему.
    $snapshot = $systemInfo->snapshot($request, applicationVersion: '2026.12.1');

    return response()->json($snapshot);
}
```

`SystemSnapshot` містить типізовані readonly-об’єкти:

- `checkedAt`: час перевірки, серіалізований за ISO 8601.
- `application`: назва й опційна версія застосунку, версія Laravel, середовище, debug, режим обслуговування, часовий пояс і локалі.
- `server`: ОС, ядро, архітектура, ПЗ вебсервера з переданого запиту та опційне ім’я хоста.
- `php`: версія PHP і SAPI, використання пам’яті та пік у байтах, ліміти пам’яті/завантаження/POST і часу виконання, OPcache та JIT. Недоступні показники залишаються невідомими.
- `database`: стан, драйвер, версія сервера й розмір бази PostgreSQL у байтах.
- `storage`: загальний, вільний і зайнятий обсяги в байтах, відсоток використання, доступність запису у сховище та кеш запуску.
- `runtime`: драйвери кешу, сесій, черг і broadcasting; кешування конфігурації, маршрутів і подій.
- `services`: результати `ServiceInfo` за ключами, наприклад `$snapshot->service('redis')`.

Стани сервісів: `connected`, `unavailable`, `disabled`. Невідомі числові показники мають значення `null`, а не 0. Недоступна статистика БД не означає, що підключення відсутнє. Версіювання, дизайн, локалізація, дозволи, історія задач і доменні індекси залишаються відповідальністю застосунку.

## Конфігурація

```php
return [
    'version' => env('SYSTEM_INFO_VERSION'),
    'expose_hostname' => false,
    'database' => ['enabled' => true, 'connection' => null],
    'redis' => ['enabled' => null, 'connection' => null],
    'disk_path' => null,
    'probes' => [],
];
```

Перевірка БД використовує основне підключення; можна вказати іменоване підключення або вимкнути перевірку. Redis автоматично виявляє активні Redis-підключення кешу, сесій і черг та перевіряє кожне унікальне. Параметр `redis.enabled` дозволяє примусово увімкнути/вимкнути перевірку, а `redis.connection` — указати конкретне підключення. Пакет використовує клієнти застосунку та їхні таймаути. Установлюй обмежені таймаути підключення в застосунку. Обсяг диска стосується файлової системи локальної директорії (за замовчуванням Laravel storage), а не фізичного хоста чи контейнера БД.

Вбудовані перевірки не виконують SQL-записів, shell-команд і не повертають повну конфігурацію, сирі винятки, рядки підключення, паролі, API-ключі або заголовки запиту. Ім’я хоста вмикається окремо. Навіть інформація про версії та середовище може бути чутливою. Пакет не замінює авторизацію.

## Опційний модуль Meilisearch

Установлюй офіційний PHP SDK лише за потреби:

```bash
composer require meilisearch/meilisearch-php
```

Зареєструй налаштований `Meilisearch\Client` у контейнері застосунку зі службовим ключем і обмеженими HTTP-таймаутами. Не повертай ключ у знімку. Для базової перевірки стану та версії додай модуль до конфігурації:

```php
'probes' => [
    \Skrynya\Laravel\SystemInfo\Probes\MeilisearchProbe::class,
],
```

Або перевір окремо визначений розробником індекс:

```php
use Skrynya\Laravel\SystemInfo\Probes\MeilisearchProbe;

$search = app(MeilisearchProbe::class)->inspect('items');

$search->service->status;
$search->service->version;
$search->index?->status; // ready, index_missing, unavailable, unknown
$search->index?->documents;
$search->index?->indexing;
```

Запитуються лише стан, версія й статистика конкретного індексу. Порожній індекс відрізняється від відсутнього; обмежений ключ може повертати успішний стан без версії. Документи, статистика окремих полів, ключі й тіла помилок не повертаються. Основний пакет не встановлює і не викликає Meilisearch автоматично.

## Власні перевірки сервісів

Реалізуй `ServiceProbe`, задай унікальний стабільний ключ і зареєструй клас у `probes`. Laravel резолвить залежності через контейнер. Помилка створення або виконання перевірки перетворюється на стан unavailable, решта перевірок продовжує працювати.

```php
use Skrynya\Laravel\SystemInfo\Contracts\ServiceProbe;
use Skrynya\Laravel\SystemInfo\Data\ServiceInfo;
use Skrynya\Laravel\SystemInfo\Enums\ServiceStatus;

final class ExampleProbe implements ServiceProbe
{
    public static function key(): string
    {
        return 'example';
    }

    public function check(): ServiceInfo
    {
        // Реалізуй обмежену в часі перевірку лише для читання.
        return new ServiceInfo(ServiceStatus::Connected, '1.0.0');
    }
}
```

Власні probes — довірений код застосунку. Повертай лише метадані, дозволені для перегляду, а не секрети або тексти винятків.

## Розробка

```bash
composer install
composer lint
composer test
```

Тести з mock-об’єктами не потребують реальних сервісів. Для опційних інтеграційних тестів явно вкажи адреси одноразових сервісів: `SYSTEM_INFO_TEST_PGSQL_HOST`, `SYSTEM_INFO_TEST_REDIS_HOST`, `SYSTEM_INFO_TEST_MEILI_HOST`, `SYSTEM_INFO_TEST_MEILI_KEY`. PostgreSQL потребує базу/користувача `system_info_test` і пароль `system-info-test-only`; використовуються стандартні внутрішні порти. Не спрямовуй інтеграційні тести на production. CI перевіряє Laravel 12/13 на PHP 8.3–8.6.

Ліцензія MIT.
