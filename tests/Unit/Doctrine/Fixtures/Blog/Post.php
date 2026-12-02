<?php

declare(strict_types=1);

namespace Spline\Maker\Tests\Unit\Doctrine\Fixtures\Blog;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Post
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;
}
