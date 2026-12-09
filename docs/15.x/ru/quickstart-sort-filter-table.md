---
title: Сортировка и фильтрация в таблице
description: Laravel CRUD
---

Добавьте сортировку и поиск по заголовку в таблицу записей из раздела [«Управление данными»](/ru/docs/quickstart-crud).

## Настройте модель

В модели `Post` подключите `Filterable`, укажите фильтр `Like` для `title` и перечислите колонки для сортировки.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Attachment\Attachable;
use Orchid\Filters\Filterable;
use Orchid\Filters\FilterableBy;
use Orchid\Filters\SortableBy;
use Orchid\Filters\Types\Like;
use Orchid\Screen\AsSource;

#[FilterableBy(['title' => Like::class])]
#[SortableBy(['id', 'title', 'created_at', 'updated_at'])]
class Post extends Model
{
    use AsSource, Attachable, Filterable;

    protected $fillable = [
        'title',
        'description',
        'body',
        'author',
        'hero',
    ];
}
```

## Примените параметры запроса

В `PostListScreen::query()` вызовите `filters()` перед `paginate()`. Задайте начальный порядок через `defaultSort('id')`.

```php
public function query(): array
{
    return [
        'posts' => Post::filters()->defaultSort('id')->paginate(),
    ];
}
```

Откройте экран записей с `?sort=-created_at`, чтобы увидеть свежие записи первыми.
Параметр `?filter[title]=laravel` ищет записи по заголовку.

## Добавьте элементы управления в таблицу

В `PostListLayout` вызовите `sort()`, чтобы включить сортировку по нажатию на заголовок.
Вызовите `filter()`, чтобы добавить текстовое поле для фильтра по заголовку записи.

```php
namespace App\Orchid\Layouts;

use App\Models\Post;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Layouts\Table;
use Orchid\Screen\TD;

class PostListLayout extends Table
{
    public $target = 'posts';

    public function columns(): array
    {
        return [
            TD::make('title')
                ->sort()
                ->filter()
                ->render(fn (Post $post) => Link::make($post->title)->route('orchid.post.edit', $post)),

            TD::make('created_at', 'Создано')->sort(),
            TD::make('updated_at', 'Изменено')->sort(),
        ];
    }
}
```

Другие примеры приведены в разделе [«Фильтрация и сортировка»](/ru/docs/filters/#avtomaticeskaia-http-filtraciia-i-sortirovka).
