<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class NewsletterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Votre adresse email',
                'attr' => ['autocomplete' => 'email', 'maxlength' => 254],
                'constraints' => [
                    new NotBlank(message: 'Indiquez votre adresse email.'),
                    new Email(message: 'Cette adresse email n\'est pas valide.'),
                    new Length(max: 254, maxMessage: 'Cette adresse email est trop longue.'),
                ],
            ])
            // Hidden from people, filled in by robots.
            ->add('website', TextType::class, [
                'label' => 'Ne pas remplir',
                'required' => false,
                'attr' => ['autocomplete' => 'off', 'tabindex' => -1],
            ]);
    }
}
