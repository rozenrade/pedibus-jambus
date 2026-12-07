<?php

// src/Form/HikingProgramType.php
namespace App\Form;

use App\Entity\HikingProgram;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Vich\UploaderBundle\Form\Type\VichFileType;

class HikingProgramType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $currentYear = (int) date('Y');

        $builder
            ->add('title', TextType::class, [
                'label' => 'Nom du document',
                'required' => false,
            ])
            ->add('subtitle', TextType::class, [
                'label' => 'Sous-titre',
                'required' => false,
            ])

            ->add('year', IntegerType::class, [
                'label' => 'Année',
                'required' => true,
                'data' => $currentYear,
                'attr' => [
                    'min' => 2020,
                    'max' => 2030
                ]
            ])
            ->add('quarter', ChoiceType::class, [
                'label' => 'Type de programme',
                'required' => true,
                'placeholder' => 'Sélectionnez un trimestre',
                'choices' => [
                    'Sorties Grandes Évasions' => null,
                    '1er trimestre' => 1,
                    '2ème trimestre' => 2,
                    '3ème trimestre' => 3,
                    '4ème trimestre' => HikingProgram::QUARTER_FOURTH_TRIMESTER,
                    'Courts séjours' => HikingProgram::QUARTER_COURTS_SEJOURS,
                    'Privé' => HikingProgram::QUARTER_PRIVATE,
                ],
            ])

            ->add('isPublic', CheckboxType::class, [
                'label' => 'Visible sur le site public',
                'required' => false,
                'help' => 'Décochez pour réserver ce document aux administrateurs uniquement.'
            ]);

        // Ajoutez le champ pdfFile avec des options conditionnelles
        $pdfFileOptions = [
            'label' => 'Document principal',
            'required' => $options['is_new'],
            'allow_delete' => false,
            'download_uri' => false,
            'download_label' => 'Télécharger',
            'delete_label' => 'Supprimer',
            'attr' => [
                'accept' => '.pdf,.doc,.docx,.xls,.xlsx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
        ];

        $allowedDocumentExtensions = [
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', 'application/x-ole-storage'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'xls' => ['application/vnd.ms-excel', 'application/msexcel', 'application/x-msexcel', 'application/x-ole-storage'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        ];

        $pdfFileOptions['constraints'] = [
            new \Symfony\Component\Validator\Constraints\File([
                'maxSize' => '5M',
                'extensions' => $allowedDocumentExtensions,
                'extensionsMessage' => 'Veuillez télécharger un document PDF, Word (.doc, .docx) ou Excel (.xls, .xlsx) valide.',
            ]),
        ];

        if ($options['is_new']) {
            $pdfFileOptions['constraints'][] = new \Symfony\Component\Validator\Constraints\NotNull([
                'message' => 'Veuillez sélectionner un document.',
            ]);
        }

        $builder->add('pdfFile', VichFileType::class, $pdfFileOptions);

        $builder
            ->add('additionalTitle', TextType::class, [
                'label' => 'Intitulé du document complémentaire',
                'required' => false,
            ])
            ->add('additionalPdfFile', VichFileType::class, [
                'label' => 'Document complémentaire',
                'required' => false,
                'allow_delete' => false,
                'download_uri' => false,
                'attr' => [
                    'accept' => '.pdf,.doc,.docx,.xls,.xlsx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ],
                'constraints' => [
                    new \Symfony\Component\Validator\Constraints\File([
                        'maxSize' => '5M',
                        'extensions' => $allowedDocumentExtensions,
                        'extensionsMessage' => 'Veuillez télécharger un document PDF, Word (.doc, .docx) ou Excel (.xls, .xlsx) valide.',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => HikingProgram::class,
            'is_new' => true, // Par défaut, c'est pour la création
        ]);

        $resolver->setAllowedTypes('is_new', 'bool');
    }
}
