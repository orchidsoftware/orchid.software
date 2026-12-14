---
title: Фильтры
description: Фильтры помогают пользователю быстрее находить нужные записи.
---

Фильтры помогают пользователю быстрее находить нужные записи. Например, в каталоге
можно отобрать товары по бренду и цене. Значения для фильтрации берутся из параметров HTTP-запроса.

В списке пользователей можно искать по имени, фильтровать по городу из профиля и сортировать
по дате регистрации. Вот как будут выглядеть параметры в адресной строке.

| Что нужно сделать | Параметры запроса |
| --- | --- |
| Найти пользователей по имени | `?filter[name]=Alex` |
| Показать недавно зарегистрированных первыми | `?sort=-created_at` |
| Отсортировать по имени, а при совпадении имён — по убыванию ID | `?sort[]=name&sort[]=-id` |
| Выбрать пользователей с профилем в Париже | `?filter[profile.city]=Paris` |
| Отсортировать по городу в обратном алфавитном порядке | `?sort=-profile.city` |
| Выбрать пользователей с английской локалью в JSON | `?filter[metadata->locale]=en` |
| Отсортировать по значению в JSON | `?sort=metadata->locale` |

Используйте одно и то же имя в атрибутах модели, в `TD::make()` и в URL.
Точка в `profile.city` обозначает переход к связанной модели,
а `->` в `metadata->locale` — [ключ внутри JSON](/ru/docs/filters/#znaceniia-json).

В разделе [«Автоматическая HTTP фильтрация и сортировка»](/ru/docs/filters/#avtomaticeskaia-http-filtraciia-i-sortirovka)
показано, как разрешить эти параметры в модели.

## Классический фильтр

Для сложных условий вы можете создать собственный фильтр Eloquent. Например, найдём записи,
у которых значение колонки `demo` совпадает с параметром `query`. Для создания фильтра выполните команду.

```shell
php artisan orchid:filter QueryFilter
```

Это создаст класс фильтра в папке `app/Orchid/Filters`. Пример фильтра:

```php
namespace App\Orchid\Filters;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
use Orchid\Screen\Field;
use Orchid\Screen\Fields\Input;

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
    public function display(): array
    {
        return [
            Input::make('query')
                ->type('text')
                ->value($this->request->input('query'))
                ->placeholder('Search...')
                ->title('Search'),
        ];
    }
}
```

Фильтр сработает при наличии хотя бы одного параметра, указанного в массиве `$parameters`. Если массив будет пуст, то
фильтр будет работать при каждом запросе.

> **Примечание.** Вы можете использовать одни и те же фильтры для разных моделей.

Для использования фильтров требуется подключить трейт `Orchid\Filters\Filterable` в вашу модель и передавать в функцию
`filters` массив классов:

```php
use App\Model;
use App\Orchid\Filters\QueryFilter;

Model::filters([QueryFilter::class])->simplePaginate();
```

## Selection

Когда вам нужно отобразить фильтры и применить их к модели, их удобнее сгруппировать, создав отдельный слой «Selection».
Для создания нового слоя выполните команду:

```shell
php artisan orchid:selection MySelection
```

В этом классе есть один-единственный метод, в котором необходимо перечислить все фильтры, которые должны отображаться и
применяться, например:

```php
namespace App\Orchid\Layouts;

use App\Orchid\Filters\CreatedFilter;
use App\Orchid\Filters\SearchFilter;
use Orchid\Screen\Layouts\Selection;

class MySelection extends Selection
{
    /**
     * @return class-string<\Orchid\Filters\Filter>[]
     */
    public function filters(): array
    {
        return [
            SearchFilter::class,
            CreatedFilter::class,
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
use App\Orchid\Layouts\MySelection;

public function layout(): array
{
    return [
        MySelection::class,
    ];
}
```

## Автоматическая HTTP фильтрация и сортировка

Чтобы модель реагировала на параметры HTTP-запроса, добавьте трейт `Filterable` и укажите доступные колонки.
В атрибуте `FilterableBy` для каждой колонки задайте класс фильтра, а в `SortableBy` перечислите колонки,
по которым можно сортировать записи.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\Like;
use Orchid\Filters\Types\Where;
use Orchid\Filters\Types\WhereDate;
use Orchid\Filters\Types\WhereDateBetween;
use Orchid\Filters\Types\WhereIn;
use Orchid\Filters\Types\WhereMinMax;

#[FilterableBy([
    'id'            => Where::class,
    'user_id'       => WhereIn::class,
    'rating'        => WhereMinMax::class,
    'content'       => Like::class,
    'publish_at'    => WhereDate::class,
    'created_at'    => WhereDateBetween::class,
    'deleted_at'    => WhereDateBetween::class,
])]
#[SortableBy([
    'id',
    'user_id',
    'rating',
    'content',
    'publish_at',
    'created_at',
    'deleted_at',
])]
class Post extends Model
{
    use Filterable;
}
```

Теперь вызовите метод `filters()` при построении запроса.

```php
Post::filters()->defaultSort('id')->paginate();
```

Посмотрим, как параметры из адресной строки влияют на запрос к базе данных.
Если пользователь помнит лишь часть текста, ему достаточно ввести её в поле поиска.

```php
// ?filter[content]=Laravel
$model->whereLike('content', '%Laravel%');

// ?filter[user_id]=1,2,3
$model->whereIn('user_id', [1, 2, 3]);
```

Фильтр `WhereIn` также принимает массив, например `?filter[user_id][]=1&filter[user_id][]=2`.
Для точного совпадения используйте `Where`, а для поиска без учёта регистра в PostgreSQL — `ILike`.

А если мы хотим найти публикации с рейтингом не ниже четырёх, созданные с начала года?
У `WhereMinMax` и `WhereDateBetween` можно указать обе границы или любую из них.

```php
// ?filter[rating][min]=4&filter[created_at][start]=2026-01-01
$model->where('rating', '>=', 4)
    ->whereDate('created_at', '>=', '2026-01-01');
```

Для верхней границы укажите `max` или `end` соответственно. Для диапазона с двумя границами
подойдёт и `WhereBetween`. Например, для `'price' => WhereBetween::class` передайте
`?filter[price][]=10&filter[price][]=20`. Для поиска за конкретную дату используйте `WhereDate`.
Все эти классы находятся в `Orchid\Filters\Types`.

Посмотрим, как работает сортировка. Знак `-` перед именем колонки меняет направление на убывающее.

```php
// http://example.com/demo?sort=content
$model->orderBy('content', 'asc');

// http://example.com/demo?sort=-content
$model->orderBy('content', 'desc');
```

Чтобы отсортировать записи по нескольким колонкам, передайте `?sort[]=-rating&sort[]=id`.
Первыми будут записи с наибольшим рейтингом, а при одинаковом рейтинге — с меньшим ID.
Если колонка повторяется, первое упоминание задаёт её место, а последнее — направление.
Если порядок ещё не задан, сработает `defaultSort('id')`.

Такую сортировку удобно использовать в таблицах. Например, если в `SortableBy` указана
колонка `name`, вызовите `sort()`, чтобы сделать её заголовок активным.

```php
use Orchid\Screen\TD;

TD::make('name')->sort();
```

Если для колонки разрешён и поиск, добавьте `filter()`. Например, для `content` из модели выше
это будет выглядеть так.

```php
TD::make('content')->sort()->filter();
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

В методе `query()` экрана вызовите `filters()`. Если вы выводите город в таблице,
загрузите профили вместе с пользователями с помощью `with('profile')`.

```php
$users = User::with('profile')->filters()->paginate();
```

| Параметры запроса | Результат |
| --- | --- |
| `?filter[profile.city]=Paris` | Только пользователи, у которых в профиле указан Париж |
| `?sort=profile.city` | Пользователи в алфавитном порядке по городу |
| `?sort=-profile.city` | Пользователи в обратном алфавитном порядке по городу |

При сортировке в списке остаются и пользователи без профиля.
Для поиска и сортировки в таблице используйте `TD::make('profile.city')->filter()->sort()`.

Сортировка поддерживает прямые связи `HasOne` и неполиморфные связи `BelongsTo`. Если у пользователя
несколько профилей, определите `profile()` через `latestOfMany()`, чтобы фильтр, сортировка и таблица
использовали последний профиль. Для сортировки по количеству публикаций
используйте `withCount('posts')`, как в примере выше.

### Значения JSON

Допустим, в колонке `metadata` хранятся язык публикации и список доступных переводов.

```json
{"locale": "en", "locales": ["en", "fr"]}
```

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

#### Вложенные ключи JSON

А если текст публикации хранится на нескольких языках? Допустим, в колонке `content`
для каждого языка есть свой заголовок.

```json
{"ru": {"name": "Первые шаги в Laravel"}, "en": {"name": "Getting started with Laravel"}}
```

Чтобы искать и сортировать по русскому заголовку, укажите весь путь до него.
В этом примере разрешим его только для одного запроса.

```php
$posts = Post::query()->filters(
    filterableBy: ['content->ru->name' => Like::class],
    sortableBy: ['content->ru->name'],
);
```

Добавьте к адресу страницы `?filter[content->ru->name]=Laravel&sort=-content->ru->name`.
Orchid добавит к запросу те же условия, что и в следующем примере.

```php
$posts = Post::query()
    ->whereLike('content->ru->name', '%Laravel%')
    ->orderByDesc('content->ru->name');
```

Чтобы изменить направление сортировки, уберите минус перед `content`.
Старые ссылки с `?sort=content.ru.name` также работают. Для фильтра используйте
`filter[content->ru->name]`, чтобы отличить вложенный ключ от поля связанной модели.

### Пользовательская сортировка

Допустим, избранные публикации должны оставаться в начале списка при любом порядке заголовков.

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

Объявляйте `FilterableBy` и `SortableBy` над классом модели. Каждый список независимо наследуется от ближайшего
родителя с соответствующим атрибутом. Объявление в дочерней модели заменяет весь список.
`#[FilterableBy([])]` или `#[SortableBy([])]` явно отключает унаследованный список.
Если объявления нет во всей иерархии, список пуст. Автоматического объединения нет.

Свойства `$allowedFilters` и `$allowedSorts` больше не читаются. Перенесите и переопределения в дочерних моделях,
иначе начнут действовать атрибуты родителя. См. [руководство по переходу на 15.x](/ru/docs/upgrade).
Списки URL-параметров не заменяют авторизацию и ограничения доступа к данным клиента.
