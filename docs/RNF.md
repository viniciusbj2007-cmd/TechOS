# Requisitos Não Funcionais (RNF) — TechOS
*Baseado na norma ISO/IEC 25010*

1. **RNF01 (Desempenho - Tempo de Resposta):** Endpoints críticos da API (`/api/os`, `/api/login`) devem responder em até **200ms** sob carga normal de uso.
2. **RNF02 (Desempenho - Consulta em Banco):** Consultas filtradas na listagem de Ordens de Serviço devem retornar em até **150ms** com uso de índices no MySQL.
3. **RNF03 (Segurança - Criptografia de Senhas):** Todas as senhas de usuários devem ser armazenadas exclusivamente com hash seguro (`bcrypt` ou `password_hash`, custo >= 10), nunca em texto plano.
4. **RNF04 (Segurança - Autenticação e Sessão):** Rotas privadas da API devem exigir token **JWT (Bearer)** válido com expiração máxima de **8 horas**.
5. **RNF05 (Segurança - Proteção contra SQL Injection):** 100% das consultas ao banco de dados devem utilizar *Prepared Statements* com parâmetros vinculados.
6. **RNF06 (Usabilidade e Acessibilidade - WCAG 2.1):** Interfaces web devem atingir pontuação **>= 85** na auditoria Google Lighthouse, garantindo contraste mínimo de **4.5:1** e navegação completa via teclado.
7. **RNF07 (Responsividade):** Todas as telas do sistema devem adaptar-se sem rolagem horizontal entre resoluções de **375px** (mobile) e **1920px** (desktop).
8. **RNF08 (Manutenibilidade e Arquitetura):** O código-fonte deve seguir o padrão **MVC** (`src/models`, `src/views`, `src/controllers`) com cobertura mínima de testes automatizados nas rotas principais.