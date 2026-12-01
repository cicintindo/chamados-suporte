# Roteiro de desenvolvimento · Central de chamados

Reconstrução didática dos prompts a partir do enunciado e das decisões registradas no projeto. Os intervalos seguem a divisão sugerida na atividade. Os resultados de execução ficam em TESTES.md.

## 1. Planejamento · 00–10 min

**01 · Interpretar o problema.** Estou desenvolvendo um sistema interno de suporte técnico em PHP e MySQL. Hoje os pedidos chegam por mensagem e o funcionário perde o histórico do atendimento. A partir do AF.pdf, descreva o caminho de um chamado, desde a abertura até a resolução. Identifique quem pode agir em cada ponto e o que o outro perfil deve conseguir consultar.

**02 · Delimitar o MVP.** Organize RF01 a RF05 em um backlog para duas horas de aula. Indique a dependência de cada entrega e escreva um critério de aceite que eu consiga demonstrar usando Carlos, Mariana ou Roberto. Deixe as funcionalidades adicionais para depois da validação obrigatória.

**03 · Escolher a arquitetura.** Proponha uma estrutura pequena para rodar no XAMPP. Mostre o caminho de uma requisição de edição, do formulário ao banco, e explique quais arquivos precisam ficar fora da pasta pública.

## 2. Modelagem relacional · 10–25 min

**04 · Modelar a autoria.** Um funcionário pode abrir vários chamados e cada chamado precisa manter um único autor. Modele essa relação com chave primária e estrangeira. Se duas pessoas tentarem cadastrar o mesmo e-mail ao mesmo tempo, qual restrição garante a integridade dos dados?

**05 · Traduzir regras para SQL.** Escreva o esquema MySQL e justifique os tipos usados para título, descrição, hash de senha e datas. Defina os valores aceitos para categoria, prioridade e status. Considere o que já sabemos na abertura e o que só será preenchido quando o suporte responder.

**06 · Preparar a demonstração.** Crie uma carga inicial de linha de comando com Carlos e Mariana como funcionários e Roberto como administrador. Dê um chamado distinto a cada funcionário. Gere as senhas na execução e use uma transação para evitar que uma falha deixe metade da carga gravada.

## 3. Cadastro e autenticação · 25–50 min

**07 · Cadastrar funcionário.** Implemente o formulário com nome, e-mail, senha e confirmação. Decida quais campos o servidor aceita e de onde vem o perfil da conta. Mostre como tratar a tentativa de cadastro com um e-mail já utilizado.

**08 · Iniciar a sessão.** Implemente o login e explique o que precisa ficar na sessão para identificar a pessoa na próxima página. Use password_verify, regenere o identificador após a autenticação e encaminhe cada perfil ao painel correspondente.

**09 · Encerrar o acesso.** Implemente o logout e descreva o comportamento esperado quando o usuário sair e tentar reabrir a página privada pelo histórico do navegador. Indique como distinguir uma página antiga em cache de uma nova consulta autorizada pelo servidor.

## 4. Chamados e atendimento · 50–80 min

**10 · Abrir e consultar.** Implemente a abertura de chamado. Quais valores vêm do formulário e quais devem ser definidos pelo sistema? Use o usuário da sessão como autor e o status inicial previsto no fluxo. Faça a listagem e a consulta de detalhe respeitarem a mesma regra de autoria.

**11 · Editar com o status atualizado.** Carlos abriu o formulário de edição enquanto o chamado estava pendente. Antes que ele salvasse, Roberto iniciou o atendimento. Escreva a operação de atualização para que o banco confira autor e status no momento da gravação. Aplique o mesmo raciocínio à exclusão pelo funcionário.

**12 · Atender como administrador.** Crie a fila de Roberto com autor, prioridade e situação de cada solicitação. Permita responder mantendo o status ou avançando uma etapa. Como tratar uma página antiga que ainda mostra “Pendente” depois que outro atendimento já alterou o registro?

**13 · Calcular indicadores.** Mostre os totais de pendentes, em atendimento e resolvidos. Explique como garantir que os números de Mariana correspondam à lista dela e que os de Roberto representem a fila inteira. Preveja a exibição de zero quando uma categoria de status estiver vazia.

## 5. Revisão de segurança · 80–105 min

**14 · Relacionar controles e código.** Revise RS01 a RS10 no código do projeto. Para cada requisito, indique o arquivo, a decisão que protege a operação e o comportamento esperado quando a verificação falhar. Dê atenção à diferença entre esconder o botão e impedir a gravação.

**15 · Conferir entradas e saídas.** Acompanhe uma descrição com apóstrofo e sinais de menor e maior desde o formulário até a página de detalhe. Em que ponto o PDO vincula o valor à consulta? Em que ponto o PHP prepara esse mesmo texto para exibição em HTML? Verifique também onde o token de formulário é validado antes de uma alteração.

**16 · Revisar a senha de ponta a ponta.** Compare as regras de tamanho aplicadas no cadastro e no login. Confira a unidade usada pelo PHP e o limite aceito pelo algoritmo de hash. Se os dois fluxos tratarem a mesma entrada de maneiras diferentes, proponha uma correção e explique o impacto.

## 6. Validação e entrega · 105–120 min

**17 · Organizar os doze testes.** Converta o checklist da atividade em uma tabela com pré-condição, perfil, operação e resultado esperado. Reserve o resultado observado para a execução local. Separe as verificações de código das que exigem navegador, sessão ou consulta ao banco.

**18 · Preparar uma demonstração individual.** Monte uma sequência curta com três sessões. Carlos abre um chamado, Mariana consulta o próprio painel e Roberto assume o atendimento. Indique em qual tela eu consigo demonstrar autoria, mudança dos indicadores, resposta do suporte e bloqueio da edição após o início do atendimento.

**19 · Conferir a entrega.** Compare o repositório com a seção 9 do PDF. Verifique se uma pessoa que acabou de extrair o projeto consegue criar o banco, inicializar os usuários e abrir o sistema seguindo o README. Para as quinze perguntas individuais, associe cada resposta a uma decisão do projeto que eu possa explicar ou mostrar no código.
