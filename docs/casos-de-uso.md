# Casos de Uso — TechOS

## UC01 — Autenticar Utilizador (RF01)
- **Ator Principal:** Utilizador (Atendente, Técnico ou Administrador)
- **Pré-condição:** Utilizador previamente registado no sistema.
- **Fluxo Principal:**
  1. Utilizador acede ao ecrã de login e introduz e-mail e palavra-passe.
  2. Sistema valida as credenciais e gera a sessão/token de acesso.
  3. Sistema redireciona para o painel correspondente ao perfil.
- **Fluxo Alternativo:** Se as credenciais forem inválidas, o sistema recusa o acesso e apresenta uma mensagem de erro genérica.

## UC02 — Registar Cliente e Equipamento (RF02 / RF03)
- **Ator Principal:** Atendente / Administrador
- **Pré-condição:** Utilizador autenticado com permissão para gerir cadastros.
- **Fluxo Principal:**
  1. Utilizador cadastra o cliente com dados obrigatórios (nome, contacto e documento).
  2. Utilizador regista o equipamento associado ao cliente (tipo, marca, modelo e identificação).
  3. Sistema guarda os registos na base de dados e confirma a operação.
- **Fluxo Alternativo:** Se faltarem campos obrigatórios ou houver duplicidade inválida, o sistema bloqueia a gravação e indica os campos a corrigir.

## UC03 — Abrir Ordem de Serviço (RF04)
- **Ator Principal:** Atendente / Técnico
- **Pré-condição:** Cliente e equipamento já registados no sistema.
- **Fluxo Principal:**
  1. Utilizador seleciona o cliente e o respetivo equipamento.
  2. Utilizador informa o defeito relatado, a prioridade e a data/hora de abertura.
  3. Sistema cria a Ordem de Serviço com estado inicial `Aberta` e gera um identificador único.
- **Fluxo Alternativo:** Se não houver equipamento associado ou dados obrigatórios estiverem vazios, o sistema solicita o preenchimento antes de concluir.

## UC04 — Atualizar Diagnóstico, Estado e Encerrar OS (RF05 / RF06)
- **Ator Principal:** Técnico
- **Pré-condição:** Ordem de Serviço existente e utilizador autenticado como técnico.
- **Fluxo Principal:**
  1. Técnico abre a Ordem de Serviço e regista o diagnóstico técnico e as alterações necessárias.
  2. Técnico atualiza o estado da OS (por exemplo, `Em análise`, `Em execução` ou `Concluída`).
  3. Sistema grava o histórico com data/hora e responsável pela alteração.
- **Fluxo Alternativo:** Se tentar avançar para um estado inválido ou encerrar sem registo obrigatório, o sistema impede a transição e avisa o utilizador.