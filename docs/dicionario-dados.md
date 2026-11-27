# Dicionário de Dados — TechOS (MySQL)

## 1. Tabela `usuarios`
Armazena os utilizadores que acedem ao sistema (administradores, atendentes e técnicos).

| Coluna | Tipo | Restrições | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PK, AUTO_INCREMENT` | Identificador único do utilizador |
| `nome` | `VARCHAR(120)` | `NOT NULL` | Nome completo |
| `email` | `VARCHAR(150)` | `NOT NULL, UNIQUE` | E-mail de login |
| `senha_hash` | `VARCHAR(255)` | `NOT NULL` | Palavra-passe cifrada (`bcrypt` / `password_hash`) |
| `perfil` | `ENUM('admin','atendente','tecnico')` | `NOT NULL, DEFAULT 'tecnico'` | Nível de acesso no sistema |
| `ativo` | `TINYINT(1)` | `NOT NULL, DEFAULT 1` | Indica se o utilizador está ativo |
| `criado_em` | `DATETIME` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Data/hora de registo |

## 2. Tabela `clientes`
Armazena os clientes proprietários dos equipamentos.

| Coluna | Tipo | Restrições | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PK, AUTO_INCREMENT` | Identificador único do cliente |
| `nome` | `VARCHAR(150)` | `NOT NULL` | Nome completo ou razão social |
| `documento` | `VARCHAR(20)` | `NOT NULL, UNIQUE` | CPF ou CNPJ |
| `telefone` | `VARCHAR(20)` | `NOT NULL` | Telefone ou WhatsApp de contacto |
| `email` | `VARCHAR(150)` | `NULL` | E-mail opcional do cliente |
| `endereco` | `VARCHAR(255)` | `NULL` | Endereço completo |
| `criado_em` | `DATETIME` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Data/hora de registo |

## 3. Tabela `equipamentos`
Armazena os aparelhos vinculados a cada cliente.

| Coluna | Tipo | Restrições | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PK, AUTO_INCREMENT` | Identificador único do equipamento |
| `cliente_id` | `INT` | `FK -> clientes(id), NOT NULL` | Cliente proprietário |
| `tipo` | `VARCHAR(60)` | `NOT NULL` | Categoria (ex.: Notebook, Desktop, Impressora) |
| `marca` | `VARCHAR(60)` | `NOT NULL` | Fabricante |
| `modelo` | `VARCHAR(80)` | `NOT NULL` | Modelo do aparelho |
| `numero_serie` | `VARCHAR(80)` | `NULL` | Número de série ou património |

## 4. Tabela `ordens_servico`
Registo central das Ordens de Serviço abertas e acompanhadas pela equipa técnica.

| Coluna | Tipo | Restrições | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PK, AUTO_INCREMENT` | Número único da OS |
| `cliente_id` | `INT` | `FK -> clientes(id), NOT NULL` | Cliente solicitante |
| `equipamento_id` | `INT` | `FK -> equipamentos(id), NOT NULL` | Equipamento em manutenção |
| `tecnico_id` | `INT` | `FK -> usuarios(id), NULL` | Técnico responsável pelo atendimento |
| `defeito_relatado` | `TEXT` | `NOT NULL` | Descrição do problema informado na abertura |
| `diagnostico` | `TEXT` | `NULL` | Parecer técnico após análise |
| `solucao` | `TEXT` | `NULL` | Serviço/peças aplicados na conclusão |
| `prioridade` | `ENUM('baixa','media','alta','urgente')` | `NOT NULL, DEFAULT 'media'` | Prioridade de atendimento |
| `status` | `ENUM('Aberta','Em analise','Aguardando peca','Em execucao','Concluida','Cancelada')` | `NOT NULL, DEFAULT 'Aberta'` | Estado atual da OS |
| `valor_total` | `DECIMAL(10,2)` | `NOT NULL, DEFAULT 0.00` | Valor final do serviço |
| `aberta_em` | `DATETIME` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Data/hora de abertura |
| `concluida_em` | `DATETIME` | `NULL` | Data/hora de encerramento |

## 5. Tabela `historico_os`
Auditoria de mudanças de estado e observações de cada Ordem de Serviço.

| Coluna | Tipo | Restrições | Descrição |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PK, AUTO_INCREMENT` | Identificador do evento de histórico |
| `os_id` | `INT` | `FK -> ordens_servico(id), NOT NULL` | Ordem de Serviço relacionada |
| `usuario_id` | `INT` | `FK -> usuarios(id), NOT NULL` | Utilizador que registou a alteração |
| `status_anterior` | `VARCHAR(30)` | `NULL` | Estado antes da alteração |
| `status_novo` | `VARCHAR(30)` | `NOT NULL` | Novo estado aplicado |
| `observacao` | `TEXT` | `NULL` | Nota técnica ou motivo da mudança |
| `registrado_em` | `DATETIME` | `NOT NULL, DEFAULT CURRENT_TIMESTAMP` | Data/hora do evento | 