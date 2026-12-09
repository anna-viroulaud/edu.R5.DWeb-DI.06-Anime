<?php

// Configuration de Rector : il modernise le code automatiquement (syntaxe PHP récente, bonnes pratiques Symfony/Doctrine).
// Voir les changements sans rien modifier : docker compose exec php vendor/bin/rector --dry-run
// Appliquer les changements :            docker compose exec php vendor/bin/rector

use Rector\CodeQuality\Rector\Attribute\SortAttributeNamedArgsRector;
use Rector\CodeQuality\Rector\FuncCall\SortCallLikeNamedArgsRector;
use Rector\CodeQuality\Rector\If_\ExplicitNullableObjectInstanceRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\Property\RemoveDefaultValueFromAssignedPropertyRector;
use Rector\Doctrine\Orm37\Rector\MethodCall\DoctrineQueryBuilderSortDirectionRector;
use Rector\TypeDeclaration\Rector\StmtsAwareInterface\SafeDeclareStrictTypesRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/src',
    ])
    // Syntaxe moderne correspondant à la version de PHP du projet (composer.json)
    ->withPhpSets()
    // Règles Symfony et Doctrine adaptées aux versions installées
    ->withComposerBased(symfony: true, doctrine: true)
    // Règles générales de qualité
    ->withPreparedSets(
        deadCode: true,        // code inutile (variables, conditions jamais vraies…)
        codeQuality: true,     // écritures plus simples
        typeDeclarations: true // types manquants
    )
    // Règles volontairement désactivées : elles rendent le code moins lisible sans le rendre plus sûr
    ->withSkip([
        SortAttributeNamedArgsRector::class,                 // réordonne les arguments (ex : message avant min/max)
        SortCallLikeNamedArgsRector::class,                  // idem pour les appels de fonctions
        RemoveDefaultValueFromAssignedPropertyRector::class, // retirerait les "= null" des entités
        ExplicitNullableObjectInstanceRector::class,         // "if ($date)" deviendrait "if ($date instanceof \DateTimeImmutable)"
        DoctrineQueryBuilderSortDirectionRector::class,      // remplace 'ASC'/'DESC' par une classe peu connue
        SafeDeclareStrictTypesRector::class,                 // ajouterait declare(strict_types=1) en haut de chaque fichier
    ]);
