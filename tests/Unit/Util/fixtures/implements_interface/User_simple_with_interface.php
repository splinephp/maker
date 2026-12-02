<?php

namespace App\Entity;

use App\Security\UserInterface;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class User implements DummyInterface, UserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column()]
    private ?int $id = null;

    public function getId(): ?int
    {
        return $this->id;
    }
}
