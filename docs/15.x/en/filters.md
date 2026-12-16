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
| Find users whose city in JSON is Paris | `?filter[metadata->city]=Paris` |
| Sort by the city stored in JSON | `?sort=metadata->city` |

Use the same key in your model attributes, in `TD::make()`, and in the URL. The dot in `profile.city`
refers to a relationship. The arrow in `metadata->city` selects [a key inside a JSON column](#json-values).

See [Handling HTTP Parameters](#handling-http-parameters) to allow these parameters on a model.

## Writing a Filter

Extend `Orchid\Screen\Filter` to add a field to a screen. If you only need to change the query,
extend `Orchid\Filters\QueryFilter`.

To add an email search field, create an `EmailFilter`.

```shell
php artisan orchid:filter EmailFilter
```

In `app/Orchid/Filters/EmailFilter.php`, define the field in `display()` and the condition in `run()`.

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

In a screen filter, `parameters()` lists the request keys used to fill the form, display the active value
and reset the filter. By default, the filter runs when any listed key is present. Omit `parameters()`
to run it on every request.

Add the `Orchid\Filters\Filterable` trait to your model, then pass the filter to `filter()`.

```php
use App\Models\User;
use App\Orchid\Filters\EmailFilter;

User::filter([EmailFilter::class])->simplePaginate();
```

### Using Filters for Different Models

You can reuse `EmailFilter` on any model that uses `Filterable` and has an `email` column.

```php
$filters = [
    EmailFilter::class,
];

User::filter($filters)
    ->simplePaginate();

Customer::filter($filters)
    ->simplePaginate();
```

### Filters Without Fields

A `QueryFilter` can limit a mailing list to users who have verified their email address.
This filter runs without any input from the user.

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

A query filter runs on every request by default. To require a request key, return it from `parameters()`.
For example, `return ['verified'];` matches both `?verified=1` and `?verified=0`.

To apply the filter only when the user opts in, add `shouldApply()` to `VerifiedUsersFilter`.

```php
public function shouldApply(): bool
{
    return $this->request->boolean('verified');
}
```

### Parameter Patterns

List several keys in `parameters()` to match any of them. Use `*` in place of an array index.
For example, a city filter can accept `city` or the city of any address.

```php
public function parameters(): array
{
    return ['city', 'addresses.*.city'];
}
```

Orchid calls `run()` once even when both `addresses[0][city]` and `addresses[1][city]` are present.

### Customizing Filter Display Values

The default selection template uses `Filter::value()` to label active filters.
For example, to display `Email: jane@example.com`, override `value()` in `EmailFilter`.

```php
public function value(): string
{
    return 'Email: '.$this->request->input('email');
}
```

## Selection

A `Selection` groups filters for a query and a screen. For example, a mailing list can always exclude
unverified users and let you search the remaining users by email.

```shell
php artisan orchid:selection MailingSelection
```

The generated `filters()` method declares `@return iterable<QueryFilter|class-string<QueryFilter>>`.
You can return filter instances, class names or both. Since `Orchid\Screen\Filter` extends `QueryFilter`,
both filters belong in the same selection.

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

Pass the selection to `filter()` to apply both filters along with the model's URL filters and sorting.

```php
use App\Models\User;
use App\Orchid\Layouts\MailingSelection;

User::filter(MailingSelection::class)->simplePaginate();
```

To apply only the filters in the selection, use `filterOnly()`. The email field still works,
but Orchid skips the model's automatic column filters and sorting.

```php
User::filterOnly(MailingSelection::class)->simplePaginate();
```

### Displaying on a Screen

Add the same selection to your [screen](/en/docs/screens) to display the email field.

```php
use App\Orchid\Layouts\MailingSelection;

public function layout(): array
{
    return [
        MailingSelection::class,
    ];
}
```

Both filters can change the query. Only `EmailFilter` adds a field to the screen.
Returning an empty array from `display()` hides the filter without changing when it runs.

### Column Filters

A column filter such as `Where` skips missing and null values. Zero and `false` are valid.
Override `getHttpValue()` to read another input. If you also declare keys in `parameters()`,
the request must contain at least one of them.

To add a column filter to a selection, pass an instance
such as `new Where('status')` so the filter knows which column to use. If the model already declares
the same filter in `FilterableBy`, leave it out of the selection to avoid applying the condition twice.

### Customization with Templates

The default template, `TEMPLATE_DROP_DOWN`, displays the fields in a dropdown. To show them in a row,
set the `$template` property on your selection.

```php
public $template = self::TEMPLATE_LINE;
```

You may also set `$template` to the name of a custom Blade view.

#### Custom Column Filters

To use the same condition on several columns, extend `ColumnFilter` and implement `apply()`.
Orchid resolves relationships and JSON paths before passing the column to your method.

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

With `#[FilterableBy(['rating' => AtLeast::class])]`, the request `?filter[rating]=4` returns posts rated four or higher.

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

Use `Like` for substring searches. Laravel automatically uses `ILIKE` on PostgreSQL.
On MySQL, case sensitivity depends on the column's collation.

Call `filter()` before paginating the results.

```php
Post::filter()->paginate();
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
to `filter()` and the equivalent Eloquent condition.

To find records whose name contains the letter “A”, use `Like`.

```php
// http://example.com/demo?filter[name]=A
Post::filter(filterableBy: ['name' => Like::class]);

// Equivalent Eloquent condition
$model->whereLike('name', '%A%');
```

To select several IDs, use `WhereIn` for `id` on this query.

```php
// http://example.com/demo?filter[id]=1,2,3,4,5
Post::filter(filterableBy: ['id' => WhereIn::class]);

// Equivalent Eloquent condition
$model->whereIn('id', [1, 2, 3, 4, 5]);
```

If the user supplies a minimum and a maximum instead, use `WhereMinMax`.
Both endpoints are included.

```php
// http://example.com/demo?filter[id][min]=1&filter[id][max]=5
Post::filter(filterableBy: ['id' => WhereMinMax::class]);

// Equivalent Eloquent conditions
$model->where('id', '>=', 1)
    ->where('id', '<=', 5);
```

`WhereIn` also accepts an array of IDs.

```php
// http://example.com/demo?filter[id][]=1&filter[id][]=2&filter[id][]=3
Post::filter(filterableBy: ['id' => WhereIn::class]);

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

What if a user's city is stored in their profile? Use a dot to separate the relationship name
from the column. For example, if `User` has a `profile()` relationship, add `profile.city` to its filters.

```php
#[FilterableBy([
    'name'         => Like::class,
    'profile.city' => Where::class,
])]
```

With `?filter[profile.city]=Paris`, `User::filter()` returns only users whose profile lists Paris as their city.

> See [Filtering a table](/en/docs/table/#filtration) to display the city and add a search field to its heading.

### Sorting

Use `SortableBy` to list the columns readers can sort by. For example, on the `Post` model
you can allow sorting by rating or publication date.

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

Call `filter()` to apply the requested sort order.
This method will handle the sorting based on the provided HTTP parameter. For instance:

```php
Post::filter()->paginate();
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

To sort users by city, add the same `profile.city` path to `SortableBy` on the `User` model.

```php
#[SortableBy(['name', 'profile.city'])]
```

`?sort=profile.city` orders users alphabetically by city. Use `?sort=-profile.city` to reverse
the order. Users without a profile stay in the list.

Sorting supports direct `HasOne` and non-polymorphic `BelongsTo` relationships.
If a user has several profiles, define `profile()` with `latestOfMany()` so filtering, sorting,
and the table all use the same profile.

### Default Sorting

If you want to specify a default sorting order for your data, you can use the `defaultSort` method. This method allows
you to set a default column for sorting when no specific sorting parameter is provided via the HTTP request. For
example:

```php
Post::filter()->defaultSort('id')->paginate();
```

You can also specify the sort direction as a second parameter. For instance:

```php
Post::filter()->defaultSort('id', 'desc')->paginate();
```

### Including relationships

Suppose your articles have comments and you'd like readers to request the author of each comment.
Use the `Includable` attribute to specify which relationships they may request.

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

Call `filter()` to eager load the requested relationships for the articles on the current page.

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

Separate relationships with commas and use dot notation for nested relationships. The second request
loads each article's author, its comments, and the author of each comment. Allowing `comments` alone
doesn't allow `comments.author`. Orchid ignores paths that aren't listed.

If Laravel has already resolved the article through route model binding, call `loadIncludes()`.

```php
public function show(Article $article)
{
    return $article->loadIncludes();
}
```

For `GET /articles/1?include=comments.author`, Orchid uses Eloquent's `loadMissing()` to load only
the missing relationships. If the comments are already loaded, only their authors are queried.

To allow only the article's author on a particular endpoint, pass a list of relationships.

```php
Article::filter(includable: ['author'])->paginate();
Article::filterOnly(includable: ['author'])->paginate();
$article->loadIncludes(['author']);
```

The first query keeps the model's filters and sorts. The second ignores them. Pass `includable: []`
to disable requested relationships without affecting those you explicitly load with `with()`.

### Filters and sorts for a single query

Use the `filterableBy` and `sortableBy` arguments to limit which columns a screen accepts.
For example, `withCount('posts')` adds `posts_count` to this query. You can allow sorting by that
column here without exposing it on other screens.

```php
$users = User::query()
    ->withCount('posts')
    ->filter(
        filterableBy: ['name' => Like::class],
        sortableBy: ['name', 'posts_count'],
    )
    ->paginate();
```

Use `?filter[name]=Alex&sort=-posts_count` to find users whose names contain Alex, starting with
those who have the most posts.

Each argument replaces the corresponding model list for this query. Omit an argument to keep
the model's list, or pass `[]` to disable it. For example, `filter(sortableBy: ['posts_count'])`
keeps the model's filters and allows sorting only by post count.

### Using a specific request

By default, `filter()` reads the current Laravel request. To use a different request, pass it to
`HttpFilter`. Orchid reads the filter values and sort order when you call `filter()`, so changes
made to the request before that call take effect.

```php
use Orchid\Filters\HttpFilter;

$filter = new HttpFilter($request);

$request->merge(['sort' => '-created_at']);

$posts = Post::filter(httpFilter: $filter)->get();
```

Column filters and custom filters passed to `filter()`, including those in a selection, share
the same request. Use `$this->request->header('X-Locale')` in a custom filter to read a header.
Changes to the request are visible to subsequent filters.

### JSON values

Earlier, we looked up a user's city through the `profile` relationship. What if the city is stored
in a JSON column on the user instead? Here's what the `metadata` column might contain.

```json
{
    "city": "Paris",
    "interests": [
        "music",
        "sports"
    ]
}
```

To access the `city` key, place `->` between the column name and the key.
Allow filtering and sorting by city on the `User` model.

```php
#[FilterableBy(['metadata->city' => Where::class])]
#[SortableBy(['metadata->city'])]
```

With `?filter[metadata->city]=Paris`, `User::filter()` returns users from Paris.
Use `?sort=metadata->city` to sort users by city.

To display the city in a table, cast `metadata` to an `array` on the model and use the same path in `TD::make()`.

```php
TD::make('metadata->city', 'City')
    ->filter()
    ->sort()
    ->render(fn (User $user) => e($user->metadata['city'] ?? ''));
```

Use an index to access an array item. For example, `metadata->interests->0` refers to
the user's first interest, `music`.

#### Nested JSON keys

Suppose the city is part of a mailing address. In the same `metadata` column, the city now sits
inside an `address` object.

```json
{
    "address": {
        "city": "Paris",
        "zip": "75001"
    }
}
```

Follow the keys in order to get `metadata->address->city`.
Use `filterOnly()` to allow users to search and sort by city without inheriting the model's other filters or sorts.
If you omit `sortableBy`, no sorting from the URL is applied.

```php
$users = User::query()->filterOnly(
    filterableBy: ['metadata->address->city' => Like::class],
    sortableBy: ['metadata->address->city'],
);
```

Append the following query string to the page URL.

```text
?filter[metadata->address->city]=Par&sort=-metadata->address->city
```

This matches city names containing `Par`, such as `Paris` and `Parma`.
The minus sign reverses the order, so `Parma` comes before `Paris`. Here's the equivalent Eloquent query.

```php
$users = User::query()
    ->whereLike('metadata->address->city', '%Par%')
    ->orderByDesc('metadata->address->city');
```

Older links with `?sort=metadata.address.city` also work. For filtering, use
`filter[metadata->address->city]` to distinguish a nested key from a related column.

List `metadata` in `SortableBy` to allow sorting by any nested key. If a key contains a literal dot,
declare it explicitly, as in `#[SortableBy(['metadata', 'metadata->section.name'])]`.

URL filter values are strings. The database determines how JSON numbers are compared and sorted.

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

Declare `FilterableBy`, `SortableBy` and `Includable` on the model class. Each list inherits independently from the nearest
ancestor that declares its attribute. A child declaration replaces the entire list.
`#[FilterableBy([])]`, `#[SortableBy([])]` or `#[Includable([])]` explicitly disables the inherited list.
Without a declaration anywhere in the hierarchy, that list is empty. Lists are never automatically merged.

The old `$allowedFilters` and `$allowedSorts` properties are no longer read. Migrate child overrides as well,
or they inherit the parent's attribute. See the [15.x upgrade guide](/en/docs/upgrade).
URL allowlists do not replace authorization or tenant restrictions in your application.
