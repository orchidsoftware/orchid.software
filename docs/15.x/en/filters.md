---
title: Eloquent Filters
description:
    Learn how to use the Eloquent Filters feature in Laravel Orchid to easily filter and search your database records.
    Improve the user experience of your administration-style app with powerful and customizable filters.
---

## Introduction

Eloquent Filters are powerful tools for creating complex queries in Laravel. They allow you to easily manage and
customize your search criteria. You can use Eloquent filters to filter your product catalog based on attributes, brands,
and other criteria.

For example, on a list of users you might want to search by name, filter by the city in a profile,
or sort by registration date. Here's what each action looks like in the address bar.

| Task | Query string |
| --- | --- |
| Search by name | `?filter[name]=Alex` |
| Show the most recently registered users first | `?sort=-created_at` |
| Sort by name, then by descending ID for matching names | `?sort[]=name&sort[]=-id` |
| Find users whose profile lists Paris as their city | `?filter[profile.city]=Paris` |
| Sort by city in reverse alphabetical order | `?sort=-profile.city` |
| Find users with an English locale in JSON | `?filter[metadata->locale]=en` |
| Sort by a JSON value | `?sort=metadata->locale` |

Use the same key in your model attributes, in `TD::make()`, and in the URL. The dot in `profile.city`
refers to a relationship. The arrow in `metadata->locale` selects [a key inside a JSON column](#json-values).

See [Handling HTTP Parameters](#handling-http-parameters) to allow these parameters on a model.
For more complex conditions, you can write your own filter.

To create a new Eloquent filter, you can use the `php artisan orchid:filter` command followed by the desired filter
name. This command will generate a new filter class in the `app/Orchid/Filters` folder.

Here's an example of creating an `EmailFilter`:

```shell
php artisan orchid:filter EmailFilter
```

Open the generated class and add the following methods.

```php
namespace App\Orchid\Filters;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
use Orchid\Screen\Field;
use Orchid\Screen\Fields\Input;

class EmailFilter extends Filter
{
    /**
     * The array of matched parameters.
     */
    public function parameters(): ?array
    {
        return ['email'];
    }

    /**
     * Apply to the given Eloquent query builder.
     */
    public function run(Builder $builder): Builder
    {
        return $builder->where('email', $this->request->input('email'));
    }

    /**
     * Get the display fields.
     *
     * @return Field[]
     */
    public function display(): array
    {
        return [
            Input::make('email')
                ->type('text')
                ->value($this->request->input('email'))
                ->placeholder('Search...')
                ->title('Email'),
        ];
    }
}
```

To use filters in your own models, you need to connect the trait `Orchid\Filters\Filterable` and pass an array of
classes to the `filters` function:

```php
use App\Model;
use App\Orchid\Filters\EmailFilter;

Model::filters([EmailFilter::class])->simplePaginate();
```

### Using Filters for Different Models

One of the great advantages of filters is that you can reuse the same filter class for different models. This allows you
to define a filter once and apply it to multiple models, reducing code duplication. Simply specify the filter class when
applying filters to your models:

```php
$filters = [
    EmailFilter::class,
];

User::filters($filters)
    ->simplePaginate();

Customer::filters($filters)
    ->simplePaginate();
```

### Running the Filter Always

By default, filters are applied only when the corresponding parameters are specified. However, if you want a filter to
run on every request, you can return an empty array from the `parameters()` method (or set the public `$parameters`
property to an empty array). This way, the filter will be applied to all queries. For instance:

```php
public function parameters(): ?array
{
    return [];
}
```

Additionally, if the array returned by the `display` method is empty, the filter will not appear in the interface but
will still remain functional in queries. This allows for flexible configurations where certain filters operate silently
in the background.

### Parameter Patterns

Filter provides the capability to define parameter patterns using a convenient syntax. This allows you to create custom
patterns and perform advanced filtering based on specific patterns. For example:

```php
/**
 * The array of matched parameters.
 *
 * @var null|array
 */
public $parameters = [
    'pattern.*',
];
```

In the above example, the filter will match any parameter that follows the pattern `pattern.*`. This allows you to
handle a wide range of dynamic parameters in your filters.

### Customizing Filter Display Values

By default, the filter value is displayed in the format `name:value`, which works well for a wide range of filters.
However, when dealing with IDs or system names, you might prefer to display a more user-friendly value.

To achieve this, you can define a `value` method that returns a string. For example:

```php
public function value(): string
{
    return 'Your custom value';
}
```

If the filter is applied, this string will be displayed in the user interface.

This approach is particularly useful when using filters that rely on IDs or system-specific names, allowing you to
provide more meaningful or descriptive output for the end user.

## Selection

The "Selection" layer provides a convenient way to group and organize filters for both displaying and applying them to a
model. This layer acts as an intermediary between the user interface and the model, simplifying the process of managing
filters.

To create a "Selection" layer, you can use the following command:

```shell
php artisan orchid:selection MailingSelection
```

This command will generate a new PHP file called `MailingSelection` in the `App\Orchid\Layouts` directory. Inside this
class, you will find a single method called `filters()`. This method is where you should list all the filters that need
to be displayed and applied.

For example, let's say you want to display and apply two filters: a email filter and a created filter. Your
`MailingSelection` class would look like this:

```php
namespace App\Orchid\Layouts;

use App\Orchid\Filters\EmailFilter;
use App\Orchid\Filters\CreatedFilter;
use Orchid\Screen\Layouts\Selection;

class MailingSelection extends Selection
{
    /**
     * @return class-string<\Orchid\Filters\Filter>[]
     */
    public function filters(): array
    {
        return [
            EmailFilter::class,
            CreatedFilter::class,
        ];
    }
}
```

Once you have defined your filters in the `MailingSelection` class, you can apply them to a model by using the
`filters()` method. For example:

```php
Model::filters(MailingSelection::class)->simplePaginate();
```

By calling the `filters()` method on your model and passing `MailingSelection::class` as the argument, you can apply the
filters defined in the `MailingSelection` class to the model.

### Displaying on a Screen

The "Selection" layer can also be used to display filters on a [screen](/en/docs/screens). In the `layout()` method of
your screen, you can include the `MailingSelection` class to display the filters on the screen. For example:

```php
use App\Orchid\Layouts\MailingSelection;

public function layout(): array
{
    return [
        MailingSelection::class,
    ];
}
```

> Please note that filters with empty fields will not be rendered, ensuring a clean and user-friendly interface.

### Customization with Templates

The appearance of the selection layer can vary, such as being displayed as a drop-down list (the default) or as a form.
You can define this using the `template` property. For instance:

```php
class MailingSelection extends Selection
{
    /**
     * Template for rendering the selection.
     *
     * You can use any Blade template. Defaults:
     * - `self::TEMPLATE_LINE` for a linear layout
     * - `self::TEMPLATE_DROP_DOWN` for a dropdown menu
     */
    public $template = self::TEMPLATE_DROP_DOWN;

    /**
     * @return class-string<\Orchid\Filters\Filter>[]
     */
    public function filters(): array
    {
        return [
            //...
        ];
    }
}
```

Moreover, you have the flexibility to define your own `Blade` template within this property.

## Handling HTTP Parameters

To automatically filter and sort records based on HTTP parameters, add the `Filterable` trait to your
`App\Models\Post` model. Then tell Orchid which columns readers may filter or sort.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Filterable;

class Post extends Model
{
    use Filterable;
}
```

### Filtering

Use the `FilterableBy` attribute to specify which columns readers may filter.
Each key is a column name and its value is the filter class that handles it.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Attributes\FilterableBy;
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
class Post extends Model
{
    use Filterable;
}
```

For range filters on a single column (for example, "price between 10 and 20"), use `WhereBetween`:

```php
'price' => \Orchid\Filters\Types\WhereBetween::class,
```

For example, the following URL selects prices from 10 through 20, including both bounds.

```php
// ?filter[price][]=10&filter[price][]=20
$model->whereBetween('price', [10, 20]);
```

For case-insensitive search on PostgreSQL, use `ILike`:

```php
'title' => \Orchid\Filters\Types\ILike::class,
```

Example: `?filter[title]=hello` applies `ILIKE` on the `title` column.

> **Note.** `ILike` is intended for PostgreSQL. On MySQL, use `Like` (which is case-insensitive by default with typical
> collations).

Once you have specified the list, using automatic filtering is straightforward. Simply call the `filters()` method, for
example:

```php
Post::filters()->paginate();
```

Orchid applies the allowed filters from the HTTP request before paginating the results.

#### Query Examples

The filter class determines how Orchid interprets a URL parameter. In the model above,
`'id' => Where::class` looks for an exact match.

```php
// http://example.com/demo?filter[id]=1
$model->where('id', '=', 1);
```

You can also choose a filter for a single query. Each example below shows an independent call
to `filters()` and the equivalent Eloquent condition.

To find records whose name contains the letter “A”, use `Like`.

```php
// http://example.com/demo?filter[name]=A
Post::filters(filterableBy: ['name' => Like::class]);

// Equivalent Eloquent condition
$model->whereLike('name', '%A%');
```

To select several IDs, use `WhereIn` for `id` on this query.

```php
// http://example.com/demo?filter[id]=1,2,3,4,5
Post::filters(filterableBy: ['id' => WhereIn::class]);

// Equivalent Eloquent condition
$model->whereIn('id', [1, 2, 3, 4, 5]);
```

If the user supplies a minimum and a maximum instead, use `WhereMinMax`.
Both endpoints are included.

```php
// http://example.com/demo?filter[id][min]=1&filter[id][max]=5
Post::filters(filterableBy: ['id' => WhereMinMax::class]);

// Equivalent Eloquent conditions
$model->where('id', '>=', 1)
    ->where('id', '<=', 5);
```

`WhereIn` also accepts an array of IDs.

```php
// http://example.com/demo?filter[id][]=1&filter[id][]=2&filter[id][]=3
Post::filters(filterableBy: ['id' => WhereIn::class]);

// Equivalent Eloquent condition
$model->whereIn('id', [1, 2, 3]);
```

The remaining examples use the filters declared on `Post`.

```php
// http://example.com/demo?filter[rating][min]=1&filter[rating][max]=5
$model->where('rating', '>=', 1)
    ->where('rating', '<=', 5);
```

This query will apply two separate `where` clauses to the `rating` column of your model, filtering for records where the
rating is between 1 and 5.

```php
// http://example.com/demo?filter[rating][min]=1
$model->where('rating', '>=', 1);
```

This query will apply a single `where` clause to the `rating` column of your model, filtering for records where the
rating is greater than or equal to 1.

```php
// http://example.com/demo?filter[publish_at]=2023-02-02
$model->whereDate('publish_at', '2023-02-02');
```

The `whereDate` clause selects records whose `publish_at` date is February 2, 2023, regardless of the time.

```php
// http://example.com/demo?filter[created_at][start]=2023-01-01&filter[created_at][end]=2023-02-02
$model->whereDate('created_at', '>=', '2023-01-01')
    ->whereDate('created_at', '<=', '2023-02-02');
```

This query will apply two separate `whereDate` clauses to the `created_at` column of your model, filtering for records
where the `created_at` date falls within the specified range.

```php
// http://example.com/demo?filter[created_at][start]=2023-01-01
$model->whereDate('created_at', '>=', '2023-01-01');
```

This query will apply a single `whereDate` clause to the `created_at` column of your model, filtering for records where
the `created_at` date is greater than or equal to January 1, 2023.

> HTTP filters or sorting do not have separate display templates. You can see an example of this
> [use in the table headers](/en/docs/table/#sorting).

### Sorting

To enable sorting functionality, you need to specify a list of columns in the `SortableBy` attribute. This list
represents the columns in your database table that can be used for sorting. Here's an example:

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Attributes\SortableBy;
use Orchid\Filters\Filterable;

#[SortableBy([
    'id',
    'user_id',
    'rating',
    'publish_at',
    'created_at',
    'deleted_at',
])]
class Post extends Model
{
    use Filterable;
}
```

Once you have defined the allowed sortable columns, you can easily enable sorting by calling the `filters()` method.
This method will handle the sorting based on the provided HTTP parameter. For instance:

```php
Post::filters()->paginate();
```

Now, when you make an HTTP request, the sorting behavior will be as follows:

```php
// http://example.com/demo?sort=created_at
$model->orderBy('created_at', 'asc');

// http://example.com/demo?sort=-created_at
$model->orderBy('created_at', 'desc');
```

To sort by multiple columns, use `?sort[]=-rating&sort[]=id`. Posts with the highest rating appear first.
Posts with the same rating are ordered by ID. If a column appears more than once, its first occurrence
sets its priority and its last occurrence sets its direction.

### Default Sorting

If you want to specify a default sorting order for your data, you can use the `defaultSort` method. This method allows
you to set a default column for sorting when no specific sorting parameter is provided via the HTTP request. For
example:

```php
Post::filters()->defaultSort('id')->paginate();
```

You can also specify the sort direction as a second parameter. For instance:

```php
Post::filters()->defaultSort('id', 'desc')->paginate();
```

### Filters and sorts for a single query

Use the `filterableBy` and `sortableBy` arguments to limit which columns a screen accepts.
For example, `withCount('posts')` adds `posts_count` to this query. You can allow sorting by that
column here without exposing it on other screens.

```php
$users = User::query()
    ->withCount('posts')
    ->filters(
        filterableBy: ['name' => Like::class],
        sortableBy: ['name', 'posts_count'],
    )
    ->paginate();
```

Use `?filter[name]=Alex&sort=-posts_count` to find users whose names contain Alex, starting with
those who have the most posts.

Each argument replaces the corresponding model list for this query. Omit an argument to keep
the model's list, or pass `[]` to disable it. For example, `filters(sortableBy: ['posts_count'])`
keeps the model's filters and allows sorting only by post count.

### Using a specific request

By default, `filters()` reads the current Laravel request. To use a different request, pass it to
`HttpFilter`. Orchid reads the filter values and sort order when you call `filters()`, so changes
made to the request before that call take effect.

```php
use Orchid\Filters\HttpFilter;

$filter = new HttpFilter($request);

$request->merge(['sort' => '-created_at']);

$posts = Post::filters(httpFilter: $filter)->get();
```

Column filters and custom filters passed to `filters()`, including those in a selection, share
the same request. Use `$this->request->header('X-Locale')` in a custom filter to read a header.
Changes to the request are visible to subsequent filters.

### Related columns

Use a dot to refer to a column on a related model. For example, if `User` has a `profile()` relation, add these
attributes to the `User` model.

```php
#[FilterableBy(['profile.city' => Where::class])]
#[SortableBy(['profile.city'])]
```

Call `filters()` in your screen's `query()` method. If you display the city in the table,
use `with('profile')` to load the profiles along with the users.

```php
$users = User::with('profile')->filters()->paginate();
```

| Query string | Result |
| --- | --- |
| `?filter[profile.city]=Paris` | Only users whose profile lists Paris as their city |
| `?sort=profile.city` | Users sorted alphabetically by city |
| `?sort=-profile.city` | Users sorted by city in reverse alphabetical order |

Sorting keeps users without a profile in the list.
Use `TD::make('profile.city')->filter()->sort()` to add both controls to your table.

Sorting supports direct `HasOne` and non-polymorphic `BelongsTo` relationships. If a user has several profiles,
define `profile()` with `latestOfMany()` to filter, sort, and display the latest profile.
To sort by the number of posts, use `withCount('posts')` as shown above.

### JSON values

Suppose the `metadata` column stores a post’s language and the available translations.

```json
{"locale": "en", "locales": ["en", "fr"]}
```

Use `->` to access a value in a JSON column.

```php
#[FilterableBy(['metadata->locale' => Where::class])]
#[SortableBy(['metadata->locale'])]
```

`?filter[metadata->locale]=en` selects records with an English locale. `?sort=metadata->locale` sorts by locale.
Use a numeric index such as `metadata->locales->0` for the first element of an array. URL filter values are strings.
The database determines how JSON numbers are compared and sorted.

List `metadata` in `SortableBy` to allow sorting within the column. If a JSON key contains a literal dot,
declare it explicitly, as in `#[SortableBy(['metadata', 'metadata->section.name'])]`.

To display the locale in a table, cast `metadata` to an `array` on the model and render the value.

```php
TD::make('metadata->locale', 'Locale')
    ->filter()
    ->sort()
    ->render(fn (Post $post) => e($post->metadata['locale'] ?? ''));
```

#### Nested JSON keys

What if each post has a title in several languages? Suppose the `content` column stores
a separate title for each language.

```json
{"ru": {"name": "Первые шаги в Laravel"}, "en": {"name": "Getting started with Laravel"}}
```

To search and sort by the Russian title, specify the full path to the key.
Here we'll allow it for this query only.

```php
$posts = Post::query()->filters(
    filterableBy: ['content->ru->name' => Like::class],
    sortableBy: ['content->ru->name'],
);
```

Append `?filter[content->ru->name]=Laravel&sort=-content->ru->name` to the page URL.
Orchid applies the same conditions as the following Eloquent query.

```php
$posts = Post::query()
    ->whereLike('content->ru->name', '%Laravel%')
    ->orderByDesc('content->ru->name');
```

Remove the minus sign before `content` to reverse the sort order.
Older links with `?sort=content.ru.name` also work. For filtering, use
`filter[content->ru->name]` to distinguish a nested key from a related column.

### Custom sorting

Suppose featured posts should always come first, even when readers reverse the title order.

Map a sort key to a class with an `__invoke()` method. Orchid resolves the class through Laravel's
service container and calls the method with the Eloquent query, the key and the direction (`asc` or `desc`).

```php
#[SortableBy(['title' => TitleSort::class])]
```

For example, `?sort=-title` lists featured posts first. Within each group, titles appear in descending order.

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

## Attribute inheritance

Declare `FilterableBy` and `SortableBy` on the model class. Each list inherits independently from the nearest
ancestor that declares its attribute. A child declaration replaces the entire list.
`#[FilterableBy([])]` or `#[SortableBy([])]` explicitly disables the inherited list.
Without a declaration anywhere in the hierarchy, that list is empty. Lists are never automatically merged.

The old `$allowedFilters` and `$allowedSorts` properties are no longer read. Migrate child overrides as well,
or they inherit the parent's attribute. See the [15.x upgrade guide](/en/docs/upgrade).
URL allowlists do not replace authorization or tenant restrictions in your application.
