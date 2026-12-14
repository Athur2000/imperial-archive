# ⚔️ IMPERIAL ARCHIVES
### Campaign Management System — Warhammer 40,000 RPG

<p align="center">
  **THE EMPEROR PROTECTS.**
</p>

<p align="center">
  Uma plataforma independente para gerenciamento, organização e execução de campanhas de RPG de mesa ambientadas no universo de Warhammer 40,000.
</p>

---

## 🛡️ Sobre o Projeto

O **Imperial Archives** é um sistema web desenvolvido para auxiliar Mestres e Jogadores na administração de campanhas de RPG de mesa inspiradas no universo de Warhammer 40,000.

A plataforma centraliza ferramentas essenciais para a experiência de jogo, permitindo administrar personagens, facções, missões, inventários, sessões, registros, segredos e rolagens de dados em um único ambiente.

O projeto busca oferecer uma experiência organizada, segura e flexível, respeitando a autonomia do Mestre na configuração das regras e no gerenciamento de sua campanha.

## 🎯 Objetivos

- Centralizar o gerenciamento de campanhas de RPG.
- Facilitar a comunicação e a organização entre Mestres e Jogadores.
- Automatizar mecânicas de jogo, como rolagens, Vida e Vigor.
- Oferecer ferramentas administrativas para controle das campanhas.
- Proporcionar uma experiência imersiva inspirada no universo de Warhammer 40,000.

---

## ⚙️ Funcionalidades

### 🏛️ Imperial Command Center

Painel central de gerenciamento que permite:

- Selecionar campanhas existentes.
- Criar novas mesas.
- Visualizar indicadores e informações por campanha.
- Acessar os módulos administrativos de cada mesa.

### 👥 Sistema de usuários e permissões

A plataforma possui três níveis de acesso:

| Perfil | Responsabilidade |
|---|---|
| Administrador | Gerenciamento global do sistema, usuários e facções. |
| Mestre | Administração de campanhas, personagens e jogadores. |
| Jogador | Participação nas campanhas e gerenciamento do próprio personagem. |

Recursos de segurança e controle:

- Autenticação com senhas criptograficamente protegidas.
- Regeneração de sessão após autenticação.
- Proteção CSRF em formulários.
- Verificação de permissões diretamente nos controladores.
- Validação de propriedade da campanha.
- Controle de acesso independente dos elementos visuais da interface.

### 📜 Gerenciamento de campanhas

Cada campanha possui seus próprios recursos e informações:

- Personagens e aprovação de fichas.
- Missões e participantes.
- NPCs.
- Inventários.
- Registros e documentos.
- Sessões.
- Segredos.
- Jogadores.
- Convites.
- Configurações individuais.

Os dados são associados à respectiva campanha, respeitando as permissões de acesso.

### 📝 Sistema de personagens

- Entrada na campanha mediante criação obrigatória de ficha.
- Uma ficha por jogador em cada campanha.
- Aprovação ou reprovação pelo Mestre.
- Possibilidade de corrigir e reenviar fichas reprovadas.
- Rolagens liberadas enquanto a ficha
