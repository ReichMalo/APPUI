<?php

namespace App\Tests\Unit\Form;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Validator\Validation;

class RegistrationFormTypeTest extends TypeTestCase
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
        $user = new User();
        $form = $this->factory->create(RegistrationFormType::class, $user);

        $form->submit([
            'username' => '',
            'email' => '',
            'plainPassword' => [
                'first' => '',
                'second' => '',
            ],
            'agreeTerms' => false,
        ]);

        $this->assertTrue($form->isSynchronized());
        $this->assertFalse($form->isValid());
        $this->assertGreaterThan(0, $form->get('username')->getErrors()->count());
        $this->assertGreaterThan(0, $form->get('email')->getErrors()->count());
        $this->assertGreaterThan(0, $form->get('plainPassword')->get('first')->getErrors()->count());
        $this->assertGreaterThan(0, $form->get('agreeTerms')->getErrors()->count());
    }

    public function testSubmitShortPasswordIsInvalid(): void
    {
        $user = new User();
        $form = $this->factory->create(RegistrationFormType::class, $user);

        $form->submit([
            'username' => 'SarahDev',
            'email' => 'sarah@example.com',
            'plainPassword' => [
                'first' => 'short',
                'second' => 'short',
            ],
            'agreeTerms' => true,
        ]);

        $this->assertTrue($form->isSynchronized());
        $this->assertFalse($form->isValid());
        $this->assertGreaterThan(0, $form->get('plainPassword')->get('first')->getErrors()->count());
    }

    public function testSubmitValidDataIsValid(): void
    {
        $user = new User();
        $form = $this->factory->create(RegistrationFormType::class, $user);

        $form->submit([
            'username' => 'SarahDev',
            'email' => 'sarah@example.com',
            'plainPassword' => [
                'first' => 'supersecret123',
                'second' => 'supersecret123',
            ],
            'agreeTerms' => true,
        ]);

        $this->assertTrue($form->isSynchronized());
        $this->assertTrue($form->isValid());
        $this->assertSame('SarahDev', $user->getUsername());
        $this->assertSame('sarah@example.com', $user->getEmail());
        $this->assertSame('supersecret123', $form->get('plainPassword')->getData());
    }
}
