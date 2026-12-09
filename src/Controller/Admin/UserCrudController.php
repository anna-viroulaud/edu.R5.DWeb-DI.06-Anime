<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** @extends AbstractCrudController<\App\Entity\User> */
class UserCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            EmailField::new('email'),
            TextField::new('pseudo'),

            // Relié à User::$plainPassword (non enregistré en base) : on le chiffre avant de sauvegarder.
            // Obligatoire à la création, laisser vide en modification pour garder l'ancien.
            TextField::new('plainPassword', 'Password')
                ->setFormType(PasswordType::class)
                ->setRequired(Crud::PAGE_NEW === $pageName)
                ->onlyOnForms(),

            // Liste fermée : impossible de créer un rôle qui n'existe pas avec une faute de frappe
            ChoiceField::new('roles', 'Roles')
                ->setChoices(['User' => 'ROLE_USER', 'Admin' => 'ROLE_ADMIN'])
                ->allowMultipleChoices()
                ->renderExpanded()
                ->renderAsBadges(),
            BooleanField::new('isVerified'),
            BooleanField::new('blocked', 'Blocked'),
            DateTimeField::new('createdAt')->hideOnForm(),
            DateTimeField::new('cguValidatedAt')->hideOnForm(),
        ];
    }

    // Hachage automatique à la création
    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->hashPassword($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    // Hachage automatique à la modification
    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->hashPassword($entityInstance);

        // Un admin ne peut pas se bloquer lui-même
        if ($entityInstance === $this->getUser()) {
            $entityInstance->setBlocked(false);
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    private function hashPassword(User $user): void
    {
        // Le formulaire a rempli $plainPassword : on le chiffre, puis on l'efface de la mémoire
        $plainPassword = $user->getPlainPassword();
        if ($plainPassword) {
            $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
            $user->setPlainPassword(null);
        }
    }
}
