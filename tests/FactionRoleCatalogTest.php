<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/Services/FactionRoleCatalog.php';

$thousandSonsRoles = FactionRoleCatalog::forFaction('Thousand Sons');
if (!in_array('Dano — Feiticeiro', $thousandSonsRoles, true)
    || FactionRoleCatalog::allows('Thousand Sons', 'Suporte — Apotecário')
    || !FactionRoleCatalog::allows('Adeptus Astartes', 'Suporte — Apotecário')) {
    throw new RuntimeException('Faction-specific roles were not correctly distinguished.');
}

$factions = [
    'Adeptus Astartes',
    'Astra Militarum',
    'Adepta Sororitas',
    'Adeptus Mechanicus',
    'Adeptus Custodes',
    'Inquisição',
    'Officio Assassinorum',
    'Imperial Knights',
    'Thousand Sons',
];
foreach ($factions as $faction) {
    if (FactionRoleCatalog::forFaction($faction) === []) {
        throw new RuntimeException('Faction has no role options: ' . $faction);
    }
}

echo "FactionRoleCatalogTest: OK\n";
