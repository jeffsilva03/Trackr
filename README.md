# TRACKR — Sistema de Rastreamento de Encomendas

<div align="center">

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![Status](https://img.shields.io/badge/Status-Conclu%C3%ADdo-brightgreen?style=for-the-badge)

**Sistema completo de rastreamento de encomendas com painel administrativo, atualização de etapas em tempo real e página pública de consulta.**

</div>

---

## Sobre o projeto

Este projeto nasceu de uma experiência frustrante com a página de rastreio de um marketplace: informações desatualizadas, interface confusa e nenhum histórico claro de onde o pedido estava. A ideia foi simples — construir do zero um sistema que entregasse o oposto disso.

O TRACKR é uma solução completa para empresas que precisam oferecer rastreamento de encomendas aos seus clientes de forma transparente e profissional. O cliente final consulta o pedido pelo CPF ou código de rastreio e acompanha cada etapa em tempo real. Do lado administrativo, a equipe cadastra pedidos, gerencia clientes e avança as etapas conforme a entrega progride — tudo com controle de perfis de acesso e histórico completo de atualizações.

O design foi tratado como parte central do projeto, não como detalhe. A interface pública usa GSAP para animações de entrada, cursor customizado, grain overlay e uma identidade visual forte em preto com acento lima elétrico. O painel administrativo segue o mesmo sistema visual com sidebar fixa, cards de estatísticas animados e feedback visual em todas as interações.

## Objetivos da entrega

- Construir um sistema funcional de ponta a ponta, do banco de dados à interface do usuário final.
- Oferecer consulta pública por **CPF** ou **código de rastreio**, sem necessidade de cadastro.
- Criar um **painel administrativo** com autenticação, controle de perfis e histórico de etapas.
- Gerar códigos de rastreio automaticamente ou permitir entrada manual.
- Entregar um banco de dados **otimizado com chaves primárias, estrangeiras e índices**.
- Produzir uma interface com **design de alto nível**, utilizando GSAP e animações performáticas.
- Manter o projeto em **PHP puro e MySQL**, sem frameworks ou dependências de build.

## Funcionalidades

| Área | Funcionalidade |
|---|---|
| **Página pública** | Busca por CPF ou código de rastreio |
| **Página pública** | Linha do tempo animada com todas as etapas |
| **Página pública** | Histórico detalhado com data e hora de cada atualização |
| **Página pública** | Suporte a múltiplos pedidos por CPF |
| **Painel admin** | Login seguro com sessão e controle de expiração |
| **Painel admin** | Dashboard com estatísticas e distribuição por etapa |
| **Painel admin** | Cadastro de pedidos com geração automática de código |
| **Painel admin** | Atualização de etapas com mensagem opcional para o histórico |
| **Painel admin** | Gerenciamento de clientes e usuários |
| **Painel admin** | Controle de perfis: admin, operador e visualizador |

## Etapas de rastreio

O sistema possui 5 etapas fixas e sequenciais que guiam o cliente durante todo o processo:

```
1. Recebemos seu pedido
2. O pedido já está conosco
3. Em trânsito para sua área
4. Saiu para entrega
5. Entregue
```

## Tecnologias

- **PHP 8+** — lógica de servidor, autenticação, API e CRUD
- **MySQL 8+** — banco relacional com FK, índices e view materializada
- **PDO** — camada de acesso ao banco com prepared statements
- **HTML5 / CSS3** — interface semântica e responsiva
- **JavaScript vanilla** — interações, máscaras de input e consumo da API
- **GSAP 3** — animações de entrada, ScrollTrigger e contadores
- **Google Fonts** — Bebas Neue + DM Sans + DM Mono

Nenhum framework PHP, nenhum bundler, nenhum npm. Sobe em qualquer hospedagem compartilhada.

## Estrutura do projeto

```
trackr/
├── index.html                  # Página pública de rastreio
├── README.md
├── api/
│   └── rastrear.php            # API JSON consumida pela página pública
├── sql/
│   └── banco.sql               # Schema completo do banco de dados
└── admin/
    ├── login.php
    ├── logout.php
    ├── dashboard.php
    ├── pedidos.php              # CRUD + atualização de etapas
    ├── clientes.php
    ├── usuarios.php             # Gerenciamento de usuários (somente admin)
    └── includes/
        ├── config.php           # Configurações do banco e da aplicação
        ├── db.php               # Conexão PDO singleton
        ├── auth.php             # Login, sessões, permissões e helpers
        ├── header.php           # Sidebar + cabeçalho HTML compartilhado
        └── footer.php           # Rodapé HTML + scripts
```

## Como usar

### Pré-requisitos

- PHP 8.0 ou superior
- MySQL 8.0+ ou MariaDB 10.4+
- Extensões PDO e PDO_MySQL habilitadas
- Servidor local: XAMPP, WAMP ou similar

### Instalação

```bash
# Clone o repositório
git clone https://github.com/jeffsilva03/trackr.git

# Acesse a pasta
cd trackr
```

**1. Importe o banco de dados**

No phpMyAdmin ou via CLI:

```sql
SOURCE /caminho/para/trackr/sql/banco.sql;
```

**2. Configure a conexão**

Edite o arquivo `admin/includes/config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'rastreio_db');
define('DB_USER', 'seu_usuario');
define('DB_PASS', 'sua_senha');
```

**3. Suba no servidor**

Coloque a pasta `trackr/` dentro do `htdocs` (XAMPP) ou `www` (WAMP) e acesse:

```
Página pública:  http://localhost/trackr/
Painel admin:    http://localhost/trackr/admin/login.php
```

### Credenciais padrão

| Campo | Valor |
|---|---|
| E-mail | `admin@rastreio.com` |
| Senha | `Admin@123` |

> ⚠️ Altere a senha após o primeiro acesso em ambiente de produção.

## Banco de dados

O schema foi projetado com foco em integridade e performance:

| Tabela | Descrição |
|---|---|
| `perfis` | Perfis de acesso do sistema |
| `usuarios` | Contas do painel administrativo |
| `clientes` | Destinatários das encomendas |
| `etapas_padrao` | 5 etapas fixas do ciclo de entrega |
| `pedidos` | Encomendas cadastradas |
| `historico_etapas` | Audit trail completo de cada mudança de etapa |
| `sessoes` | Sessões ativas com controle de expiração |

Todas as relações entre tabelas são garantidas por **chaves estrangeiras**. Um `EVENT` agendado remove sessões expiradas automaticamente a cada hora. Uma `VIEW` (`v_pedidos_resumo`) simplifica as listagens sem joins manuais repetidos.

## Perfis de acesso

| Perfil | Permissões |
|---|---|
| `admin` | Acesso total: pedidos, clientes, usuários e exclusões |
| `operador` | Cadastrar pedidos e atualizar etapas |
| `visualizador` | Apenas consultar pedidos e clientes |

## Destaques técnicos

**Segurança** — senhas armazenadas com `password_hash()` (bcrypt, custo 12), prepared statements em todas as queries, sessões com regeneração de ID no login e cookies `httponly` + `samesite`.

**API pública** — endpoint REST em JSON que aceita busca por CPF ou código de rastreio, retornando pedidos com histórico completo. Pronta para ser consumida por apps mobile ou outros frontends.

**Banco otimizado** — índices nas colunas de busca frequente, chaves estrangeiras com `ON UPDATE CASCADE`, view para listagens e event scheduler para limpeza automática.

**Design system** — paleta, tipografia e espaçamentos definidos em variáveis CSS. GSAP com ScrollTrigger para animações de scroll, contadores animados no dashboard e transições de estado nos formulários.

**Zero dependências de build** — sem Composer, sem Node.js, sem npm. Abre direto no servidor PHP.

## Licença

Este projeto é de uso livre para fins educacionais e comerciais. Ao adaptar para projetos de clientes, recomenda-se revisar as configurações de segurança do `config.php` e desativar a exibição de erros em produção.

---

<div align="center">

Desenvolvido como solução para rastreamento de encomendas de ponta a ponta.

</div>