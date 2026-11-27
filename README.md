# TechOS — Sistema de Gestão de Ordens de Serviço

Projeto desenvolvido na Unidade Curricular de Desenvolvimento de Sistemas (SENAI PE — Unidade Belo Jardim).

## Objetivo
Construir e publicar um sistema web completo de gestão de ordens de serviço, abrangendo concepção, arquitetura, POO/MVC, frontend responsivo, API RESTful, segurança e banco de dados MySQL.

## Arquitetura do Sistema (3 Camadas)
- **Camada de Apresentação (Frontend):** Interface web responsiva desenvolvida com HTML5, CSS3 e JavaScript, responsável pela interação com o utilizador e envio de requisições assíncronas (`fetch`).
- **Camada de Aplicação (Backend / API):** Servidor desenvolvido em PHP (XAMPP) ou Node.js que processa as regras de negócio, valida dados, controla autenticação (JWT) e expõe endpoints RESTful em JSON.
- **Camada de Dados (Banco de Dados):** Persistência relacional em MySQL, armazenando utilizadores, clientes, equipamentos e ordens de serviço com integridade referencial. 