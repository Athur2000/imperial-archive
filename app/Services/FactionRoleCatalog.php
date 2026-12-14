<?php

declare(strict_types=1);

final class FactionRoleCatalog
{
    private const DEFAULT_ROLES = [
        'Dano — Combatente',
        'Defesa — Protetor',
        'Suporte — Especialista',
        'Reconhecimento — Batedor',
        'Comando — Oficial',
    ];

    private const ROLES = [
        'Adeptus Astartes' => [
            'Dano — Marine de Assalto',
            'Dano — Devastador',
            'Defesa — Linha de frente',
            'Infiltração — Batedor ou Vanguard',
            'Suporte — Apotecário',
            'Suporte psíquico — Bibliotecário',
            'Suporte técnico — Tecnomarine',
            'Comando — Sargento ou Capitão',
        ],
        'Astra Militarum' => [
            'Dano — Infantaria',
            'Dano — Armas pesadas',
            'Dano — Atirador de elite',
            'Defesa — Tripulante de blindado',
            'Reconhecimento — Batedor',
            'Suporte — Médico de campo',
            'Comando — Oficial de regimento',
        ],
        'Adepta Sororitas' => [
            'Dano — Irmã de Batalha',
            'Dano corpo a corpo — Repentia',
            'Dano pesado — Retributora',
            'Assalto móvel — Serafim',
            'Suporte — Hospitaleira',
            'Suporte e liderança — Dialogus ou Canonesa',
        ],
        'Adeptus Mechanicus' => [
            'Dano à distância — Skitarii Ranger',
            'Dano de assalto — Skitarii Vanguard',
            'Dano corpo a corpo — Sicarian ou Electro-sacerdote',
            'Infiltração — Sicarian Infiltrador',
            'Suporte técnico — Enginseer',
            'Comando e tecnologia — Tecno-sacerdote',
            'Dano pesado — Kataphron',
        ],
        'Adeptus Custodes' => [
            'Dano corpo a corpo — Guarda Custódio',
            'Defesa — Custódio Warden',
            'Dano pesado — Terminator Allarus',
            'Comando — Shield-Captain',
            'Suporte e liderança — Vexilus Praetor',
        ],
        'Inquisição' => [
            'Comando — Inquisidor',
            'Dano — Agente de campo',
            'Infiltração — Acólito ou Operativo',
            'Dano psíquico — Psíquico sancionado',
            'Suporte — Especialista ou Analista',
            'Investigação — Interrogador',
        ],
        'Officio Assassinorum' => [
            'Dano à distância — Vindicare',
            'Infiltração e disfarce — Callidus',
            'Dano de assalto — Eversor',
            'Controle antipsíquico — Culexus',
        ],
        'Imperial Knights' => [
            'Dano à distância — Knight Errant',
            'Dano corpo a corpo — Knight Gallant',
            'Dano pesado — Knight Crusader',
            'Defesa — Knight Warden',
            'Batedor móvel — Armiger',
            'Comando — Cavaleiro nobre',
        ],
        'Thousand Sons' => [
            'Dano — Feiticeiro',
            'Controle psíquico — Manipulador do Warp',
            'Suporte — Ritualista ou Cabalista',
            'Dano à distância — Guerreiro Rubrica',
            'Defesa — Terminator Scarab Occult',
            'Assalto — Mutante Tzaangor',
        ],
    ];

    public static function forFaction(string $factionName): array
    {
        return self::ROLES[$factionName] ?? self::DEFAULT_ROLES;
    }

    public static function allows(string $factionName, string $roleName): bool
    {
        return in_array($roleName, self::forFaction($factionName), true);
    }
}
