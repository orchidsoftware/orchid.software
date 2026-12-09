---
title: Sorting and Filtering In a Table
description: Laravel CRUD
---

Add sorting and a title filter to the posts table from [Data Management](/en/docs/quickstart-crud).

## Configure the model

On the `Post` model, use `Filterable`, map `title` to `Like`, and list the columns users can sort by.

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

## Apply the request

In `PostListScreen::query()`, call `filters()` before `paginate()`. Use `defaultSort('id')` for the initial order.

```php
public function query(): array
{
    return [
        'posts' => Post::filters()->defaultSort('id')->paginate(),
    ];
}
```

Open the posts screen with `?sort=-created_at` to see newest posts first.
Use `?filter[title]=laravel` to search by title.

## Add table controls

In `PostListLayout`, use `sort()` to make a header clickable and `filter()` to add a text field for the title.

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

            TD::make('created_at', 'Created')->sort(),
            TD::make('updated_at', 'Last edit')->sort(),
        ];
    }
}
```

See [HTTP filtering and sorting](/en/docs/filters/#automatic-http-filtering-and-sorting) for more examples.
