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

To create a new Eloquent filter, you can use the `php artisan orchid:filter` command followed by the desired filter
name. This command will generate a new filter class in the `app/Orchid/Filters` folder.

Here's an example of creating an `EmailFilter`:

```php
php artisan orchid:filter EmailFilter
```

The generated filter class will look like this:

```php
namespace App\Orchid\Filters;

use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Filter;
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
     * @return Filter[]
     */
    public function filters(): array
    {
        return [
          EmailFilter::class,
          CreatedFilter::class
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
     * @return Filter[]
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

## Automatic HTTP filtering and sorting

`Post::filters()` applies the `filter` and `sort` parameters from the current request. For example,
`/posts?filter[title]=laravel&sort=-created_at` returns posts with `laravel` in the title, newest first.

Add the `Filterable` trait to the model, then declare which columns the request can filter or sort.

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

Call `filters()` when building the query for your screen.

```php
$posts = Post::filters()->paginate();
```

### Filtering

`FilterableBy` maps each column to a filter class. The built-in filters are in `Orchid\Filters\Types`.
Use `Where` for an exact match and `Like` to search within text. In the example above, `?filter[id]=42` selects post 42.

Use `WhereIn` to match a list of values. Send a comma-separated list or an array.

```text
?filter[user_id]=1,2,3
?filter[user_id][]=1&filter[user_id][]=2
```

Use `WhereBetween` for a range, as in `?filter[price][]=10&filter[price][]=20`. Use `WhereMaxMin` to pass either
bound by name, as in `?filter[price][min]=10`.

`WhereDate` matches a date. `WhereDateStartEnd` accepts `start` and `end` values such as `?filter[created_at][start]=2026-01-01`.
On PostgreSQL, `Ilike` searches with the `ILIKE` operator.

### Sorting

Use `?sort=created_at` for ascending order. Prefix the column with `-` for descending order.

For several columns, list them in `sort[]`. If the same key appears again, ignoring the leading `-`,
the first occurrence sets its position and the last sets its direction. For example, `?sort[]=-title&sort[]=id&sort[]=title`
sorts by title ascending, then by ID.

Use `defaultSort()` to set a fallback order.

```php
$posts = Post::filters()->defaultSort('created_at', 'desc')->paginate();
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

`?filter[profile.city]=Paris` selects users whose profile is in Paris. `?sort=-profile.city` sorts users by city
in descending order and includes users without a profile.

To display the city in a table, use `TD::make('profile.city')->filter()->sort()` and eager load
`profile` with `with('profile')` in the screen query.

Sorting supports direct `HasOne` and non-polymorphic `BelongsTo` relationships. If a user has several profiles,
define `profile()` with `latestOfMany()` to filter, sort, and display the latest profile.
Use a [custom sorter](#custom-sorting) to order users by an aggregate such as their total number of posts.

### JSON values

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

### Custom sorting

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

A child model inherits `FilterableBy` and `SortableBy` independently. Declare an attribute on the child to
replace its inherited list. Pass `[]` to disable it.
