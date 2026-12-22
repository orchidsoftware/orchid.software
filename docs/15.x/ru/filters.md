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
| Найти пользователей из Парижа по городу в JSON | `?filter[metadata->city]=Paris` |
| Отсортировать по городу из JSON | `?sort=metadata->city` |

Используйте одно и то же имя в атрибутах модели, в `TD::make()` и в URL.
Точка в `profile.city` обозначает переход к связанной модели,
а `->` в `metadata->city` — [ключ внутри JSON](/ru/docs/filters/#znaceniia-json).

В разделе [«Автоматическая HTTP фильтрация и сортировка»](/ru/docs/filters/#avtomaticeskaia-http-filtraciia-i-sortirovka)
показано, как разрешить эти параметры в модели.

## Классический фильтр

Чтобы добавить поле на экран, наследуйте фильтр от `Orchid\Screen\Filter`.
Если нужно только изменить запрос, используйте `Orchid\Filters\QueryFilter`.

Создадим фильтр для поиска пользователей по адресу электронной почты.

```shell
php artisan orchid:filter EmailFilter
```

В файле `app/Orchid/Filters/EmailFilter.php` опишите поле в `display()`, а условие поиска в `run()`.

```php
namespace App\Orchid\Filters;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Filter;

class EmailFilter extends Filter
{
    public function parameters(): array
    {
        return ['email'];
    }

    public function run(Builder $builder): Builder
    {
        return $builder->where('email', $this->request->input('email'));
    }

    public function display(): iterable
    {
        return [
            Input::make('email')->title('Email'),
        ];
    }
}
```

В экранном фильтре `parameters()` перечисляет ключи запроса для заполнения формы, подписи и сброса фильтра.
По умолчанию достаточно одного из этих ключей. Если фильтр должен срабатывать при каждом запросе,
опустите `parameters()`.

Добавьте трейт `Orchid\Filters\Filterable` в модель и передайте фильтр в `filter()`.

```php
use App\Models\User;
use App\Orchid\Filters\EmailFilter;

User::filter([EmailFilter::class])->simplePaginate();
```

### Фильтры без полей

С помощью `QueryFilter` включим в рассылку только тех пользователей, которые подтвердили
адрес электронной почты. Этому фильтру не нужны данные из формы.

```php
namespace App\Orchid\Filters;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\QueryFilter;

class VerifiedUsersFilter extends QueryFilter
{
    public function run(Builder $builder): Builder
    {
        return $builder->whereNotNull('email_verified_at');
    }
}
```

По умолчанию фильтр применяется при каждом запросе. Чтобы проверять наличие ключа, укажите его в `parameters()`.
Например, `return ['verified'];` подходит и для `?verified=1`, и для `?verified=0`.

Чтобы включать фильтр при `?verified=1` и пропускать его при `?verified=0`, добавьте метод `shouldApply()`.

```php
public function shouldApply(): bool
{
    return $this->request->boolean('verified');
}
```

### Маски параметров

Если в `parameters()` несколько ключей, достаточно любого из них. Вместо индекса массива можно указать `*`.
Например, город можно передать в поле `city` или в одном из адресов.

```php
public function parameters(): array
{
    return ['city', 'addresses.*.city'];
}
```

Даже если в запросе есть и `addresses[0][city]`, и `addresses[1][city]`, Orchid вызовет `run()` один раз.

### Подпись активного фильтра

По умолчанию `Selection` берёт подпись активного фильтра из `Filter::value()`.
Например, чтобы показать `Email: jane@example.com`, переопределите `value()` в `EmailFilter`.

```php
public function value(): string
{
    return 'Email: '.$this->request->input('email');
}
```

## Selection

`Selection` объединяет фильтры для запроса и экрана. Например, в списке получателей рассылки
оставим только пользователей с подтверждённым адресом и добавим поиск по электронной почте.

```shell
php artisan orchid:selection MailingSelection
```

В сгенерированном методе `filters()` аннотация `@return iterable<QueryFilter|class-string<QueryFilter>>`
разрешает возвращать экземпляры фильтров и имена классов. Включим в группу оба фильтра,
поскольку `Orchid\Screen\Filter` наследует `QueryFilter`.

```php
namespace App\Orchid\Layouts;

use App\Orchid\Filters\EmailFilter;
use App\Orchid\Filters\VerifiedUsersFilter;
use Orchid\Screen\Layouts\Selection;

class MailingSelection extends Selection
{
    public function filters(): iterable
    {
        return [
            VerifiedUsersFilter::class,
            EmailFilter::class,
        ];
    }
}
```

Метод `filter()` применит оба фильтра группы вместе с фильтрами колонок и сортировкой из URL.

```php
use App\Models\User;
use App\Orchid\Layouts\MailingSelection;

User::filter(MailingSelection::class)->simplePaginate();
```

Чтобы применить только фильтры группы, вызовите `filterOnly()`. Поиск по почте продолжит работать,
а фильтры колонок и сортировка модели из URL применяться не будут.

```php
User::filterOnly(MailingSelection::class)->simplePaginate();
```

Чтобы показать поле поиска, добавьте ту же группу на [экран](/ru/docs/screens).

```php
use App\Orchid\Layouts\MailingSelection;

public function layout(): array
{
    return [
        MailingSelection::class,
    ];
}
```

Оба фильтра влияют на запрос. На экране появится только поле `EmailFilter`.
Чтобы скрыть фильтр, сохранив его действие, верните пустой массив из `display()`.

### Фильтры колонок

Фильтр колонки, например `Where`, пропускает отсутствующее значение и `null`. Ноль и `false` допустимы.
Чтобы читать значение из другого поля, переопределите `getHttpValue()`. Если вы также указали ключи
в `parameters()`, запрос должен содержать хотя бы один из них.

В `Selection` передайте экземпляр фильтра с именем
колонки, например `new Where('status')`. Если вы уже указали тот же фильтр в атрибуте
`FilterableBy` модели, не добавляйте его в группу, иначе условие попадёт в запрос дважды.

#### Собственные фильтры колонок

Чтобы использовать одно условие для разных колонок, унаследуйте фильтр от `ColumnFilter` и реализуйте `apply()`.
Orchid обработает связи и пути JSON и передаст в метод нужную колонку.

```php
namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\ColumnFilter;

class AtLeast extends ColumnFilter
{
    protected function apply(Builder $query, string $column): void
    {
        $value = filter_var($this->getHttpValue(), FILTER_VALIDATE_INT);
        abort_if($value === false, 400, 'Expected an integer.');

        $query->where($column, '>=', $value);
    }
}
```

Укажите `#[FilterableBy(['rating' => AtLeast::class])]` на модели.
Теперь запрос `?filter[rating]=4` вернёт публикации с рейтингом не ниже четырёх.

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

Теперь вызовите метод `filter()` при построении запроса.

```php
Post::filter()->defaultSort('id')->paginate();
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
Для точного совпадения используйте `Where`, для поиска по части строки — `Like`.
В PostgreSQL Laravel автоматически использует `ILIKE`. В MySQL чувствительность к регистру зависит от правил
сравнения столбца.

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

Как найти пользователей из Парижа, если город хранится в профиле? Если у модели `User` есть
связь `profile()`, укажите имя связи и колонку через точку в атрибуте `FilterableBy`.

```php
#[FilterableBy([
    'name'         => Like::class,
    'profile.city' => Where::class,
])]
```

Теперь `User::filter()` выберет пользователей из Парижа по запросу `?filter[profile.city]=Paris`.

Вернёмся к модели `Post`. Чтобы отсортировать публикации по убыванию, добавьте `-` перед именем колонки.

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

Чтобы сортировать пользователей по городу, добавьте `profile.city` в атрибут `SortableBy` модели `User`.

```php
#[SortableBy(['name', 'profile.city'])]
```

Параметр `?sort=profile.city` упорядочит пользователей по городу в алфавитном порядке,
а `?sort=-profile.city` — в обратном. Пользователи без профиля останутся в списке.

Сортировка поддерживает прямые связи `HasOne` и неполиморфные связи `BelongsTo`.
Если у пользователя несколько профилей, определите связь `profile()` через `latestOfMany()`,
чтобы фильтр, сортировка и таблица использовали один и тот же профиль.

В [примере таблицы](/ru/docs/table/#filtraciia) показано, как вывести город и добавить поиск по нему.
Для обычной колонки `name` достаточно вызвать `sort()`, чтобы сделать её заголовок активным.

```php
use Orchid\Screen\TD;

TD::make('name')->sort();
```

Если для колонки разрешён и поиск, добавьте `filter()`. Вот пример для колонки `content` модели `Post`.

```php
TD::make('content')->sort()->filter();
```

### Загрузка связей

Допустим, у статей есть комментарии. Чтобы читатель мог запросить автора каждого комментария,
перечислите доступные связи в атрибуте `Includable`.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Attributes\Includable;
use Orchid\Filters\Filterable;

#[Includable(['author', 'comments', 'comments.author'])]
class Article extends Model
{
    use Filterable;

    // ...
}
```

Метод `filter()` загрузит запрошенные связи для статей на текущей странице.

```php
public function index()
{
    return Article::filter()->paginate();
}
```

```http
GET /articles?include=comments
GET /articles?include=author,comments.author
```

Разделяйте связи запятыми, а вложенные связи указывайте через точку. Во втором примере вместе
со статьями загрузятся их авторы, комментарии и авторы комментариев. Если разрешить только
`comments`, запросить `comments.author` не получится. Orchid игнорирует пути, которых нет в списке.

Если Laravel уже нашёл статью по параметру маршрута, вызовите `loadIncludes()`.

```php
public function show(Article $article)
{
    return $article->loadIncludes();
}
```

Для запроса `GET /articles/1?include=comments.author` Orchid вызовет метод Eloquent `loadMissing()`.
Если комментарии уже загружены, понадобится только один запрос за их авторами.

Чтобы в конкретном методе контроллера разрешить загрузку только автора статьи, передайте список связей.

```php
Article::filter(includable: ['author'])->paginate();
Article::filterOnly(includable: ['author'])->paginate();
$article->loadIncludes(['author']);
```

Первый запрос сохранит фильтры и сортировки модели, второй их проигнорирует. Передайте `includable: []`,
чтобы отключить параметр `include`. Связи, которые вы явно указали в `with()`, по-прежнему загрузятся.

### Фильтры и сортировки для одного запроса

В аргументах `filterableBy` и `sortableBy` можно указать доступные на экране колонки.
Например, `withCount('posts')` добавляет к запросу колонку `posts_count`. Разрешите сортировку
по ней только на этом экране.

```php
$users = User::query()
    ->withCount('posts')
    ->filter(
        filterableBy: ['name' => Like::class],
        sortableBy: ['name', 'posts_count'],
    )
    ->paginate();
```

По запросу `?filter[name]=Alex&sort=-posts_count` вы получите пользователей, чьи имена содержат
Alex. Первыми будут пользователи с наибольшим количеством публикаций.

Каждый аргумент заменяет соответствующий список модели только для этого запроса. Пропустите
аргумент, чтобы сохранить список модели, или передайте `[]`, чтобы его отключить. Например,
`filter(sortableBy: ['posts_count'])` сохраняет фильтры модели и разрешает сортировку только
по количеству публикаций.

### Передача HTTP-запроса

По умолчанию `filter()` использует текущий HTTP-запрос Laravel. Чтобы выбрать другой запрос,
передайте его в `HttpFilter`. Orchid читает значения фильтров и порядок сортировки при вызове
`filter()`, поэтому учитывает изменения, внесённые после создания `HttpFilter`.

```php
use Orchid\Filters\HttpFilter;

$filter = new HttpFilter($request);

$request->merge(['sort' => '-created_at']);

$posts = Post::filter(httpFilter: $filter)->get();
```

Фильтры колонок и пользовательские фильтры, переданные в `filter()` напрямую или через
`Selection`, получают один и тот же HTTP-запрос. В пользовательском фильтре можно прочитать
заголовок через `$this->request->header('X-Locale')`. Если фильтр изменит запрос, следующие
фильтры увидят изменения.

### Значения JSON

В примере выше мы искали город в профиле пользователя. А если город хранится прямо в таблице
пользователей, в JSON-колонке `metadata`? Допустим, у одного из пользователей она выглядит так.

```json
{
    "city": "Paris",
    "interests": [
        "music",
        "sports"
    ]
}
```

Чтобы обратиться к ключу `city`, укажите его после имени колонки через `->`.
Разрешим поиск и сортировку по городу в модели `User`.

```php
#[FilterableBy(['metadata->city' => Where::class])]
#[SortableBy(['metadata->city'])]
```

Теперь по запросу `?filter[metadata->city]=Paris` метод `User::filter()` выберет пользователей из Парижа.
Параметр `?sort=metadata->city` отсортирует пользователей по городу.

Чтобы вывести город в таблице, приведите `metadata` к типу `array` в модели и укажите тот же путь в `TD::make()`.

```php
TD::make('metadata->city', 'Город')
    ->filter()
    ->sort()
    ->render(fn (User $user) => e($user->metadata['city'] ?? ''));
```

Для элемента массива укажите его индекс. Например, `metadata->interests->0` в нашем примере
соответствует первому интересу пользователя — `music`.

#### Вложенные ключи JSON

Теперь представим, что город — часть почтового адреса. В колонке `metadata` он хранится внутри объекта `address`.

```json
{
    "address": {
        "city": "Paris",
        "zip": "75001"
    }
}
```

Теперь путь к городу проходит через `address` и выглядит так — `metadata->address->city`.
С помощью `filterOnly()` разрешим поиск и сортировку только по городу. Остальные настройки модели
не применяются. Если пропустить `sortableBy`, Orchid проигнорирует сортировку из URL.

```php
$users = User::query()->filterOnly(
    filterableBy: ['metadata->address->city' => Like::class],
    sortableBy: ['metadata->address->city'],
);
```

Добавьте к адресу страницы следующие параметры.

```text
?filter[metadata->address->city]=Par&sort=-metadata->address->city
```

В выборку попадут пользователи из городов, в названии которых есть `Par`, например `Paris` и `Parma`.
Минус меняет порядок сортировки на обратный, поэтому сначала вы увидите `Parma`, затем `Paris`.
Вот тот же запрос на Eloquent.

```php
$users = User::query()
    ->whereLike('metadata->address->city', '%Par%')
    ->orderByDesc('metadata->address->city');
```

Старые ссылки с `?sort=metadata.address.city` также работают. Для фильтрации используйте
`filter[metadata->address->city]`, чтобы отличить вложенный ключ от поля связанной модели.

Укажите `metadata` в `SortableBy`, чтобы разрешить сортировку по любому вложенному ключу.
Если в самом имени ключа есть точка, объявите его явно, например
`#[SortableBy(['metadata', 'metadata->section.name'])]`.

Значения фильтров приходят из URL в виде строк. Правила сравнения и сортировки чисел в JSON зависят от СУБД.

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

Объявляйте `FilterableBy`, `SortableBy` и `Includable` над классом модели. Каждый список независимо наследуется от ближайшего
родителя с соответствующим атрибутом. Объявление в дочерней модели заменяет весь список.
`#[FilterableBy([])]`, `#[SortableBy([])]` или `#[Includable([])]` явно отключает унаследованный список.
Если объявления нет во всей иерархии, список пуст. Автоматического объединения нет.

Свойства `$allowedFilters` и `$allowedSorts` больше не читаются. Перенесите и переопределения в дочерних моделях,
иначе начнут действовать атрибуты родителя. См. [руководство по переходу на 15.x](/ru/docs/upgrade).
Списки URL-параметров не заменяют авторизацию и ограничения доступа к данным клиента.
