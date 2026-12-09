<?php

namespace App\Controller\Admin;

use App\Entity\Anime;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<\App\Entity\Anime> */
class AnimeCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Anime::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('title'),
            TextareaField::new('synopsis'),
            IntegerField::new('releaseYear'),
            IntegerField::new('episodesCount'),
            TextField::new('posterImage', 'Poster URL')->hideOnIndex(),
            BooleanField::new('isFeatured'),
            AssociationField::new('studio'),
            AssociationField::new('genres'),
        ];
    }

    // Assigne automatiquement l'admin connecté comme créateur de l'anime
    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if (!$entityInstance->getCreatedBy()) {
            /** @var User $user */
            $user = $this->getUser();
            $entityInstance->setCreatedBy($user);
        }

        parent::persistEntity($entityManager, $entityInstance);
    }
}
