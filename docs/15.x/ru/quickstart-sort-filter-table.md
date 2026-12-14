---
title: Сортировка и фильтрация в таблице
description: Laravel CRUD
---

Это руководство — продолжение учебника ["Управление данными"](/ru/docs/quickstart-crud), в котором мы будем помогать
пользователю быстрее находить информацию в таблицах.

Сортировка в таблице полностью основана на автоматическом распознавании HTTP-запроса и применяется к моделям
Eloquent. Для того чтобы включить её, необходимо добавить трейт `Filterable` и определить разрешённые колонки:

Если вы прошли урок [«Управление вложенными файлами»](/ru/docs/quickstart-files),
оставьте в модели трейт `Attachable` и поле `hero`, как в примере ниже.
Если вы перешли сюда сразу из урока по CRUD, добавлять их для сортировки не нужно.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Attachment\Attachable;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Filterable;
use Orchid\Screen\AsSource;

#[SortableBy([
    'id',
    'title',
    'created_at',
    'updated_at',
])]
class Post extends Model
{
    use AsSource, Attachable, Filterable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'title',
        'description',
        'body',
        'author',
        'hero',
    ];
}
```

Теперь при вызове метода `filters()` Orchid применит сортировку из URL к запросу Eloquent.
В методе `query()` экрана `PostListScreen` это будет выглядеть следующим образом.

```php
/**
 * Query data.
 *
 * @return array
 */
public function query(): array
{
    return [
        'posts' => Post::filters()->defaultSort('id')->paginate(),
    ];
}
```

Теперь порядок записей зависит от параметра `sort` в адресной строке. Попробуйте открыть обе ссылки.

- `http://localhost:8000/admin/posts?sort=id` — записи по возрастанию ID.
- `http://localhost:8000/admin/posts?sort=-id` — записи по убыванию ID.

Если убрать параметр `sort`, сработает `defaultSort('id')` и записи снова будут отсортированы по возрастанию ID.

Для того чтобы отобразить в графическом интерфейсе возможность сортировки, мы должны вызвать метод `sort` для
необходимых колонок таблицы в `PostListLayout`:

```php
namespace App\Orchid\Layouts;

use App\Models\Post;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Layouts\Table;
use Orchid\Screen\TD;

class PostListLayout extends Table
{
    /**
     * Data source.
     *
     * @var string
     */
    public $target = 'posts';

    /**
     * @return TD[]
     */
    public function columns(): array
    {
        return [
            TD::make('title')
                ->sort()
                ->render(function (Post $post) {
                    return Link::make($post->title)
                        ->route('orchid.post.edit', $post);
                }),

            TD::make('created_at', 'Created')
                ->sort(),

            TD::make('updated_at', 'Last edit')
                ->sort(),
        ];
    }
}
```

Теперь при нажатии на заголовок колонки записи будут отсортированы по её значению.
Нажмите ещё раз, чтобы изменить направление сортировки.

Трейт `Filterable` позволяет также фильтровать записи. Вернёмся к модели `Post` и добавим атрибут
`FilterableBy`. Для колонки `title` выберем `Like`, чтобы искать публикации по части заголовка.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Attachment\Attachable;
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\Like;
use Orchid\Screen\AsSource;

#[FilterableBy([
    'title' => Like::class,
])]
#[SortableBy(['id', 'title', 'created_at', 'updated_at'])]
class Post extends Model
{
    use AsSource, Attachable, Filterable;

    // Keep the remaining model traits, properties, and methods.
}
```

А затем вызовем метод `filter()` для этой колонки в `PostListLayout`. Передадим ему текстовое поле `Input`.

```php
use Orchid\Screen\Fields\Input;

TD::make('title')
    ->sort()
    ->filter(Input::make())
    ->render(function (Post $post) {
        return Link::make($post->title)
            ->route('orchid.post.edit', $post);
    });
```

Вызов `filter()` без аргументов тоже создаёт текстовое поле. За поиск по части заголовка отвечает
`Like` в атрибуте модели. Чувствительность поиска к регистру зависит от базы данных и её настроек.

После этого рядом с названием колонки появится иконка. Нажмите на неё, введите `Laravel` и примените
фильтр. В таблице останутся публикации, в заголовке которых встречается `Laravel`.

Попробуйте теперь нажать на заголовок колонки **Created**. Порядок записей изменится, а фильтр сохранится.
Тот же результат можно получить, открыв `/admin/posts?filter[title]=Laravel&sort=created_at`.

Теперь наша таблица помогает пользователю быстрее находить публикации. О создании сложных фильтров
читайте в разделе [«Фильтрация»](/ru/docs/filters).
