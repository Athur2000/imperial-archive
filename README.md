# ⚔️ Imperial Archives

<p align="center">
  <strong>Uma plataforma para gerenciamento de campanhas de RPG ambientadas no universo de Warhammer 40,000.</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-Backend-777BB4?logo=php&logoColor=white" />
  <img src="https://img.shields.io/badge/MySQL-Database-4479A1?logo=mysql&logoColor=white" />
  <img src="https://img.shields.io/badge/Architecture-MVC-blue" />
  <img src="https://img.shields.io/badge/Status-In%20Development-orange" />
</p>

---

## 📜 Sobre o Projeto

**Imperial Archives** é uma aplicação web desenvolvida para centralizar e organizar campanhas de RPG de mesa, oferecendo ferramentas para Mestres e Jogadores administrarem suas experiências dentro do universo de Warhammer 40,000.

O projeto busca proporcionar um ambiente organizado, seguro e funcional, reunindo gerenciamento de campanhas, personagens, missões, inventários, registros e sistemas de rolagem de dados em uma única plataforma.

Inspirado na atmosfera e na complexidade do universo de Warhammer 40K, o Imperial Archives combina identidade visual temática com funcionalidades voltadas à organização e administração de campanhas.

## 🎯 Objetivos

- Centralizar o gerenciamento de campanhas de RPG.
- Facilitar a comunicação e organização entre Mestres e Jogadores.
- Oferecer ferramentas para administração de personagens e missões.
- Garantir controle de acesso e proteção das informações.
- Criar uma estrutura expansível para futuras funcionalidades.

## ⚙️ Funcionalidades

### 🏛️ Imperial Command Center
Painel central de gerenciamento, oferecendo acesso às principais funcionalidades e informações da plataforma.

### 🎲 Gerenciamento de Campanhas
- Criação e administração de mesas.
- Configuração de regras e parâmetros personalizados.
- Gerenciamento de jogadores e convites.
- Controle de privacidade e permissões.
- Administração de sessões e campanhas.

### 👤 Sistema de Personagens
- Criação e gerenciamento de fichas.
- Sistema de aprovação de personagens pelo Mestre.
- Possibilidade de correção e reenvio de fichas.
- Gerenciamento de atributos e características.
- Controle de Vida e Vigor configuráveis.

### ⚔️ Sistema de Missões
- Gerenciamento de missões.
- Cadastro de NPCs.
- Registro de acontecimentos.
- Organização de informações da campanha.

### 🎲 Sistema de Rolagem de Dados
- Suporte a dados de D4 até D100.
- Processamento das rolagens no servidor.
- Histórico de resultados.
- Controle de visibilidade das rolagens.
- Gerenciamento de rolagens pendentes.

### 📚 Administração da Campanha
- Gerenciamento de inventários.
- Registro de sessões.
- Administração de jogadores.
- Armazenamento de informações e segredos.
- Gerenciamento de facções e arquétipos.
- Enciclopédia de informações do universo.

## 🛡️ Segurança

A segurança é um dos pilares do desenvolvimento do Imperial Archives.

A aplicação utiliza mecanismos de proteção para reduzir riscos de acesso indevido e manipulação de informações.

Entre as medidas implementadas estão:

- **Arquitetura MVC:** separação de responsabilidades entre as camadas da aplicação.
- **Autenticação:** gerenciamento de sessões e armazenamento seguro de senhas por hash.
- **Proteção CSRF:** validação de tokens em operações protegidas.
- **Regeneração de sessão:** prevenção contra determinados ataques de fixação de sessão.
- **Controle de acesso:** autorização baseada em papéis de usuário.
- **Validação no servidor:** verificações de autorização independentes da interface.
- **Controle de propriedade:** restrição de acesso aos recursos conforme a participação e propriedade da campanha.
- **Proteção de arquivos:** gerenciamento de anexos com restrições de formato e tamanho.

O sistema trabalha com três níveis principais de acesso:

| Perfil | Responsabilidade |
|---|---|
| Administrador | Administração geral da plataforma. |
| Mestre | Gerenciamento de campanhas, jogadores e conteúdo das mesas. |
| Jogador | Participação nas campanhas e gerenciamento do próprio personagem. |

## 🏗️ Arquitetura e Tecnologias

O Imperial Archives utiliza uma arquitetura baseada no padrão **Model-View-Controller (MVC)**, buscando manter o código organizado, modular e de fácil manutenção.

### Tecnologias utilizadas

| Tecnologia | Aplicação |
|---|---|
| PHP | Lógica de negócio e backend. |
| MySQL | Persistência e gerenciamento de dados. |
| HTML5 | Estrutura das páginas. |
| CSS3 | Estilização e identidade visual. |
| JavaScript | Interatividade e funcionalidades dinâmicas. |

### Organização arquitetural

- **Models:** interação com o banco de dados e representação dos dados.
- **Views:** apresentação das informações e interface do usuário.
- **Controllers:** processamento das requisições e coordenação das operações.
- **Core:** componentes centrais e infraestrutura da aplicação.

## 📎 Gerenciamento de Arquivos

A plataforma oferece suporte ao armazenamento de anexos utilizados nas campanhas.

Formatos permitidos:

- PDF
- JPG
- PNG
- WEBP
- TXT

Limite de tamanho: **10 MB por arquivo**.

O acesso aos arquivos é controlado de acordo com as permissões dos usuários.

## 🚀 Desenvolvimento

O Imperial Archives encontra-se em desenvolvimento contínuo, com foco na expansão de funcionalidades, melhoria da experiência de utilização, manutenção da arquitetura e aprimoramento dos mecanismos de segurança.

Novas funcionalidades e correções são incorporadas progressivamente.

## 📌 Visão do Projeto

O objetivo do Imperial Archives é construir uma ferramenta completa de gerenciamento de RPG, combinando organização, flexibilidade e segurança em uma aplicação web.

Mais do que uma plataforma de campanhas, o projeto representa um exercício prático de desenvolvimento de software, arquitetura MVC, gerenciamento de banco de dados, autenticação e autorização, segurança de aplicações web e organização de sistemas.

---

<p align="center">
  <strong>IN THE NAME OF THE EMPEROR.</strong>
  <br>
  <em>Knowledge is power. Guard it well.</em>
</p>
