<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Component;
use App\Entity\ComponentVersion;
use App\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ComponentVersionTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }

    public function testValidSemanticVersionsPassValidation(): void
    {
        $validVersions = ['1.0.0', '1.1.0', '2.0.1', 'v1.0.0', '0.9.5', '1.0.0-beta.1'];

        foreach ($validVersions as $verString) {
            $version = new ComponentVersion();
            $version->setVersion($verString)
                    ->setCode('<div>test</div>');

            $violations = $this->validator->validate($version);
            $this->assertCount(0, $violations, sprintf('Version "%s" should be considered valid.', $verString));
        }
    }

    public function testInvalidVersionsFailValidation(): void
    {
        $invalidVersions = ['invalid', '1', 'abc.def', '1.0.0.0', ''];

        foreach ($invalidVersions as $verString) {
            $version = new ComponentVersion();
            $version->setVersion($verString)
                    ->setCode('<div>test</div>');

            $violations = $this->validator->validate($version);
            $this->assertGreaterThan(0, count($violations), sprintf('Version "%s" should fail validation.', $verString));
        }
    }

    public function testBlankCodeFailsValidation(): void
    {
        $version = new ComponentVersion();
        $version->setVersion('1.0.0')
                ->setCode('');

        $violations = $this->validator->validate($version);
        $this->assertGreaterThan(0, count($violations));
    }

    public function testGettersAndSetters(): void
    {
        $component = new Component();
        $user = new User();
        $now = new \DateTimeImmutable();

        $version = new ComponentVersion();
        $version->setVersion('1.2.3')
                ->setCode('<p>Hello</p>')
                ->setChangelog('Initial commit')
                ->setComponent($component)
                ->setCreatedBy($user)
                ->setCreatedAt($now);

        $this->assertSame('1.2.3', $version->getVersion());
        $this->assertSame('<p>Hello</p>', $version->getCode());
        $this->assertSame('Initial commit', $version->getChangelog());
        $this->assertSame($component, $version->getComponent());
        $this->assertSame($user, $version->getCreatedBy());
        $this->assertSame($now, $version->getCreatedAt());
    }
}
