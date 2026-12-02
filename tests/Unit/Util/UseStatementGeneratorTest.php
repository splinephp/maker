<?php

namespace Spline\Maker\Tests\Unit\Util;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Spline\Maker\Util\Sorter;
use Spline\Maker\Util\UseStatementGenerator;

/**
 * @author Jesse Rushlow <jr@rushlow.dev>
 */
#[CoversClass(UseStatementGenerator::class)]
class UseStatementGeneratorTest extends TestCase
{
    public function testUseStatements(): void
    {
        $unsorted = new UseStatementGenerator([
            Sorter::class,
            \App\Controller\SomeController::class,
            \Symfony\Component\Console\Command\Command::class,
        ]);

        $expected = <<< 'EOT'
            use App\Controller\SomeController;
            use Spline\Maker\Util\Sorter;
            use Symfony\Component\Console\Command\Command;

            EOT;
        self::assertSame($expected, (string) $unsorted);
    }

    public function testComplexStatements(): void
    {
        $unsorted = new UseStatementGenerator([
            \Symfony\Bundle\FrameworkBundle\Controller\AbstractController::class,
            \App\Form\RegistrationFormType::class,
            \App\Entity\User::class,
            \Symfony\Bridge\Twig\Mime\TemplatedEmail::class,
            \Symfony\Component\HttpFoundation\Request::class,
            \Symfony\Component\HttpFoundation\Response::class,
            \Symfony\Component\Routing\Attribute\Route::class,
            \Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface::class,
            \App\Security\EmailVerifier::class,
            \Symfony\Component\Mime\Address::class,
            \SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface::class,
            \Doctrine\ORM\EntityManagerInterface::class,
        ]);

        $expected = <<< 'EOT'
            use App\Entity\User;
            use App\Form\RegistrationFormType;
            use App\Security\EmailVerifier;
            use Doctrine\ORM\EntityManagerInterface;
            use Symfony\Bridge\Twig\Mime\TemplatedEmail;
            use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
            use Symfony\Component\HttpFoundation\Request;
            use Symfony\Component\HttpFoundation\Response;
            use Symfony\Component\Mime\Address;
            use Symfony\Component\Routing\Attribute\Route;
            use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;
            use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

            EOT;
        self::assertSame($expected, (string) $unsorted);
    }

    public function testUseStatementsWithAliases(): void
    {
        $unsorted = new UseStatementGenerator([
            \Symfony\UX\Turbo\Attribute\Broadcast::class,
            \ApiPlatform\Core\Annotation\ApiResource::class,
            [\Doctrine\ORM\Mapping::class => 'ORM'],
        ]);

        $expected = <<< 'EOT'
            use ApiPlatform\Core\Annotation\ApiResource;
            use Doctrine\ORM\Mapping as ORM;
            use Symfony\UX\Turbo\Attribute\Broadcast;

            EOT;
        self::assertSame($expected, (string) $unsorted);
    }

    public function testUseStatementsWithDuplicates(): void
    {
        $unsorted = new UseStatementGenerator([
            \Symfony\UX\Turbo\Attribute\Broadcast::class,
            \ApiPlatform\Core\Annotation\ApiResource::class,
            \ApiPlatform\Core\Annotation\ApiResource::class,
        ]);

        $expected = <<< 'EOT'
            use ApiPlatform\Core\Annotation\ApiResource;
            use Symfony\UX\Turbo\Attribute\Broadcast;

            EOT;
        self::assertSame($expected, (string) $unsorted);
    }
}
