<?php

namespace App\Form;

use App\Entity\Hodina;
use App\Entity\Lessons;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LessonType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' =>'Zkratka do rozrvhu',
                'required' => true
            ])
            ->add('longName', TextType::class,[
                'label' => 'Celý název předmětu',
                'required'=>false
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Typ výuky',
                'choices' => [
                    'Přednáška' => 'Přednáška',
                    'Cvičení' => 'Cvičení',
                ],
                'expanded' => true,
                'required' => true
            ])
            ->add('dayOfWeek', ChoiceType::class, [
                'label' => 'Den',
                'choices' => [
                    'Pondělí' => 1,
                    'Úterý' => 2,
                    'Středa' => 3,
                    'Čtvrtek' => 4,
                    'Pátek' => 5
                ],
                'required' => true
            ])
            ->add('room', TextType::class, [
                'label' => 'Místnost',
                'required' => true
            ])
            ->add('vybraneHodiny', EntityType::class, [
                'class' => Hodina::class,
                'choice_label' => fn(Hodina $h) => $h->getPoradi(),
                'choice_attr' => fn(Hodina $h) => [
                    'title' => $h->getZacatek()->format('H:i') . ' - ' . $h->getKonec()->format('H:i')
                ],
                'multiple' => true,
                'expanded' => true,
                'mapped' => false,
                'label' => 'Vyber bloky výuky',
                'required' => true
            ])
            ->add('teacher', TextType::class,[
                'label'=>"Vyučující",
                'required'=>true
            ])
            ->add('moodle',TextType::class,[
                'label' =>"Moodle",
                'required'=>false
            ])
            ->add('temporary', CheckboxType::class,[
                'label'=> "Jednorázová hodina",
                'required'=>false
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Lessons::class]);
    }
}
