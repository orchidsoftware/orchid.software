---
title: Sorting and filtering in a table
description: Laravel CRUD
---

Add a title search and sortable headers to the posts table from [Data Management](/en/docs/quickstart-crud).

In the existing `Post` model, add the `Filterable` trait and the two attributes.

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

In `PostListScreen`, build the query with `filters()`.

```php
public function query(): array
{
    return [
        'posts' => Post::filters()->defaultSort('id')->paginate(),
    ];
}
```

In `PostListLayout`, add `sort()` to the columns you want to sort by. Add `filter()` to the title column
to show a text field in its header.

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

Click a column heading to change the order. Open the title filter and enter part of a title to narrow the list.

See [HTTP filtering and sorting](/en/docs/filters/#automatic-http-filtering-and-sorting) for more examples.
