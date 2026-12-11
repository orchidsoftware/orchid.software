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
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Filterable;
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

### Сортировка

Параметр `?sort=created_at` задаёт порядок по возрастанию. Для убывания добавьте `-` перед именем колонки.

Для сортировки по нескольким колонкам перечислите их в `sort[]`. Orchid сравнивает ключи без начального `-`.
Первое появление ключа задаёт его позицию, последнее задаёт направление.
Например, `?sort[]=-title&sort[]=id&sort[]=title` сортирует по заголовку по возрастанию, затем по ID.

Вызовите `defaultSort()`, чтобы задать сортировку по умолчанию.

```php
$posts = Post::filters()->defaultSort('created_at', 'desc')->paginate();
```

### Фильтры и сортировки для одного запроса

В аргументах `filterableBy` и `sortableBy` можно указать доступные на экране колонки.
Например, `withCount('posts')` добавляет к запросу колонку `posts_count`. Разрешите сортировку
по ней только на этом экране.

```php
$users = User::query()
    ->withCount('posts')
    ->filters(
        filterableBy: ['name' => Like::class],
        sortableBy: ['name', 'posts_count'],
    )
    ->paginate();
```

По запросу `?filter[name]=Alex&sort=-posts_count` вы получите пользователей, чьи имена содержат
Alex. Первыми будут пользователи с наибольшим количеством публикаций.

Каждый аргумент заменяет соответствующий список модели только для этого запроса. Пропустите
аргумент, чтобы сохранить список модели, или передайте `[]`, чтобы его отключить. Например,
`filters(sortableBy: ['posts_count'])` сохраняет фильтры модели и разрешает сортировку только
по количеству публикаций.

### Передача HTTP-запроса

По умолчанию `filters()` использует текущий HTTP-запрос Laravel. Чтобы выбрать другой запрос,
передайте его в `HttpFilter`. Orchid читает значения фильтров и порядок сортировки при вызове
`filters()`, поэтому учитывает изменения, внесённые после создания `HttpFilter`.

```php
use Orchid\Filters\HttpFilter;

$filter = new HttpFilter($request);

$request->merge(['sort' => '-created_at']);

$posts = Post::filters(httpFilter: $filter)->get();
```

Фильтры колонок и пользовательские фильтры, переданные в `filters()` напрямую или через
`Selection`, получают один и тот же HTTP-запрос. В пользовательском фильтре можно прочитать
заголовок через `$this->request->header('X-Locale')`. Если фильтр изменит запрос, следующие
фильтры увидят изменения.

### Колонки связанных моделей

Чтобы обратиться к колонке связанной модели, используйте точку. Например, если у `User` есть связь
`profile()`, добавьте к модели `User` эти атрибуты.

```php
#[FilterableBy(['profile.city' => Where::class])]
#[SortableBy(['profile.city'])]
```

`?filter[profile.city]=Paris` выбирает пользователей с профилем в Париже. `?sort=-profile.city` сортирует
пользователей по городу в порядке убывания и включает пользователей без профиля.

Чтобы показать город в таблице, используйте `TD::make('profile.city')->filter()->sort()` и загрузите
связь через `with('profile')` в запросе экрана.

Сортировка поддерживает прямые связи `HasOne` и неполиморфные связи `BelongsTo`. Если у пользователя
несколько профилей, определите `profile()` через `latestOfMany()`, чтобы фильтр, сортировка и таблица
использовали последний профиль. Чтобы отсортировать пользователей по количеству их записей,
укажите [свой обработчик](/ru/docs/filters/#polzovatelskaia-sortirovka).

### Значения JSON

Чтобы обратиться к значению в колонке JSON, используйте `->`.

```php
#[FilterableBy(['metadata->locale' => Where::class])]
#[SortableBy(['metadata->locale'])]
```

`?filter[metadata->locale]=en` выбирает записи с английской локалью. `?sort=metadata->locale` сортирует их по локали.
Для первого элемента массива используйте индекс, например `metadata->locales->0`. Значения фильтра приходят из URL
в виде строк. Правила сравнения и сортировки чисел в JSON зависят от СУБД.

Укажите `metadata` в `SortableBy`, чтобы разрешить сортировку внутри колонки. Если в имени ключа JSON есть точка,
объявите его явно, например `#[SortableBy(['metadata', 'metadata->section.name'])]`.

Чтобы вывести локаль в таблице, приведите `metadata` к типу `array` в модели и задайте вывод через `render()`.

```php
TD::make('metadata->locale', 'Локаль')
    ->filter()
    ->sort()
    ->render(fn (Post $post) => e($post->metadata['locale'] ?? ''));
```

### Пользовательская сортировка

Укажите для ключа сортировки класс с методом `__invoke()`. Orchid создаёт обработчик через контейнер Laravel
и передаёт в метод запрос Eloquent, ключ и направление сортировки (`asc` или `desc`).

```php
#[SortableBy(['title' => TitleSort::class])]
```

Например, при `?sort=-title` избранные записи идут первыми. Внутри каждой группы заголовки идут по убыванию.

```php
use Illuminate\Database\Eloquent\Builder;

final class TitleSort
{
    /** @param 'asc'|'desc' $direction */
    public function __invoke(Builder $query, string $property, string $direction): void
    {
        $query
            ->orderByDesc('featured')
            ->orderBy($property, $direction);
    }
}
```

## Наследование атрибутов

Дочерняя модель наследует `FilterableBy` и `SortableBy` независимо. Объявите атрибут в дочерней модели,
чтобы заменить соответствующий список. Передайте `[]`, чтобы его отключить.
