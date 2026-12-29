# Imperial Archives

Sistema web em MVC para gerenciar campanhas de RPG ambientadas em Warhammer 40.000.

## Requisitos

- Windows com XAMPP
- PHP 8.2 ou superior
- Apache com mod_rewrite
- MySQL 8 ou MariaDB compatível
- Extensões PHP: PDO_MySQL, mbstring e fileinfo

## Instalação no XAMPP

1. Coloque a pasta do projeto em `C:\xampp\htdocs\IMPERIAL ARCHIVES`.
2. Inicie Apache e MySQL pelo painel do XAMPP.
3. Crie o banco e carregue os dados iniciais:

```powershell
& "C:\xampp\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4 < "C:\xampp\htdocs\IMPERIAL ARCHIVES\database\schema.sql"
& "C:\xampp\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4 < "C:\xampp\htdocs\IMPERIAL ARCHIVES\database\seed.sql"
```

4. Acesse `http://localhost/IMPERIAL%20ARCHIVES/`.

Para atualizar uma instalação existente, faça backup do banco e aplique `database/migrations/2026_12_11_command_center.sql`, `database/migrations/2026_12_11_player_character_limit.sql`, `database/migrations/2026_12_11_character_vitals.sql`, `database/migrations/2026_12_11_campaign_secret_messages.sql`, `database/migrations/2026_12_12_character_status_expansion.sql` e `database/migrations/2026_12_29_security_and_indexes.sql`, nessa ordem. A migração de limite de fichas exige que não haja jogadores com fichas duplicadas na mesma campanha.
Para aceitar anexos de até 10 MB, configure `upload_max_filesize=10M` e `post_max_size=12M` no `php.ini` usado pelo Apache e reinicie o serviço.

## Configuração

O arquivo `config/database.php` aceita as variáveis de ambiente `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASSWORD`. Os padrões são adequados ao XAMPP local:

- Host: `127.0.0.1`
- Porta: `3306`
- Banco: `imperial_archives`
- Usuário: `root`
- Senha: vazia

## Publicação no InfinityFree

1. Crie o banco MySQL pelo painel da hospedagem e registre o nome do banco, usuário, senha e host exibidos pelo painel.
2. Envie o conteúdo da raiz do projeto para `htdocs/`, incluindo `index.php`, `.htaccess`, `app/`, `assets/`, `config/`, `database/` e `routes/`.
3. Não envie `tests/`.
4. No phpMyAdmin da hospedagem, selecione primeiro o banco criado no painel e importe `database/schema.sql` e depois `database/seed.sql`. Não importe o banco como `imperial_archives`; os arquivos usam automaticamente o banco selecionado no phpMyAdmin.
5. Ajuste `config/database.php` com os dados reais do banco, ou configure as variáveis `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASSWORD` no ambiente da hospedagem.
   Para guardar os dados fora do controle de versão, copie `config/database.local.example.php` para `config/database.local.php` no servidor e preencha os valores reais. Esse arquivo é rejeitado pelo `.htaccess` em `/config/` e não deve ser enviado como configuração pública.
6. Confirme que o domínio principal aponta para `htdocs/`.
7. Acesse a página principal e depois o login com as credenciais iniciais do seed.
8. Altere a senha do administrador imediatamente após a publicação.

No InfinityFree, o PHP pode usar `sql205.infinityfree.com` como host MySQL. Os arquivos não devem ser enviados dentro de uma pasta `public/`; esta versão usa `index.php` e `assets/` diretamente na raiz.

## Primeiro administrador

O seed cria:

- E-mail: `admin@imperial.local`
- Senha inicial do seed: `ChangeMe-Admin1!`

Essas credenciais só valem se a conta ainda estiver com a senha do seed. Altere a senha após o primeiro login. Visitantes podem criar uma conta de jogador pela tela de login; uma conta pública nunca pode escolher o perfil de mestre. Mestres podem criar jogadores para suas mesas, mas somente administradores podem criar contas de mestre.

## Estrutura

- `app/Controllers`: controladores
- `app/Core`: núcleo MVC, sessão, autorização e segurança
- `app/Models`: acesso a dados com PDO
- `app/Services`: regras de negócio
- `app/Views`: templates
- `config`: configuração
- `database`: SQL de criação e dados iniciais
- `assets`: arquivos públicos, incluindo CSS, JavaScript e uploads
- `routes`: registro centralizado das rotas
- `tests`: testes de funcionalidades

## Recursos da fase atual

- Estrutura MVC segura
- Autenticação com senha criptografada e sessão regenerada
- CSRF em formulários
- Perfis administrador, mestre e jogador
- Imperial Command Center com seleção/criação de mesas e indicadores por campanha
- Gerenciamento por campanha de personagens e aprovação, missões com participantes e NPCs, inventário, NPCs, registros, sessões, segredos, jogadores, convites e configurações
- Verificação de papel e propriedade da campanha nos controladores, sem depender de itens ocultos na interface
- Cadastro de usuários com e-mail globalmente único; jogadores são vinculados à mesa atual e somente administradores podem criar contas de mestre
- Entrada do jogador na campanha por ficha obrigatória e única; fichas reprovadas podem ser corrigidas e reenviadas, e rolagens ficam liberadas enquanto aguardam aprovação
- Classe/função da ficha escolhida em uma lista específica da facção, validada também no servidor; os arquétipos são adaptações de jogo inspiradas nas descrições oficiais de [Warhammer 40,000](https://warhammer40000.com/the-armies/)
- Vida, Vigor, Sanidade, Fé, Fúria, atributos principais, status secundários, ferimentos críticos e histórico de alterações gerenciados pelo mestre e exibidos na ficha do jogador
- Convites de uso único com validade de sete dias
- Rolagens associadas à campanha, com histórico e visibilidade pública, privada ou exclusiva do mestre (e rolagens globais isoladas das campanhas)
- Anexos de registros armazenados fora da pasta pública; downloads passam por autorização da campanha. Formatos aceitos: PDF, JPG, PNG, WEBP e TXT, até 10 MB
- Enciclopédia pública de facções baseada no catálogo estático (`StaticFactionCatalog`)
- Adeptus Custodes e Officio Assassinorum registrados como facções restritas
- Rolagens D4, D6, D8, D10, D12, D20 e D100 calculadas no servidor (suporta de `1` a `100` dados; `adv`/`dis` exigem exatamente `2` dados)
- Histórico persistido de rolagens

## Testes

Execute a verificação sintática:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
```

Testes de integração do painel (com MySQL local configurado):

```powershell
php tests\CampaignDashboardTest.php
php tests\AdminDashboardViewTest.php
php tests\AdminModuleViewsTest.php
php tests\CampaignCharacterLimitTest.php
php tests\CampaignVitalTest.php
php tests\CampaignSecretMessageTest.php
php tests\FactionRoleCatalogTest.php
php tests\FactionRoleValidationTest.php
php tests\CampaignDiceRollTest.php
php tests\CampaignInventoryTest.php
php tests\CampaignMemberTest.php
php tests\CampaignMissionRelationsTest.php
php tests\RouterBasePathTest.php
php tests\SecurityFixesTest.php
php tests\UserAccountTest.php
php tests\DiceExpressionTest.php
```

Teste manual:

1. Abra a Home e confirme as facções carregadas do catálogo estático.
2. Entre com o administrador inicial.
3. Cadastre um jogador pelo painel.
4. Abra uma facção e confirme os dados detalhados.
5. Execute `2d6+3`, `1d20`, `2d20 adv` e `2d20 dis`.
6. Confirme que o histórico aparece e que rolagens privadas não são exibidas a jogadores.
7. Cadastre uma missão com personagem aprovado e NPC; confirme os vínculos após salvar e editar.
8. Anexe um PDF a um registro; confirme que o download só funciona para um mestre da campanha.
9. Em Arquivos secretos, envie uma mensagem para um jogador e confirme que ela aparece somente na mesa desse jogador.
