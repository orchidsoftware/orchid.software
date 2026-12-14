---
title: Sorting and Filtering In a Table
description: Laravel CRUD
---

This guide is a continuation of the [Data Management](/en/docs/quickstart-crud) tutorial, in which we will help the user
find information in tables faster.

The sorting in the table is based entirely on the automatic recognition of the HTTP request and is applicable to the
`Eloquent` models. To enable it, you need to add the `Filterable` trait and define the allowed columns:

If you followed the [file attachments tutorial](/en/docs/quickstart-files), keep the `Attachable`
trait and the `hero` field as shown below. If you came straight from the CRUD tutorial, you can
skip both.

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

Now, when calling the `filters` method, the database query will be modified. In the data source method of the
`PostListScreen` screen, it will look like this:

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

The order of the posts now depends on the `sort` parameter in the URL. Try opening both links.

- `http://localhost:8000/admin/posts?sort=id` orders posts by ID in ascending order.
- `http://localhost:8000/admin/posts?sort=-id` orders posts by ID in descending order.

Remove `sort` from the URL and `defaultSort('id')` will put the posts back in ascending ID order.

To display the sorting feature in the graphical interface, call the `sort` method for the necessary table columns in the
`PostListLayout`:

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

Click a column heading to sort the posts by that column. Click it again to reverse the order.

The `Filterable` trait also lets you filter posts. Return to the `Post` model and add the `FilterableBy`
attribute. We'll use `Like` for the `title` column so readers can search for part of a title.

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

Now call `filter()` on the title column in `PostListLayout`. Pass it a text input.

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

Calling `filter()` without arguments also creates a text field. The `Like` filter on the model
matches part of a title. Case sensitivity depends on your database and its settings.

Click the filter icon next to the column heading, enter `Laravel` and apply the filter.
The table now lists only posts with `Laravel` in the title.

Click **Created** to change the order. The title filter stays in place. You can open the same list
at `/admin/posts?filter[title]=Laravel&sort=created_at`.

Our table now helps readers find posts faster. To learn how to create more complex filters,
see [Filtering](/en/docs/filters).
