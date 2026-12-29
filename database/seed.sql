INSERT INTO roles (id, name, description) VALUES
    (1, 'admin', 'Administrador e mestre da campanha'),
    (2, 'mestre', 'Mestre da campanha'),
    (3, 'player', 'Jogador')
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO users (name, email, password_hash, role_id)
VALUES (
    'Mestre Administrador',
    'admin@imperial.local',
    '$2y$10$C5OfRl15pvtb/iROdMKU8.bIRxemwRaw18NkhbCVOBZgcBf6Tc6fy',
    1
)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    password_hash = VALUES(password_hash),
    role_id = VALUES(role_id);

INSERT INTO factions (name, category, description, history, ideology, specialties, equipment, strengths, limitations, image_path, status) VALUES
('Adeptus Astartes', 'Imperium da Humanidade', 'Guardiões sobre-humanos das linhagens leais do Imperium.', 'Criados pelo Imperador e transformados pela Grande Cruzada.', 'Dever absoluto, honra e proteção da Humanidade.', 'Combate corpo a corpo e guerra orbital.', 'Armaduras servoassistidas, bolter e armamentos relíquias.', 'Resistência e poderio individual.', 'Força limitada por escassez de efetivo.', '/assets/fotos/Adeptus Astartes.webp', 'available'),
('Astra Militarum', 'Imperium da Humanidade', 'A vasta força militar convencional do Imperium.', 'Recrutada entre incontáveis mundos imperiais.', 'Sacrifício coletivo em defesa da humanidade.', 'Armas combinadas, infantaria e blindados.', 'Lasgun, chimera e equipamento militar padrão.', 'Massas de tropas e fogo concentrado.', 'Dependência de logística e moral variável.', '/assets/fotos/Astra Militarum.webp', 'available'),
('Adepta Sororitas', 'Imperium da Humanidade', 'Ordens religiosas de guerreiras do culto Imperial.', 'Formadas a partir da Santa Sé da Igreja Eclesiárquica.', 'Fé extrema no Imperador e erradicação da heresia.', 'Combate contra forças do Caos e guerra santa.', 'Flamers, armas eclesiásticas e armaduras de batalha.', 'Determinação e sinergia religiosa.', 'Exposição a fanatismo e conflitos internos.', '/assets/fotos/Adepta Sororitas.jpg', 'available'),
('Adeptus Mechanicus', 'Imperium da Humanidade', 'Culto da máquina responsável pela tecnologia do Imperium.', 'Originário de Marte e dos ofícios tecnológicos antigos.', 'Preservação do conhecimento e veneração da máquina.', 'Tecnologia, forja e robótica.', 'Exoesqueleto, armas arcano-tecnológicas e servoskulls.', 'Armas avançadas e conhecimento especializado.', 'Desconfiança do conhecimento profano e burocracia.', '/assets/fotos/Adeptus Mechanicus.jpg', 'available'),
('Adeptus Custodes', 'Imperium da Humanidade', 'Guarda pessoal de elite do Imperador.', 'Criados exclusivamente para custodiar o trono do Imperador.', 'Proteção absoluta do legado imperial.', 'Guarda de elite e combate individual.', 'Armadura dourada e armas Custodes.', 'Excelência extrema em combate.', 'Efetivo extremamente limitado.', '/assets/fotos/Adeptus Custodes.jpg', 'restricted'),
('Inquisição', 'Imperium da Humanidade', 'Instituição responsável por erradicar ameaças à humanidade.', 'Fundada após a heresia de Horus.', 'Cidadãos devem servir ou morrer pelo Imperador.', 'Investigação, combate e operações clandestinas.', 'Armas infernais, agenciadores e agentes especiais.', 'Autoridade ampla e recursos secretos.', 'Schismas internas e extrema discrição.', '/assets/fotos/Inquisitor.webp', 'available'),
('Officio Assassinorum', 'Imperium da Humanidade', 'Agência secreta que emprega assassinos especializados.', 'Instituição antiga formada pelos cultos assassinatos imperiais.', 'Execução discreta de ameaças estratégicas.', 'Infiltração e eliminação de alvos.', 'Veneno, armamentos polimórficos e camuflagem.', 'Precisão e segredo.', 'Pouca força perante ameaças generalizadas.', '/assets/fotos/Officio Assassinorum.jpg', 'restricted'),
('Imperial Knights', 'Imperium da Humanidade', 'Senhores nobres que pilota enormes máquinas de guerra.', 'Linhas antigas de nobres forjadas antes da Grande Cruzada.', 'Honra dinástica e serviço ao Imperium.', 'Combate mecânico pesado.', 'Cavaleiros armamentados e escudos ionicos.', 'Poder de fogo e blindagem.', 'Logística dependente e grande assinatura bélica.', '/assets/fotos/Imperial Knights.webp', 'available'),
('Thousand Sons', 'Forças do Caos', 'Guerreiros de feiticeiros marcados pela traição de Prospero.', 'Legião devastada pelo destino da Rubrica.', 'Transmutação, conhecimento e destino.', 'Poder psíquico e manipulação arcana.', 'Armaduras rubricas e poderes warp.', 'Magia e conhecimento antigo.', 'Instabilidade psíquica e fragmentação.', '/assets/fotos/Thousand Sons.jpg', 'available');
