---
title: Фильтры
description: Фильтры служат для упрощения поиска записей с использованием типичного фильтра.
---

Фильтры служат для упрощения поиска записей с использованием типичного фильтра. Например, если вы хотите отфильтровать
каталог продуктов по атрибутам, брендам и т.п. Выборка значений основана на параметрах Http запросов.

> Это не является готовым решением или универсальным средством, вы должны расширить структуру для своих конкретных
> приложений.

## Классический фильтр

Для создания сложных запросов, вы можете использовать фильтры Eloquent, которые позволяют вам полностью управлять собой.
Существует команда для создания нового фильтра:

```php
php artisan orchid:filter QueryFilter
```

Это создаст класс фильтра в папке `app/Http/Filters`. Пример фильтра:

```php
namespace App\Http\Filters;

use Orchid\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

class QueryFilter extends Filter
{

    /**
     * @var array
     */
    public $parameters = ['query'];

    /**
     * @param Builder $builder
     *
     * @return Builder
     */
    public function run(Builder $builder): Builder
    {
        return $builder->where('demo', $this->request->input('query'));
    }

    /**
     * @return Field[]
     */
    public function display() : array
    {
        return [
            Input::make('email')
                ->type('text')
                ->value($this->request->input('email'))
                ->placeholder('Search...')
                ->title('Search')
        ];
    }
}
```

Фильтр сработает при наличии хотя бы одного параметра, указанного в массиве `$parameters`. Если массив будет пуст, то
фильтр будет работать при каждом запросе.

> **Примечание.** Вы можете использовать одни и те же фильтры для разных моделей.

Для использования фильтров требуется подключить трейт `Orchid\Filter\Filterable` в вашу модель и передавать в функцию
`filters` массив классов:

```php
use App\Model;

Model::filters([Filter::class])->simplePaginate();
```

## Selection

Когда вам нужно отобразить фильтры и применить их к модели, их удобнее сгруппировать, создав отдельный слой «Selection».
Для создания нового слоя выполните команду:

```php
php artisan orchid:selection MySelection
```

В этом классе есть один-единственный метод, в котором необходимо перечислить все фильтры, которые должны отображаться и
применяться, например:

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

После этого мы можем применить его к модели:

```php
Model::filters(MySelection::class)->simplePaginate();
```

Поскольку это слой, его также можно использовать для отображения полей на экране:

```php
use Orchid\Support\Facades\Layout;

public function layout(): array
{
    return [
        MySelection::class,
    ];
}
```

## Автоматическая HTTP фильтрация и сортировка

Подключите к модели трейт `Filterable`. В `FilterableBy` сопоставьте ключи фильтров с классами,
а в `SortableBy` перечислите ключи сортировки.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Filterable;
use Orchid\Filters\FilterableBy;
use Orchid\Filters\SortableBy;
use Orchid\Filters\Types\Like;
use Orchid\Filters\Types\Where;

#[FilterableBy(['id' => Where::class, 'title' => Like::class])]
#[SortableBy(['id', 'title', 'rating', 'created_at'])]
class Post extends Model
{
    use Filterable;
}
```

Вызовите `filters()`, чтобы применить параметры `filter` и `sort` из текущего запроса.

```php
Post::filters()->paginate();
```

### Фильтрация

В этом примере `?filter[id]=42` выбирает запись по ID, а `?filter[title]=laravel` ищет по заголовку.
Чтобы добавить условие для другой колонки, укажите её в `FilterableBy` с классом из `Orchid\Filters\Types`.

| Класс фильтра | Пример запроса |
| --- | --- |
| `Where` | `?filter[id]=42` |
| `Like` | `?filter[title]=laravel` |
| `WhereIn` | `?filter[user_id]=1,2,3` |
| `WhereMaxMin` | `?filter[rating][min]=1&filter[rating][max]=5` |
| `WhereBetween` | `?filter[price][]=10&filter[price][]=20` |
| `WhereDate` | `?filter[publish_at]=2026-01-15` |
| `WhereDateStartEnd` | `?filter[created_at][start]=2026-01-01&filter[created_at][end]=2026-01-31` |
| `Ilike` | `?filter[title]=laravel` |

`WhereIn` принимает значения через запятую или массив. `Ilike` использует оператор PostgreSQL `ILIKE`.

Для фильтрации по полю связанной модели используйте свой `Filter` с методом Eloquent `whereHas()`.

### Сортировка

Параметр `?sort=created_at` сортирует по возрастанию, а `?sort=-created_at` по убыванию.

Для сортировки по нескольким ключам используйте `sort[]`. Ключи совпадают, если значения в URL одинаковы
без начального `-`.
При повторе ключ сохраняет первую позицию и получает последнее направление.
Например, `?sort[]=-rating&sort[]=id&sort[]=rating` даёт порядок `rating ASC, id ASC`.

Вызовите `TD::make('created_at')->sort()`, чтобы включить [сортировку в заголовке таблицы](/ru/docs/table/#sortirovka).

#### Сортировка по умолчанию

Метод `defaultSort()` задаёт порядок, если в запросе к базе ещё нет сортировки.

```php
Post::filters()->defaultSort('created_at', 'desc')->paginate();
```

#### Сортировка по значению в JSON

Чтобы сортировать по значениям внутри JSON-колонки, добавьте колонку в `SortableBy`.

```php
#[SortableBy(['metadata'])]
```

Укажите путь в URL через точки. Например, `?sort=metadata.rank` сортирует по рангу,
а `?sort=-metadata.scores.0` сортирует по первому значению массива `scores` в порядке убывания.

#### Пользовательская сортировка

Сопоставьте ключ сортировки с классом, который реализует `Orchid\Filters\Sort`. Например, в модели `User`
со связью `profile()` укажите обработчик для `profile.city`.

```php
#[SortableBy(['profile.city' => ProfileCitySort::class])]
```

Для этого примера установите [Eloquent Power Joins](https://github.com/kirschbaum-development/eloquent-power-joins).
Orchid создаёт обработчик через контейнер Laravel и передаёт ему запрос, ключ из объявления и направление `asc` или `desc`.

```php
use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Sort;

final class ProfileCitySort implements Sort
{
    /** @param 'asc'|'desc' $direction */
    public function __invoke(Builder $query, string $property, string $direction): void
    {
        $query->orderByPowerJoins($property, $direction);
    }
}
```

При вызове `User::filters()->paginate()` параметр `?sort=-profile.city` сортирует пользователей по городу в порядке
убывания. Чтобы сохранить в списке пользователей без профиля, вызовите `orderByLeftPowerJoins()`.

## Наследование атрибутов

Модель наследует каждый атрибут от ближайшего родителя, который его объявляет. Объявите новый список, чтобы заменить
унаследованный, или передайте `[]`, чтобы отключить его.

Перенос существующих моделей описан в [руководстве по переходу на 15.x](/ru/docs/upgrade).
