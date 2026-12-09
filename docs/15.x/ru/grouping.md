---
title: Макеты группировки
---

## Аккордеон

Аккордеоны полезны, когда Вы хотите переключаться между скрытием и отображением большого количества контента:

![Accordion](/img/layouts/accordion.png)

Аккордеоны поддерживают короткий синтаксис через вызов статического метода, что не требует создания отдельного класса:

```php
use Orchid\Support\Facades\Layout;

public function layout(): array
{
    return [
        Layout::accordion([
            'Personal Information' => [
                Layout::rows([
                    Input::make('user.name')
                        ->type('text')
                        ->required()
                        ->title('Name')
                        ->placeholder('Name'),

                    Input::make('user.email')
                        ->type('email')
                        ->required()
                        ->title('Email')
                        ->placeholder('Email'),
                ]),
            ],
            'Billing Address'      => [
                Layout::rows([
                    Input::make('address')
                        ->type('text')
                        ->required()
                        ->title('Адрес доставки')
                        ->placeholder('Ул. Ленина дом 14 оф.162'),
                ]),
            ],
        ]),
    ];
}
```

Ключи будут использованы в качестве заголовков.

Обратите внимание, что Вы можете указывать в качестве значений и имя класса в нижнем регистре:

```php
public function layout(): array
{
    return [
        Layout::accordion([
            'Personal Information' => PersonalInformationRow::class,
            'Billing Address'      => BillingAddressRow::class,
        ]),
    ];
}
```

## Колонки

Колонки полезны, когда Вам необходимо сгруппировать контент.

![Columns](/img/layouts/columns.png)

Колонки поддерживают короткий синтаксис через вызов статического метода, что не требует создания отдельного класса:

```php
use Orchid\Support\Facades\Layout;

public function layout(): array
{
    return [
        Layout::columns([
           TableExample::class,
           RowExample::class,
        ]),
    ];
}
```

## Набор фильтров

Для группировки фильтров, их сброса и применения, существует отдельный слой `Selection`, в котором они указываются.

Для создания исполните команду:

```php
php artisan orchid:selection MySelection
```

Пример класса:

```php
namespace App\Orchid\Layouts;

use Orchid\Filters\Filter;
use App\Orchid\Filters\CreatedFilter;
use App\Orchid\Filters\SearchFilter;
use Orchid\Screen\Layouts\Selection;

class MySelection extends Selection
{
    /**
     * @return Filter[]
     */
    public function filters(): array
    {
        return [
          SearchFilter::class,
          CreatedFilter::class
        ];
    }
}
```

## Табы

Табы группируют контент и помогают в навигации. Полезны, когда Вы хотите переключаться между скрытием и отображением
большого количества контента:

![Tabs](/img/layouts/tabs.png)

Табы поддерживают короткий синтаксис через вызов статического метода, что не требует создания отдельного класса:

```php
use Orchid\Support\Facades\Layout;

public function layout(): array
{
    return [
        Layout::tabs([
            'Personal Information' => [
                Layout::rows([
                    Input::make('user.name')
                        ->type('text')
                        ->required()
                        ->title('Name')
                        ->placeholder('Name'),

                    Input::make('user.email')
                        ->type('email')
                        ->required()
                        ->title('Email')
                        ->placeholder('Email'),
                ]),
            ],
            'Billing Address'      => [
                Layout::rows([
                    Input::make('address')
                        ->type('text')
                        ->required()
                        ->title('Адрес доставки')
                        ->placeholder('Ул. Ленина дом 14 оф.162'),
                ]),
            ],
        ]),
    ];
}
```

Ключи будут использованы в качестве заголовков.

Обратите внимание, что Вы можете указывать в качестве значений и строчное имя класса:

```php
public function layout(): array
{
    return [
        Layout::tabs([
            'Personal Information' => PersonalInformationRow::class,
            'Billing Address'      => BillingAddressRow::class,
        ]),
    ];
}
```

По умолчанию активной является либо первая, либо последняя активная вкладка. сли вам нужно явно определить активную
вкладку, вы можете сделать это с помощью метода `->activeTab($key)`:

```php
public function layout(): array
{
    return [
        Layout::tabs([
            'Personal Information' => PersonalInformationRow::class,
            'Billing Address'      => BillingAddressRow::class,
        ])->activeTab('Billing Address'),
    ];
}
```

## Ручной порядок

Используйте `Layout::sortable()`, чтобы менять порядок записей в списке. Orchid сохраняет позицию каждой записи
в колонке `order`.

Добавьте в таблицу целочисленную колонку `order`.

```php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

Schema::table('ideas', function (Blueprint $table): void {
    $table->unsignedInteger('order')->default(0);
});
```

Подключите трейт `HasManualOrder` в модели.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Platform\Concerns\HasManualOrder;

class Idea extends Model
{
    use HasManualOrder;
}
```

Загрузите записи через `sorted()` и передайте тот же ключ из `query()` в `Layout::sortable()`.

```php
namespace App\Orchid\Screens;

use App\Models\Idea;
use Orchid\Screen\Screen;
use Orchid\Screen\Sight;
use Orchid\Support\Facades\Layout;

class IdeaOrderScreen extends Screen
{
    public function query(): array
    {
        return [
            'ideas' => Idea::sorted()->get(),
        ];
    }

    public function layout(): array
    {
        return [
            Layout::sortable('ideas', [Sight::make('title')]),
        ];
    }
}
```

Чтобы переместить запись, перетащите её за ручку или переведите фокус на ручку и нажмите стрелку вверх или вниз.

### Другая колонка для позиции

Если позиции хранятся в другой колонке, верните её имя из метода модели `getSortColumnName()`.

```php
public function getSortColumnName(): string
{
    return 'position';
}
```
