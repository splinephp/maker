# make:entity

Creates a Doctrine entity and its repository, or adds fields and relations to an
entity that already exists.

```bash
# ask for everything
vendor/bin/maker make:entity

# create or extend a named entity
vendor/bin/maker make:entity Product

# name the table up front
vendor/bin/maker make:entity BlogPost --table=blog_posts
```

Inside your own console the command is the same, e.g. `php bin/console make:entity`
or `php artisan make:entity`. See [Framework integration](integration.md).

## Options

| Option          | Description                                                                              |
| --------------- | ---------------------------------------------------------------------------------------- |
| `name`          | The entity class, e.g. `Product`, `Blog\Post` or `\App\Domain\Product`. Asked for when missing. |
| `--table=NAME`  | The table of a new entity. Without it, the generator asks, defaulting to Doctrine's name. |
| `--regenerate`  | Writes the missing methods for existing mappings instead of adding fields.               |
| `--overwrite`   | With `--regenerate`, replaces existing methods too.                                       |

## Creating an entity

A new entity starts with two identifiers: an auto-increment `id` and a unique
`uuid` column. See [Two identifiers](#two-identifiers). The generator then asks for
the table name and the fields, one at a time:

```text
 Database table name [Product]:
 > products

 New property name (press <return> to stop adding fields):
 > price

 Field type (enter ? to see all types) [string]:
 > decimal

 Precision (total number of digits stored: 100.00 would be 5) [10]:
 > 10

 Scale (number of decimals to store: 100.00 would be 2) [0]:
 > 2

 Can this field be null in the database (nullable) (yes/no) [no]:
 > no

 Default value (press <return> for none):
 >
```

Press return on an empty property name to finish. A table name that is a reserved
word of your database, such as `order`, is quoted for you.

Run the command again for the same entity to add more fields: it extends the class
rather than generating it again.

## Two identifiers

Every new entity gets an `id` and a `uuid`, each with its own job:

- **`id`** is for the database. As the primary key it is what foreign keys and
  joins use, and an integer keeps those small and fast.
- **`uuid`** is for the outside world: URLs, API responses, anything you share.
  It does not reveal how many rows you have or let anyone guess the next one, and
  it exists as soon as the object is created, before it is saved. It is a UUID v7,
  so new values sort by creation time and index well.

```php
#[ORM\Column(type: Types::GUID, unique: true)]
private string $uuid;

public function __construct()
{
    $this->uuid = Uuid::v7()->toRfc4122();
}
```

The `uuid` has a getter but no setter: once created, it never changes. It is stored
as a string, so it needs `symfony/uid` only to create it, and no Doctrine type
registration.

This is a starting point, not a rule. An entity that is never exposed, such as a
join table, has no use for a `uuid`: remove the property, its getter and the line
in the constructor. Symfony MakerBundle does it differently: its `--with-uuid`
replaces the integer primary key with a UUID instead of adding one next to it.

## Fields

For each field the generator asks for:

- **The name.** It suggests a type from it: `createdAt` gets `datetime_immutable`,
  `isActive` and `hasStock` get `boolean`, a name ending in `_id` gets `integer`.
  A name that is a reserved word of the database can only be used for a relation.
- **The Doctrine type.** Enter `?` to list them all.
- **The length** of a string, or **the precision and scale** of a decimal.
- **Whether it can be null.**
- **A default value**, for a field that cannot be null. It is set on the property
  and as the column's default in the database.

| Type                     | Default value                                                     |
| ------------------------ | ----------------------------------------------------------------- |
| `boolean`                | `true` or `false`                                                 |
| `integer`, `smallint`    | an integer                                                        |
| `float`                  | a number                                                          |
| `decimal`, `bigint`      | a number, kept as a string                                        |
| `string`, `text`         | any text; `""` for an empty string                                |
| an enum                  | the name of a case, e.g. `Draft`                                  |
| `datetime`, `datetimetz` | `now`: the constructor creates the date, the database `CURRENT_TIMESTAMP` |

A field with a default value is typed non-nullable, since it always has a value.

### Enums

Choose the `enum` type and give the class of a backed enum, e.g. `App\Enum\Status`.
A field can hold one case, or several stored as JSON.

## Relations

Choose the `relation` type, or one of `ManyToOne`, `OneToMany`, `ManyToMany` and
`OneToOne`, to relate the entity to another one. The generator asks for the target
entity, the kind of relation, whether it can be null, and whether the other entity
gets a property for it as well.

For a bidirectional relation it writes both sides: a `ManyToOne` `category` on
`Product` and a `products` collection on `Category`, with `getProducts()`,
`addProduct()` and `removeProduct()`.

A required `ManyToOne` without the other side gets a strict setter,
`setCategory(Category $category)`. With the other side mapped, the setter accepts
`null`, because `removeProduct()` sets it back to `null`.

When the target's primary key column is not named `id`, the join column names it
with `referencedColumnName`.

## What it generates

A `Product` with a name, a price, an enum status defaulting to `Draft`, a
published flag defaulting to `false`, a creation date defaulting to now, and a
required relation to `Category` (excerpt):

```php
#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'products')]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::GUID, unique: true)]
    private string $uuid;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $price = null;

    #[ORM\Column(options: ['default' => ProductStatus::Draft])]
    private ProductStatus $status = ProductStatus::Draft;

    #[ORM\Column(options: ['default' => false])]
    private bool $isPublished = false;

    #[ORM\Column(options: ['default' => new CurrentTimestamp()])]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(inversedBy: 'products')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Category $category = null;

    public function __construct()
    {
        $this->uuid = Uuid::v7()->toRfc4122();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getStatus(): ProductStatus
    {
        return $this->status;
    }

    public function setStatus(ProductStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    // ... a getter and setter for every field
}
```

The repository extends Doctrine's `EntityRepository`.

## Regenerating methods

`--regenerate` reads the Doctrine mapping of existing entities and writes the
getters, setters, adders and removers they are missing. Give it a class or a
namespace, or let it ask:

```bash
vendor/bin/maker make:entity --regenerate
vendor/bin/maker make:entity 'App\Entity\Product' --regenerate
vendor/bin/maker make:entity 'App\Entity' --regenerate
```

Existing methods are kept; add `--overwrite` to replace them. Properties that come
from a trait or a parent class are left alone.

## Before you migrate

The generator writes classes, not migrations. Review them first: relation
ownership, cascade options, nullable fields and indexes are worth a second look.
When your console has Doctrine Migrations, the command ends with the one to run
next, e.g. `php bin/console migrations:diff`.
