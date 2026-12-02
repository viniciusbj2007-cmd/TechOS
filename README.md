# TechOS — Sistema de Gestão de Ordens de Serviço

Projeto desenvolvido na Unidade Curricular de Desenvolvimento de Sistemas (SENAI PE — Unidade Belo Jardim).

## Objetivo
Construir e publicar um sistema web completo de gestão de ordens de serviço, abrangendo conceção, arquitetura, regras de negócio, interface web, persistência relacional em MySQL e organização do repositório no GitHub.

## Arquitetura do Sistema
- **Camada de Apresentação (Frontend):** Interface web em HTML5, CSS3 e PHP, com tema escuro e navegação modular por separadores (**Ordens de Serviço**, **Nova OS**, **Clientes** e **Equipamentos**), cartões de resumo e filtros de pesquisa e estado.
- **Camada de Aplicação (Backend):** Lógica em PHP integrada ao MySQL via PDO, com autenticação de sessão (`auth.php`, `login.php`), gestão de clientes (`clientes.php`), equipamentos (`equipamentos.php`) e ordens de serviço (`ordens_servico.php`) com registo de histórico em transação.
- **Camada de Dados (Banco de Dados):** Base relacional `techos` em MySQL (`InnoDB`, `utf8mb4_unicode_ci`) estruturada em `database/schema.sql` com as tabelas `usuarios`, `clientes`, `equipamentos`, `ordens_servico` e `historico_os`.

## Funcionalidades Implementadas
- **Ordens de Serviço (`?aba=os`):** Visualização de totais por estado, filtro por texto (OS, cliente ou modelo) e estado, listagem das ordens registadas e gestão/histórico de cada ordem com atualização de estado, diagnóstico, solução, valor e observação em transação.
- **Nova OS (`?aba=nova-os`):** Abertura de novas ordens de serviço vinculadas a cliente e equipamento.
- **Clientes (`?aba=clientes`):** Cadastro e consulta de clientes.
- **Equipamentos (`?aba=equipamentos`):** Cadastro e consulta de equipamentos.

## Estrutura de Pastas
- `app/` — Regras e operações de autenticação, clientes, equipamentos e ordens de serviço (`auth.php`, `clientes.php`, `equipamentos.php`, `ordens_servico.php`).
- `config/` — Configuração de ligação à base de dados (`database.php`).
- `database/` — Script relacional da base de dados (`schema.sql`).
- `docs/` — Documentação de apoio (`arquitetura-rascunho.md`, `casos-de-uso.md`, `dicionario-dados.md`, `RF.md`, `RNF.md`).
- `public/` — Pontos de entrada web (`index.php`, `login.php`).

## Como Executar Localmente (XAMPP)
1. Coloca o projeto em `C:\xampp\htdocs\TechOS`.
2. Inicia os serviços **Apache** e **MySQL** no painel do XAMPP.
3. Executa o script `database/schema.sql` no MySQL para criar a base de dados `techos` e as respetivas tabelas.
4. Acede à aplicação pelo navegador em `http://localhost/TechOS/public/login.php` (ou `http://localhost/TechOS/public/index.php`).