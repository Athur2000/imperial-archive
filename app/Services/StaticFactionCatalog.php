<?php

declare(strict_types=1);

final class StaticFactionCatalog
{
    public static function all(?string $category = null): array
    {
        $factions = self::catalog();
        if ($category !== null) {
            $factions = array_values(array_filter(
                $factions,
                static fn(array $faction): bool => $faction['category'] === $category
            ));
        }
        return $factions;
    }

    public static function find(int $id): ?array
    {
        foreach (self::catalog() as $faction) {
            if ($faction['id'] === $id) {
                return $faction;
            }
        }
        return null;
    }

    private static function catalog(): array
    {
        return [
            ['id' => 1, 'name' => 'Adeptus Astartes', 'category' => 'Imperium da Humanidade', 'description' => 'Guardiões sobre-humanos das linhagens leais do Imperium.', 'history' => 'Criados pelo Imperador e transformados pela Grande Cruzada.', 'ideology' => 'Dever absoluto, honra e proteção da Humanidade.', 'abilities' => '', 'specialties' => 'Combate corpo a corpo e guerra orbital.', 'equipment' => 'Armaduras servoassistidas, bolter e armamentos relíquias.', 'strengths' => 'Resistência e poderio individual.', 'limitations' => 'Força limitada por escassez de efetivo.', 'image_path' => '/assets/fotos/Adeptus Astartes.webp', 'status' => 'available'],
            ['id' => 2, 'name' => 'Astra Militarum', 'category' => 'Imperium da Humanidade', 'description' => 'A vasta força militar convencional do Imperium.', 'history' => 'Recrutada entre incontáveis mundos imperiais.', 'ideology' => 'Sacrifício coletivo em defesa da humanidade.', 'abilities' => '', 'specialties' => 'Armas combinadas, infantaria e blindados.', 'equipment' => 'Lasgun, chimera e equipamento militar padrão.', 'strengths' => 'Massas de tropas e fogo concentrado.', 'limitations' => 'Dependência de logística e moral variável.', 'image_path' => '/assets/fotos/Astra Militarum.webp', 'status' => 'available'],
            ['id' => 3, 'name' => 'Adepta Sororitas', 'category' => 'Imperium da Humanidade', 'description' => 'Ordens religiosas de guerreiras do culto Imperial.', 'history' => 'Formadas a partir da Santa Sé da Igreja Eclesiárquica.', 'ideology' => 'Fé extrema no Imperador e erradicação da heresia.', 'abilities' => '', 'specialties' => 'Combate contra forças do Caos e guerra santa.', 'equipment' => 'Flamers, armas eclesiásticas e armaduras de batalha.', 'strengths' => 'Determinação e sinergia religiosa.', 'limitations' => 'Exposição ao fanatismo e conflitos internos.', 'image_path' => '/assets/fotos/Adepta Sororitas.jpg', 'status' => 'available'],
            ['id' => 4, 'name' => 'Adeptus Mechanicus', 'category' => 'Imperium da Humanidade', 'description' => 'Culto da máquina responsável pela tecnologia do Imperium.', 'history' => 'Originário de Marte e dos ofícios tecnológicos antigos.', 'ideology' => 'Preservação do conhecimento e veneração da máquina.', 'abilities' => '', 'specialties' => 'Tecnologia, forja e robótica.', 'equipment' => 'Exoesqueleto, armas arcano-tecnológicas e servoskulls.', 'strengths' => 'Armas avançadas e conhecimento especializado.', 'limitations' => 'Desconfiança do conhecimento profano e burocracia.', 'image_path' => '/assets/fotos/Adeptus Mechanicus.jpg', 'status' => 'available'],
            ['id' => 5, 'name' => 'Adeptus Custodes', 'category' => 'Imperium da Humanidade', 'description' => 'Guarda pessoal de elite do Imperador.', 'history' => 'Criados exclusivamente para custodiar o trono do Imperador.', 'ideology' => 'Proteção absoluta do legado imperial.', 'abilities' => '', 'specialties' => 'Guarda de elite e combate individual.', 'equipment' => 'Armadura dourada e armas Custodes.', 'strengths' => 'Excelência extrema em combate.', 'limitations' => 'Efetivo extremamente limitado.', 'image_path' => '/assets/fotos/Adeptus Custodes.jpg', 'status' => 'restricted'],
            ['id' => 6, 'name' => 'Inquisição', 'category' => 'Imperium da Humanidade', 'description' => 'Instituição responsável por erradicar ameaças à humanidade.', 'history' => 'Fundada após a heresia de Horus.', 'ideology' => 'Cidadãos devem servir ou morrer pelo Imperador.', 'abilities' => '', 'specialties' => 'Investigação, combate e operações clandestinas.', 'equipment' => 'Armas infernais, agenciadores e agentes especiais.', 'strengths' => 'Autoridade ampla e recursos secretos.', 'limitations' => 'Schismas internas e extrema discrição.', 'image_path' => '/assets/fotos/Inquisitor.webp', 'status' => 'available'],
            ['id' => 7, 'name' => 'Officio Assassinorum', 'category' => 'Imperium da Humanidade', 'description' => 'Agência secreta que emprega assassinos especializados.', 'history' => 'Instituição antiga formada pelos cultos assassinatos imperiais.', 'ideology' => 'Execução discreta de ameaças estratégicas.', 'abilities' => '', 'specialties' => 'Infiltração e eliminação de alvos.', 'equipment' => 'Veneno, armamentos polimórficos e camuflagem.', 'strengths' => 'Precisão e segredo.', 'limitations' => 'Pouca força perante ameaças generalizadas.', 'image_path' => '/assets/fotos/Officio Assassinorum.jpg', 'status' => 'restricted'],
            ['id' => 8, 'name' => 'Imperial Knights', 'category' => 'Imperium da Humanidade', 'description' => 'Senhores nobres que pilotam enormes máquinas de guerra.', 'history' => 'Linhas antigas de nobres forjadas antes da Grande Cruzada.', 'ideology' => 'Honra dinástica e serviço ao Imperium.', 'abilities' => '', 'specialties' => 'Combate mecânico pesado.', 'equipment' => 'Cavaleiros armamentados e escudos iônicos.', 'strengths' => 'Poder de fogo e blindagem.', 'limitations' => 'Logística dependente e grande assinatura bélica.', 'image_path' => '/assets/fotos/Imperial Knights.webp', 'status' => 'available'],
            ['id' => 11, 'name' => 'Thousand Sons', 'category' => 'Forças do Caos', 'description' => 'Guerreiros de feiticeiros marcados pela traição de Prospero.', 'history' => 'Legião devastada pelo destino da Rubrica.', 'ideology' => 'Transmutação, conhecimento e destino.', 'abilities' => '', 'specialties' => 'Poder psíquico e manipulação arcana.', 'equipment' => 'Armaduras rubricas e poderes warp.', 'strengths' => 'Magia e conhecimento antigo.', 'limitations' => 'Instabilidade psíquica e fragmentação.', 'image_path' => '/assets/fotos/Thousand Sons.jpg', 'status' => 'available'],
        ];
    }
}
