<?php

namespace App\Tests\Form;

use App\Form\AccountPasswordType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Validator\Validation;
use PHPUnit\Framework\TestCase;

class AccountPasswordTypeTest extends TestCase
{
    public function testAcceptsPasswordMeetingAllRequirements(): void
    {
        $form = $this->createPasswordForm('StrongPassword123!', 'StrongPassword123!');

        self::assertTrue($form->isValid());
    }

    public function testRejectsPasswordMissingAnyRequiredCondition(): void
    {
        foreach ([
            'Aa1!',
            'strongpassword123!',
            'STRONGPASSWORD123!',
            'StrongPassword!!',
            'StrongPassword123',
        ] as $password) {
            $form = $this->createPasswordForm($password, $password);

            self::assertFalse($form->isValid(), sprintf('Expected "%s" to be rejected.', $password));
        }
    }

    public function testRejectsDifferentConfirmation(): void
    {
        $form = $this->createPasswordForm('StrongPassword123!', 'StrongPassword123?');

        self::assertFalse($form->isValid());
    }

    private function createPasswordForm(string $password, string $confirmation): FormInterface
    {
        $factory = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory();
        $form = $factory->create(AccountPasswordType::class);
        $form->submit([
            'currentPassword' => 'current-password',
            'newPassword' => [
                'first' => $password,
                'second' => $confirmation,
            ],
        ]);

        return $form;
    }
}
