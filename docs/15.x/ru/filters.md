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

Для реагирования на HTTP параметры, модель должна включать в себя `Filterable`, а так же определение доступных
атрибутов:

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Filterable;
use Orchid\Filters\FilterableBy;
use Orchid\Filters\SortableBy;
use Orchid\Filters\Types\Like;
use Orchid\Filters\Types\Where;
use Orchid\Filters\Types\WhereDate;
use Orchid\Filters\Types\WhereDateStartEnd;
use Orchid\Filters\Types\WhereIn;
use Orchid\Filters\Types\WhereMaxMin;

#[FilterableBy([
    'id'            => Where::class,
    'user_id'       => WhereIn::class,
    'rating'        => WhereMaxMin::class,
    'content'       => Like::class,
    'publish_at'    => WhereDate::class,
    'created_at'    => WhereDateStartEnd::class,
    'deleted_at'    => WhereDateStartEnd::class,
])]
#[SortableBy([
    'id',
    'user_id',
    'rating',
    'publish_at',
    'created_at',
    'deleted_at',
])]
class Post extends Model
{
    use Filterable;
}
```

Использование заключается в вызове метода `filters`:

```php
Post::filters()->defaultSort('id')->paginate();
```

Как будет реагировать сортировка на HTTP параметры:

```php
http://example.com/demo?sort=content
$model->orderBy('content', 'asc');

http://example.com/demo?sort=-content
$model->orderBy('content', 'desc');
```

Отличным способом будет использовать такую сортировку в таблицах. Для того чтобы заголовки колонки стали активными,
используйте:

```php
use Orchid\Screen\TD;

TD::make('name')->sort();
```

Чтобы сортировать по нескольким полям, передайте их по порядку в `sort[]`. При повторе поле сохраняет первую
позицию и получает последнее направление. Например, `?sort[]=-rating&sort[]=id&sort[]=rating` даст
`rating ASC, id ASC`.

### Сортировка по вложенному полю JSON

Укажите селектор Laravel в атрибуте. В HTTP-запросе передайте путь через точки.

```php
#[SortableBy(['metadata->rank'])]
```

`?sort=metadata.rank` сортирует по возрастанию, а `?sort=-metadata.rank` по убыванию. Так разрешён только
указанный путь. Чтобы разрешить пути по всей колонке, укажите `metadata`.

Orchid передаёт селектор в `orderBy` Laravel. PostgreSQL сравнивает извлечённые значения как текст.
Для числовой сортировки используйте собственный `Sort`.

### Пользовательская сортировка поля

Укажите для поля класс, который реализует `Orchid\Filters\Sort`. В том же объявлении можно перечислить обычные поля.

```php
#[SortableBy(['id', 'title' => TitleSort::class])]
```

Orchid создаёт обработчик через контейнер Laravel и передаёт ему Eloquent Builder, имя поля из объявления и направление
`asc` или `desc`. В этом примере записи с одинаковым заголовком сортируются по ID.

```php
use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Sort;

final class TitleSort implements Sort
{
    /** @param 'asc'|'desc' $direction */
    public function __invoke(Builder $query, string $property, string $direction): void
    {
        $query->orderBy($property, $direction)->orderBy('id');
    }
}
```

### Сортировка по полю связанной модели

В модели `User` объявите обработчик для поля связи `profile()`.

```php
#[SortableBy(['profile.city' => ProfileCitySort::class])]
```

Установите [Eloquent Power Joins](https://github.com/kirschbaum-development/eloquent-power-joins) и используйте
`orderByPowerJoins()` в обработчике.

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

Вызовите `User::filters()->paginate()` с параметром `?sort=-profile.city`, чтобы отсортировать пользователей
по городу в порядке убывания. Чтобы сохранить в списке пользователей без профиля, используйте `orderByLeftPowerJoins()`.

Для фильтрации по полю связанной модели используйте свой `Filter` с методом Eloquent `whereHas()`.

## Наследование атрибутов

Объявляйте `FilterableBy` и `SortableBy` над классом модели. Каждый список независимо наследуется от ближайшего
родителя с соответствующим атрибутом. Объявление в дочерней модели заменяет весь список.
`#[FilterableBy([])]` или `#[SortableBy([])]` явно отключает унаследованный список.
Если объявления нет во всей иерархии, список пуст. Автоматического объединения нет.

Свойства `$allowedFilters` и `$allowedSorts` больше не читаются. Перенесите и переопределения в дочерних моделях,
иначе начнут действовать атрибуты родителя. См. [руководство по переходу на 15.x](/ru/docs/upgrade).
Списки URL-параметров не заменяют авторизацию и ограничения доступа к данным клиента.
