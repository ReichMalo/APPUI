<?php

namespace App\Tests\Unit\Form;

use App\Entity\ComponentVersion;
use App\Form\ComponentVersionType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Validator\Validation;

class ComponentVersionTypeTest extends TypeTestCase
{
    protected function getExtensions(): array
    {
        $validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();

        return [
            new ValidatorExtension($validator),
        ];
    }

    public function testSubmitEmptyFieldsDoesNotThrowAndIsInvalid(): void
    {
        $version = new ComponentVersion();
        $form = $this->factory->create(ComponentVersionType::class, $version);

        $form->submit([
            'version' => '',
            'code' => '',
            'changelog' => '',
        ]);

        $this->assertTrue($form->isSynchronized());
        $this->assertFalse($form->isValid());
        $this->assertGreaterThan(0, $form->get('version')->getErrors()->count());
        $this->assertGreaterThan(0, $form->get('code')->getErrors()->count());
    }

    public function testSubmitValidDataIsValid(): void
    {
        $version = new ComponentVersion();
        $form = $this->factory->create(ComponentVersionType::class, $version);

        $form->submit([
            'version' => '1.0.0',
            'code' => '<div>Hello</div>',
            'changelog' => 'Initial version',
        ]);

        $this->assertTrue($form->isSynchronized());
        $this->assertTrue($form->isValid());
        $this->assertSame('1.0.0', $version->getVersion());
        $this->assertSame('<div>Hello</div>', $version->getCode());
    }
}
