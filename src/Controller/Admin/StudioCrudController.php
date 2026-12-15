<?php

namespace App\Controller\Admin;

use App\Entity\Studio;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;

// Configuration par défaut d'EasyAdmin : tous les champs du studio (id, nom) sont affichés
/** @extends AbstractCrudController<\App\Entity\Studio> */
class StudioCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Studio::class;
    }
}
