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

Add the `Filterable` trait to your model. Map filter keys to classes with `FilterableBy` and list sort keys
with `SortableBy`.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Filterable;
use Orchid\Filters\FilterableBy;
use Orchid\Filters\SortableBy;
use Orchid\Filters\Types\Like;
use Orchid\Filters\Types\Where;

#[FilterableBy(['id' => Where::class, 'title' => Like::class])]
#[SortableBy(['id', 'title', 'rating', 'created_at'])]
class Post extends Model
{
    use Filterable;
}
```

Call `filters()` to apply the `filter` and `sort` parameters from the current request.

```php
Post::filters()->paginate();
```

### Filtering

With the model above, `?filter[id]=42` selects a post by ID and `?filter[title]=laravel` searches its title.
Add a column to `FilterableBy` with a filter class from `Orchid\Filters\Types` to use another condition.

| Filter class | Example URL query |
| --- | --- |
| `Where` | `?filter[id]=42` |
| `Like` | `?filter[title]=laravel` |
| `WhereIn` | `?filter[user_id]=1,2,3` |
| `WhereMaxMin` | `?filter[rating][min]=1&filter[rating][max]=5` |
| `WhereBetween` | `?filter[price][]=10&filter[price][]=20` |
| `WhereDate` | `?filter[publish_at]=2026-01-15` |
| `WhereDateStartEnd` | `?filter[created_at][start]=2026-01-01&filter[created_at][end]=2026-01-31` |
| `Ilike` | `?filter[title]=laravel` |

`WhereIn` accepts comma-separated values or an array. `Ilike` uses PostgreSQL's `ILIKE` operator.

To filter by a related field, use a custom `Filter` with Eloquent's `whereHas()`.

### Sorting

Use `?sort=created_at` for ascending order or `?sort=-created_at` for descending order.

Use `sort[]` to sort by several keys. Entries match if their values are identical after stripping the leading `-`.
A repeated key keeps its first position and uses its last direction.
For example, `?sort[]=-rating&sort[]=id&sort[]=rating` sorts by `rating ASC, id ASC`.

Use `TD::make('created_at')->sort()` to make a [table header sortable](/en/docs/table/#sorting).

#### Default sorting

Use `defaultSort()` to set the order when the query has none.

```php
Post::filters()->defaultSort('created_at', 'desc')->paginate();
```

#### Sort by a JSON value

To sort by values within a JSON column, add the column to `SortableBy`.

```php
#[SortableBy(['metadata'])]
```

Use dots for the path in the URL. For example, `?sort=metadata.rank` sorts by rank, and
`?sort=-metadata.scores.0` sorts by the first score in descending order.

#### Custom sorting

Map a sort key to a class that implements `Orchid\Filters\Sort`. For example, on a `User` model with
a `profile()` relationship, declare a sorter for `profile.city`.

```php
#[SortableBy(['profile.city' => ProfileCitySort::class])]
```

Install [Eloquent Power Joins](https://github.com/kirschbaum-development/eloquent-power-joins) for this example.
Orchid resolves the sorter from Laravel's container and passes the query, the declared key, and `asc` or `desc`.

```php
use Illuminate\Database\Eloquent\Builder;
use Orchid\Filters\Sort;

final class ProfileCitySort implements Sort
{
    /** @param 'asc'|'desc' $direction */
    public function __invoke(Builder $query, string $property, string $direction): void
    {
        $query->orderByPowerJoins($property, $direction);
    }
}
```

With `User::filters()->paginate()`, `?sort=-profile.city` sorts users by city in descending order.
Use `orderByLeftPowerJoins()` to include users without a profile.

## Attribute inheritance

A model inherits each attribute from the nearest parent that declares it. Declare a new list to replace
the inherited list, or pass `[]` to disable it.

See the [15.x upgrade guide](/en/docs/upgrade) to migrate existing models.
