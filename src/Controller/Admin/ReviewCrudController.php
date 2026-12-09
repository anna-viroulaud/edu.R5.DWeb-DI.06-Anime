<?php

namespace App\Controller\Admin;

use App\Entity\Review;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;

// Modération des avis : voir qui a écrit quoi, sur quel animé, et supprimer les abus
/** @extends AbstractCrudController<\App\Entity\Review> */
class ReviewCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Review::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Review')
            ->setEntityLabelInPlural('Reviews')
            ->setDefaultSort(['createdAt' => 'DESC']); // les plus récents en premier
    }

    // Un avis est écrit par un membre : l'admin ne peut pas en créer, seulement corriger ou supprimer
    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW);
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            AssociationField::new('user', 'Author')->hideOnForm(),
            AssociationField::new('anime', 'Anime')->hideOnForm(),
            IntegerField::new('rating', 'Rating /5'),
            TextareaField::new('comment', 'Comment'),
            DateTimeField::new('createdAt', 'Date')->hideOnForm(),
        ];
    }
}
