---
title: Сортировка и фильтрация в таблице
description: Laravel CRUD
---

Добавьте поиск по заголовку и сортировку в таблицу записей из раздела [«Управление данными»](/ru/docs/quickstart-crud).

В существующей модели `Post` подключите трейт `Filterable` и добавьте два атрибута.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Attributes\FilterableBy;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\Like;
use Orchid\Screen\AsSource;

#[FilterableBy(['title' => Like::class])]
#[SortableBy(['id', 'title', 'created_at', 'updated_at'])]
class Post extends Model
{
    use AsSource, Filterable;

    // ...
}
```

В `PostListScreen` вызовите `filters()` при построении запроса.

```php
public function query(): array
{
    return [
        'posts' => Post::filters()->defaultSort('id')->paginate(),
    ];
}
```

В `PostListLayout` вызовите `sort()` для колонок, доступных для сортировки. Добавьте `filter()` к колонке `title`,
чтобы показать текстовое поле в её заголовке.

```php
public function columns(): array
{
    return [
        TD::make('title', 'Title')
            ->sort()
            ->filter()
            ->render(fn (Post $post) => Link::make($post->title)->route('orchid.post.edit', $post)),

        TD::make('created_at', 'Created')->sort(),
        TD::make('updated_at', 'Last edit')->sort(),
    ];
}
```

Нажмите на заголовок колонки, чтобы изменить порядок. Откройте фильтр и введите часть заголовка записи для поиска.

Другие примеры приведены в разделе [«Фильтрация и сортировка»](/ru/docs/filters/#avtomaticeskaia-http-filtraciia-i-sortirovka).
