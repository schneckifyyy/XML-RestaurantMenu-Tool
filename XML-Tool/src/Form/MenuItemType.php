<?php

namespace App\Form;

use App\Dto\MenuItem;
use App\Service\MenuXmlService;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MenuItemType extends AbstractType
{
    public function __construct(
        private readonly MenuXmlService $menuXmlService,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('section', ChoiceType::class, [
                'label' => 'Bereich',
                'choices' => $this->menuXmlService->getSectionChoices(),
                'placeholder' => 'Bereich auswählen',
                'required' => true,
            ])
            ->add('name', TextType::class, [
                'label' => 'Name',
            ])
            ->add('allergene', TextType::class, [
                'label' => 'Allergene',
                'required' => false,
            ])
            ->add('preis', TextType::class, [
                'label' => 'Preis',
            ])
            ->add('beschreibung', TextareaType::class, [
                'label' => 'Beschreibung',
                'required' => false,
                'attr' => [
                    'rows' => 3,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => MenuItem::class,
        ]);
    }
}

