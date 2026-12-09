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

Метод `Post::filters()` применяет параметры `filter` и `sort` из текущего запроса. Например,
`/posts?filter[title]=laravel&sort=-created_at` ищет записи с `laravel` в заголовке и выводит новые первыми.

Подключите трейт `Filterable` к модели и укажите колонки, по которым можно фильтровать и сортировать записи.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Filterable;
use Orchid\Filters\FilterableBy;
use Orchid\Filters\SortableBy;
use Orchid\Filters\Types\Like;
use Orchid\Filters\Types\Where;

#[FilterableBy(['id' => Where::class, 'title' => Like::class])]
#[SortableBy(['id', 'title', 'created_at'])]
class Post extends Model
{
    use Filterable;
}
```

Вызовите `filters()` в запросе экрана.

```php
$posts = Post::filters()->paginate();
```

### Фильтрация

В `FilterableBy` каждой колонке соответствует класс фильтра. Встроенные фильтры находятся в `Orchid\Filters\Types`.
Используйте `Where` для точного совпадения, а `Like` для поиска по части текста. В примере выше `?filter[id]=42`
выбирает запись с ID 42.

Чтобы выбрать записи с любым из нескольких значений, используйте `WhereIn`. Значения можно передать списком
через запятую или массивом.

```text
?filter[user_id]=1,2,3
?filter[user_id][]=1&filter[user_id][]=2
```

Передайте две границы в `WhereBetween`, например `?filter[price][]=10&filter[price][]=20`. Чтобы задать любую
из границ по имени, используйте `WhereMaxMin`, например `?filter[price][min]=10`.

`WhereDate` выбирает записи за указанную дату. `WhereDateStartEnd` принимает `start` и `end`, например
`?filter[created_at][start]=2026-01-01`. Для поиска через оператор PostgreSQL `ILIKE` используйте `Ilike`.

Для фильтрации по колонке связанной модели используйте свой `Filter` с вызовом `whereHas()`.

### Сортировка

Параметр `?sort=created_at` задаёт порядок по возрастанию. Для убывания добавьте `-` перед именем колонки.

Для сортировки по нескольким колонкам перечислите их в `sort[]`. Orchid сравнивает ключи без начального `-`.
Первое появление ключа задаёт его позицию, последнее задаёт направление.
Например, `?sort[]=-title&sort[]=id&sort[]=title` сортирует по заголовку по возрастанию, затем по ID.

Вызовите `defaultSort()`, чтобы задать сортировку по умолчанию.

```php
$posts = Post::filters()->defaultSort('created_at', 'desc')->paginate();
```

#### Сортировка по значениям JSON

Используйте один и тот же путь через точки в `SortableBy` и в URL.

```php
#[SortableBy(['metadata.rank'])]
```

Параметр `?sort=metadata.rank` сортирует по рангу. Чтобы разрешить пути по всей колонке, укажите
`#[SortableBy(['metadata'])]`. Например, `?sort=-metadata.scores.0` сортирует по первому значению массива
`scores` в порядке убывания.

#### Пользовательская сортировка

Чтобы задать порядок для ключа, укажите класс, реализующий `Orchid\Filters\Sort`. Это подходит и для колонок из `JOIN`.
Чтобы сортировать пользователей по связи `profile()`, добавьте этот атрибут к модели `User`. В примере используется
[Eloquent Power Joins](https://github.com/kirschbaum-development/eloquent-power-joins).

```php
#[SortableBy(['profile.city' => ProfileCitySort::class])]
```

Обработчик получает запрос Eloquent, ключ из `SortableBy` и направление `asc` или `desc`.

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

Вызовите `User::filters()->paginate()` и передайте `?sort=-profile.city`, чтобы отсортировать пользователей по
городу в порядке убывания. Чтобы включить пользователей без профиля, вызовите `orderByLeftPowerJoins()`.

## Наследование атрибутов

Дочерняя модель наследует `FilterableBy` и `SortableBy` независимо. Объявите атрибут в дочерней модели,
чтобы заменить соответствующий список. Передайте `[]`, чтобы его отключить.
