<?php

declare(strict_types=1);

namespace Spline\Maker\Tests\Unit\Maker\Fixtures;

enum PostStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
}
