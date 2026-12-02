<?php

declare(strict_types=1);

namespace Spline\Maker\Tests\Unit\Doctrine\Fixtures;

use Doctrine\ORM\Mapping as ORM;

// its name starts like the Blog namespace, but it is not in it
#[ORM\Entity]
class BlogPost
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;
}
