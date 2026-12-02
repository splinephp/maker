<?php

declare(strict_types=1);

namespace Spline\Maker\Tests\Unit\Doctrine\Fixtures;

use Doctrine\ORM\Mapping as ORM;

// a legacy table whose key column is not "id"
#[ORM\Entity]
class Brand
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'idMarque')]
    public ?int $id = null;
}
