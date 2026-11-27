# Requisitos Funcionais (RF) — TechOS

1. **RF01 — Autenticação de Usuário:** O sistema deve permitir que usuários cadastrados (técnico, atendente e administrador) realizem login com e-mail e senha e recebam sessão/token para acessar rotas protegidas.
   - *Critério de aceitação:* Credenciais válidas liberam acesso ao painel correspondente ao perfil; credenciais inválidas exibem mensagem de erro sem revelar qual campo falhou.

2. **RF02 — Gestão de Clientes:** O sistema deve permitir cadastrar, listar, editar e consultar clientes (nome, telefone/contato, documento e endereço).
   - *Critério de aceitação:* Campos obrigatórios validados no frontend e no backend; busca por nome ou documento retorna apenas registros correspondentes.

3. **RF03 — Gestão de Equipamentos:** O sistema deve permitir vincular equipamentos ao cliente (tipo, marca, modelo e número de série/identificação).
   - *Critério de aceitação:* Todo equipamento fica associado a um cliente existente e pode ser selecionado na abertura de uma Ordem de Serviço.

4. **RF04 — Abertura de Ordem de Serviço (OS):** O sistema deve permitir criar uma nova OS informando cliente, equipamento, defeito relatado, prioridade e data/hora de abertura.
   - *Critério de aceitação:* A OS é salva com status inicial `Aberta` e gera identificador único para acompanhamento.

5. **RF05 — Atualização de Status e Diagnóstico Técnico:** O sistema deve permitir que técnicos atualizem o diagnóstico, peças/serviços previstos e o status da OS (`Aberta`, `Em análise`, `Aguardando peça`, `Em execução`, `Concluída`, `Cancelada`).
   - *Critério de aceitação:* Cada alteração de status registra data/hora e responsável, atualizando imediatamente a visualização da OS.

6. **RF06 — Encerramento e Histórico da OS:** O sistema deve permitir registrar a solução aplicada, valor/conclusão do atendimento e encerrar a OS, mantendo o histórico completo consultável.
   - *Critério de aceitação:* OS concluídas ou canceladas ficam bloqueadas para edição indevida fora do fluxo permitido e permanecem disponíveis na consulta histórica.

7. **RF07 — Busca, Filtros e Painel de Acompanhamento:** O sistema deve permitir filtrar Ordens de Serviço por status, cliente, técnico ou período e visualizar contadores básicos do andamento.
   - *Critério de aceitação:* Filtros combinados atualizam a listagem corretamente e exibem estado vazio amigável quando não houver resultados.