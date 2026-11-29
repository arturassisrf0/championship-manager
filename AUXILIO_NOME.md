# Guia de funções do projeto

Este guia cobre os métodos PHP nomeados da aplicação e as funções JavaScript declaradas nas views e nos arquivos de frontend. Os parâmetros abaixo seguem as assinaturas do código; `—` indica que a função não recebe parâmetros. Callbacks anônimos e funções arrow locais não têm uma entrada separada.

## `app/Controllers/`

### `AcompanhamentoController.php` — páginas e ações públicas

| Função e parâmetros | O que faz |
|---|---|
| `campeonato(string $token)` | Exibe a página pública do campeonato identificado pelo token. |
| `televisao(string $token)` | Exibe a página pública de acompanhamento em formato de televisão. |
| `televisaoPartida(string $token, string $idPartida)` | Confere se a partida pertence ao campeonato do token e exibe seu telão exclusivo. |
| `sumula(string $token)` | Valida o link público da súmula e exibe a partida, atletas e eventos. |
| `adicionarEventoSumula(string $token)` | Valida o formulário público e registra um evento na súmula. |
| `dadosCampeonato(string $token)` | Busca e prepara campeonato, times, rodadas, partidas, classificação e campeão para as páginas públicas. |
| `iniciarSessaoEcsrf()` | Inicia a sessão, se necessário, e garante um token CSRF. |

### `AuthController.php` — autenticação e recuperação de senha

| Função e parâmetros | O que faz |
|---|---|
| `showLogin()` | Exibe o formulário de login e mensagens de retorno. |
| `showRegister()` | Exibe o formulário de criação de conta. |
| `buscarPorId(string $id)` | Busca um usuário pelo identificador e responde em JSON sem expor a senha. |
| `register()` | Valida os dados enviados e registra uma conta. |
| `login()` | Valida credenciais, inicia a sessão autenticada e redireciona para a página inicial. |
| `forgotForm()` | Exibe o formulário de recuperação de senha e mensagens de retorno. |
| `forgotSend()` | Valida o e-mail e, se existir uma conta, envia o link de redefinição. |
| `resetForm()` | Valida o token de redefinição e exibe o formulário para a nova senha. |
| `resetSave()` | Confere token, senha e confirmação; atualiza a senha da conta. |
| `urlBase()` | Monta a URL absoluta da aplicação usando esquema, host e `BASE_URL`. |
| `logout()` | Limpa e encerra a sessão e redireciona para o login. |

### `BaseCampeonatoController.php` — helpers compartilhados (classe abstrata)

| Função e parâmetros | O que faz |
|---|---|
| `idValido(string $id)` | Converte um identificador positivo válido para inteiro; retorna `false` se inválido. |
| `campeonatoDoUsuario(int $id)` | Busca o campeonato garantindo que pertence ao organizador autenticado. |
| `garantirTokenCsrf()` | Cria o token CSRF da sessão caso ainda não exista. |
| `validarTokenCsrf()` | Compara o token enviado no POST com o token da sessão. |
| `voltarComErro(int $id, string $mensagem)` | Armazena uma mensagem de erro e redireciona para o gerenciamento do campeonato. |

### `CadastroCampeonatoController.php` — cadastro de campeonatos

| Função e parâmetros | O que faz |
|---|---|
| `showCreate()` | Exige login, prepara CSRF e exibe o formulário de cadastro. |
| `create()` | Valida os dados do campeonato, processa a imagem e pede ao modelo para criar o registro. |
| `renderForm()` | Recupera mensagens e dados temporários da sessão e renderiza o formulário. |
| `dataValida(mixed $data)` | Confere se o valor é uma data válida no formato `Y-m-d`. |

### `CampeonatosController.php` — gerenciamento de campeonatos

| Função e parâmetros | O que faz |
|---|---|
| `showManagement(string $id)` | Carrega dados do campeonato, times, rodadas, partidas, classificação e opções de gerenciamento. |
| `updateChampionshipIdentity(string $id)` | Atualiza nome e imagem do campeonato do organizador autenticado. |
| `excluirCampeonato(string $id)` | Exclui o campeonato e seus dados associados após validar CSRF e propriedade. |
| `finalizarCampeonato(string $id)` | Solicita ao modelo a finalização do campeonato e apresenta o resultado ao usuário. |

### `CompartilhamentoController.php` — geração e revogação de links

| Função e parâmetros | O que faz |
|---|---|
| `gerarLinkCampeonato(string $id)` | Gera um token público para acompanhamento do campeonato. |
| `gerarLinkSumula(string $idCampeonato, string $idPartida)` | Gera um token público para a súmula de uma partida do campeonato. |
| `revogarLinkPublico(string $id)` | Remove o token público de acompanhamento do campeonato. |
| `revogarLinkSumula(string $idCampeonato, string $idPartida)` | Revoga o link público da súmula de uma partida. |

### `HomeController.php` — página inicial autenticada

| Função e parâmetros | O que faz |
|---|---|
| `index()` | Carrega os campeonatos paginados e filtrados, contagens e próximas partidas do organizador. |

### `PartidasController.php` — partidas e súmulas

| Função e parâmetros | O que faz |
|---|---|
| `editarPartida(string $idCampeonato, string $idPartida)` | Valida e atualiza os times e a data de uma partida agendada. |
| `excluirPartida(string $idCampeonato, string $idPartida)` | Exclui uma partida pertencente ao campeonato e seus eventos associados. |
| `atualizarEvento(string $idCampeonato, string $idPartida, string $idEvento)` | Valida e atualiza atleta, tipo e minuto de um evento da súmula. |
| `excluirEvento(string $idCampeonato, string $idPartida, string $idEvento)` | Remove um evento da súmula e redireciona para a partida. |
| `updateMatchStatus(string $idCampeonato, string $idPartida)` | Inicia, encerra, cancela ou reabre a partida e responde em JSON quando solicitado. |
| `showMatchSheet(string $idCampeonato, string $idPartida)` | Carrega e exibe os atletas e eventos da súmula de uma partida. |
| `addSheetEvent(string $idCampeonato, string $idPartida)` | Valida e registra um evento na súmula pela área autenticada. |
| `erroSumulaERedirecionar(int $idCampeonato, int $idPartida, string $mensagem)` | Armazena um erro da súmula e redireciona para a página da partida. |

### `RodadasController.php` — rodadas, sorteio e confrontos

| Função e parâmetros | O que faz |
|---|---|
| `createRound(string $id)` | Cria uma rodada manual para campeonato de pontos corridos, respeitando o limite configurado. |
| `excluirRodadas(string $id)` | Remove rodadas do campeonato e limpa o sorteio pendente da sessão. |
| `showRoundDraw(string $id)` | Carrega os dados e exibe a tela de sorteio. |
| `drawGroups(string $id)` | Sorteia grupos respeitando a quantidade configurada e os limites de integrantes. |
| `previewRoundDraw(string $id)` | Gera a prévia dos confrontos para a data informada; exige grupos previamente sorteados quando aplicável. |
| `createRoundDraw(string $id)` | Confirma a prévia e persiste as rodadas, partidas e grupos. |
| `gerarProximaEtapaMataMata(string $id)` | Gera a próxima etapa eliminatória quando a etapa atual está concluída. |
| `createMatch(string $id, string $idRodada)` | Valida e cria uma partida manual em uma rodada permitida. |

### `TimesController.php` — times e atletas

| Função e parâmetros | O que faz |
|---|---|
| `showTeamForm(string $id)` | Exibe o formulário de cadastro de time e atletas. |
| `createTeam(string $id)` | Valida time e atletas, processa a imagem e registra os dados. |
| `updateTeamIdentity(string $idCampeonato, string $idTime)` | Atualiza o nome e a imagem de um time pertencente ao campeonato. |
| `excluirTime(string $idCampeonato, string $idTime)` | Exclui um time do campeonato quando as regras permitem. |
| `atualizarAtleta(string $idCampeonato, string $idTime, string $idAtleta)` | Valida e atualiza os dados de um atleta vinculado ao time. |
| `adicionarAtleta(string $idCampeonato, string $idTime)` | Valida CSRF, propriedade do campeonato e dados do atleta antes de incluí-lo no elenco. |
| `excluirAtleta(string $idCampeonato, string $idTime, string $idAtleta)` | Remove um atleta se ele não estiver associado a eventos de súmula. |
| `voltarComErroTime(int $id, string $mensagem)` | Armazena o erro e os dados submetidos antes de voltar ao formulário do time. |

## `app/Core/`

### `Apresentacao.php` — rótulos para a interface

| Função e parâmetros | O que faz |
|---|---|
| `statusCampeonato(string $status)` | Converte o status interno de campeonato em rótulo e classe visual. |
| `statusPartida(string $status)` | Converte o status interno de partida em rótulo e classe visual. |
| `evento(string $tipo)` | Converte o tipo de evento da súmula em texto para apresentação. |
| `acaoEvento(string $tipo)` | Converte o tipo de evento em texto para uma ação exibida na interface. |

### `Controller.php` — funções básicas dos controllers

| Função e parâmetros | O que faz |
|---|---|
| `view(string $name, array $data = [])` | Extrai os dados fornecidos e inclui a view correspondente. |
| `exigirLogin()` | Inicia a sessão, aplica cabeçalhos sem cache e exige usuário autenticado. |

### `Mailer.php` — envio de e-mails

| Função e parâmetros | O que faz |
|---|---|
| `__construct()` | Carrega a configuração SMTP das variáveis de ambiente. |
| `send(string $to, string $subject, string $htmlBody, ?string $altBody = null)` | Envia e-mail HTML e, opcionalmente, uma versão em texto simples. |
| `sendPasswordReset(string $to, string $link)` | Monta e envia o e-mail de redefinição de senha. |

### `Router.php` — registro e despacho de rotas

| Função e parâmetros | O que faz |
|---|---|
| `get(string $path, array $handler)` | Registra uma rota HTTP GET. |
| `post(string $path, array $handler)` | Registra uma rota HTTP POST. |
| `add(string $method, string $path, array $handler)` | Converte parâmetros entre chaves em grupos nomeados e armazena a rota. |
| `dispatch(string $method, string $uri)` | Localiza a rota correspondente e chama o método do controller com os parâmetros capturados. |

### `UploadImagem.php` — validação e armazenamento de imagens

| Função e parâmetros | O que faz |
|---|---|
| `salvar(?array $arquivo, string $categoria)` | Valida tipo e tamanho do upload, salva a imagem e retorna sua URL; retorna `null` se nenhum arquivo foi enviado e `false` se inválido. |

## `app/Models/`

### `CampeonatosModel.php` — persistência e consultas de campeonatos

| Função e parâmetros | O que faz |
|---|---|
| `finalizar(int $idCampeonato, int $idOrganizador)` | Confere se todas as fases e partidas estão completas e finaliza o campeonato. |
| `excluir(int $idCampeonato, int $idOrganizador)` | Exclui em transação o campeonato e seus dados dependentes. |
| `proximasPartidasPorOrganizador(int $idOrganizador, int $limite = 5)` | Lista partidas próximas ou em andamento do organizador. |
| `atualizarIdentidade(int $idCampeonato, int $idOrganizador, string $nome, string $imagemUrl)` | Atualiza nome e imagem do campeonato do organizador. |
| `buscarPorTokenPublico(string $tokenHash)` | Busca os dados públicos do campeonato pelo hash do token. |
| `salvarTokenPublico(int $idCampeonato, int $idOrganizador, ?string $tokenHash)` | Salva ou revoga o token público do campeonato. |
| `buscarPorIdEOrganizador(int $idCampeonato, int $idOrganizador)` | Busca um campeonato que pertença ao organizador. |
| `buscarPorOrganizador(int $idOrganizador)` | Lista os campeonatos do organizador. |
| `buscarPaginaPorOrganizador(int $idOrganizador, int $limite, int $offset, ?string $status = null, ?string $termoBusca = null)` | Busca uma página de campeonatos aplicando filtros opcionais. |
| `contarPorOrganizador(int $idOrganizador, ?string $status = null, ?string $termoBusca = null)` | Conta os campeonatos do organizador com filtros opcionais. |
| `registrar(string $nome, string $dataInicio, ?string $dataFim, string $local, string $descricao, int $idOrganizador, string $imagemUrl = '', string $formato = 'PONTOS_CORRIDOS', int $turnos = 1, int $quantidadeGrupos = 2, int $classificadosPorGrupo = 2)` | Insere um campeonato e suas configurações; retorna o identificador criado. |
| `contarPorOrganizadorEStatus(int $idOrganizador, string $status)` | Conta campeonatos do organizador com o status informado. |
| `iniciarCampeonatosNaData(int $idOrganizador, string $dataAtual)` | Inicia os campeonatos planejados cuja data de início chegou. |

### `PartidasModel.php` — partidas, placares, classificação e eventos

| Função e parâmetros | O que faz |
|---|---|
| `atualizarDados(int $idPartida, int $idOrganizador, int $idMandante, int $idVisitante, string $dataHora)` | Atualiza times e data de uma partida agendada do organizador. |
| `excluir(int $idPartida, int $idOrganizador)` | Exclui a partida pertencente ao organizador. |
| `transicionarStatus(int $idPartida, int $idOrganizador, string $acao, ?int $idVencedorDesempate = null)` | Valida e aplica a transição de status, incluindo vencedor nos pênaltis. |
| `listarPorRodada(int $idRodada)` | Lista partidas de uma rodada com dados dos times e da fase. |
| `criar(int $idRodada, int $idMandante, int $idVisitante, string $dataHora)` | Insere uma partida agendada na rodada. |
| `buscarDetalhe(int $idPartida)` | Busca os detalhes da partida, campeonato, rodada e times. |
| `buscarPorTokenSumula(string $tokenHash)` | Busca a partida associada ao hash de um link público de súmula. |
| `salvarTokenSumula(int $idPartida, int $idOrganizador, ?string $tokenHash)` | Salva ou revoga o token público da súmula. |
| `atualizarStatus(int $idPartida, int $idOrganizador, string $status)` | Atualiza diretamente o status da partida do organizador. |
| `listarEventos(int $idPartida)` | Lista os eventos registrados na partida e os dados dos atletas e times. |
| `classificacao(int $idCampeonato)` | Calcula a classificação do campeonato a partir das partidas finalizadas. |
| `campeaoMataMata(int $idCampeonato)` | Identifica o vencedor da final da etapa eliminatória mais recente. |
| `registrarEvento(int $idPartida, int $idAtleta, string $tipo, int $minuto)` | Registra um evento e atualiza o placar quando o evento é um gol. |
| `atualizarEvento(int $idEvento, int $idPartida, int $idAtleta, string $tipo, int $minuto)` | Atualiza um evento e ajusta o placar se um gol foi alterado ou removido. |
| `excluirEvento(int $idEvento, int $idPartida)` | Exclui um evento e decrementa o placar quando necessário. |
| `timeDoAtletaNaPartida(int $idPartida, int $idAtleta)` | Verifica a qual time da partida pertence o atleta. |
| `ajustarPlacar(int $idPartida, int $idAtleta, int $delta)` | Ajusta o placar do time do atleta pelo incremento ou decremento informado. |

### `RodadasModel.php` — persistência de rodadas e sorteios

| Função e parâmetros | O que faz |
|---|---|
| `excluirTodasDoCampeonato(int $idCampeonato, int $idOrganizador)` | Remove eventos, partidas e rodadas do campeonato em transação. |
| `sortearGrupos(array $idsTimes, int $quantidadeGrupos, int $limiteMaximoGrupo)` | Distribui os times aleatoriamente em grupos e aplica os limites mínimo e máximo. |
| `criarPrevia(array $idsTimes, array $campeonato, array $gruposDosTimes = [], ?int $limiteMaximoGrupo = null)` | Monta a prévia de confrontos de acordo com o formato do campeonato e os grupos sorteados. |
| `sortearConfrontos(array $idsTimes, int $turnos = 1)` | Gera rodadas de todos contra todos, incluindo folgas e segundo turno quando solicitado. |
| `gerarSorteio(int $idCampeonato, string $inicio, array $sorteio, array $gruposDosTimes = [], ?int $limiteMaximoGrupo = null)` | Valida e persiste grupos, rodadas e partidas de uma prévia em transação. |
| `gerarProximaEtapaMataMata(int $idCampeonato, int $idOrganizador)` | Verifica a fase atual e cria os confrontos da próxima etapa eliminatória. |
| `listarPorCampeonato(int $idCampeonato)` | Lista rodadas do campeonato em ordem. |
| `criar(int $idCampeonato, int $numero)` | Cria uma rodada manual com o número indicado. |
| `buscarPorIdNoCampeonato(int $idRodada, int $idCampeonato)` | Busca uma rodada garantindo que pertence ao campeonato. |

### `TimesModel.php` — persistência de times e atletas

| Função e parâmetros | O que faz |
|---|---|
| `atualizarAtleta(int $idTime, int $idAtleta, string $nome, int $numero, string $posicao)` | Atualiza os dados do atleta vinculado ao time. |
| `adicionarAtleta(int $idTime, string $nome, int $numero, string $posicao)` | Cria o atleta e seu vínculo com o time em uma transação. |
| `excluirAtleta(int $idTime, int $idAtleta)` | Exclui atleta e vínculo se ele não possuir eventos registrados. |
| `excluirTime(int $idTime, int $idCampeonato)` | Exclui o time e seus atletas quando não há partidas associadas. |
| `atualizarIdentidade(int $idTime, int $idCampeonato, string $nome, string $imagemUrl)` | Atualiza nome e imagem do time dentro do campeonato. |
| `listarPorCampeonato(int $idCampeonato)` | Lista times do campeonato. |
| `listarAtletasPorTime(int $idTime)` | Lista atletas e dados de vínculo de um time. |
| `buscarPorIdNoCampeonato(int $idTime, int $idCampeonato)` | Busca um time dentro do campeonato indicado. |
| `registrarComAtletas(int $idCampeonato, string $nome, array $atletas, string $imagemUrl = '')` | Cria o time, os atletas e seus vínculos em uma transação. |

### `User.php` — contas e redefinição de senha

| Função e parâmetros | O que faz |
|---|---|
| `BuscarPorId($id)` | Busca um usuário pelo identificador. |
| `BuscarPorEmail(string $email)` | Busca um usuário pelo e-mail. |
| `RegistrarUsuario(string $nome, string $email, string $senha)` | Registra uma conta com senha protegida por hash; identifica e-mail já usado. |
| `CriarTokenReset(string $email)` | Cria e persiste um token temporário de redefinição de senha. |
| `BuscarResetValido(string $token)` | Busca o registro de redefinição pelo token ainda válido. |
| `AtualizarSenha(string $email, string $novaSenha)` | Atualiza a senha e marca como usados os tokens do usuário. |

## `app/views/` e `public/assets/js/`

### Views de gerenciamento e compartilhamento

| Arquivo | O que exibe ou permite |
|---|---|
| `app/views/campeonatos/gerenciar.php` | Permite editar partidas agendadas, identidade de times e atletas; adicionar ou remover atletas e excluir times quando permitido. |
| `app/views/compartilhamento/campeonato.php` | Exibe partidas e links para abrir o telão individual de cada uma. |
| `app/views/compartilhamento/televisao.php` | Exibe o telão geral, com placares e escudos proporcionais na agenda. |
| `app/views/compartilhamento/televisao-partida.php` | Exibe placar, escudos, status, horário e eventos de uma única partida. |

### `public/assets/js/app.js`

| Função e parâmetros | O que faz |
|---|---|
| `initializeApp()` | Inicializa os comportamentos JavaScript disponíveis na página atual. |
| `initializeLoginForm()` | Configura validação, visibilidade da senha e envio do formulário de login. |
| `validate(input)` | Valida um campo de formulário e apresenta seu estado visual. |
| `setLoading(isLoading)` | Atualiza o botão de envio para indicar ou remover o estado de carregamento. |
| `initializeImagePreviews()` | Mostra prévias locais de imagens selecionadas e libera URLs temporárias anteriores. |
| `initializeImageFallbacks()` | Oculta imagens de times quando o arquivo não pode ser carregado. |
| `initializeChampionshipForm()` | Configura campos condicionais do formulário de campeonato. |
| `atualizarOpcoesFormato()` | Atualiza os campos e textos conforme o formato de campeonato escolhido. |
| `initializeTeamForm()` | Habilita adicionar e remover atletas no cadastro de um time. |
| `atualizarNumeros()` | Recalcula os números de camisa disponíveis nos campos dos atletas. |
| `initializeDrawAnimation()` | Anima o sorteio antes de enviar o formulário de confrontos. |
| `initializeMatchSheet()` | Sugere o minuto inicial do evento quando a partida está em andamento. |
| `initializeManagement()` | Configura confirmações, atualização de partidas, cópia de links e navegação das abas; mantém a aba ativa no fragmento da URL para restaurá-la ao atualizar. |
