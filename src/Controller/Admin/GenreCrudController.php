<?php

namespace App\Controller\Admin;

use App\Entity\Genre;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;

// Configuration par défaut d'EasyAdmin : tous les champs du genre (id, nom) sont affichés
/** @extends AbstractCrudController<\App\Entity\Genre> */
class GenreCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Genre::class;
    }
}
