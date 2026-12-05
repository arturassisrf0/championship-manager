# Championship Manager

Sistema web em desenvolvimento para organizar campeonatos esportivos, com foco atual em futsal. A aplicação usa PHP, PostgreSQL e uma estrutura MVC simples, sem framework.

## Estado atual

### Implementado

- Roteamento HTTP básico para métodos GET e POST, com parâmetros de rota.
- Cadastro e autenticação de usuários. Senhas são armazenadas com `password_hash` e verificadas com `password_verify`.
- Sessão autenticada, logout e consulta de usuário por ID (rota protegida).
- Fluxo de redefinição de senha: geração de token, validade de uma hora, armazenamento do hash e envio de e-mail via SMTP/PHPMailer.
- Página inicial protegida e telas de login, cadastro, esqueci a senha e redefinição.
- Schema PostgreSQL para usuários, campeonatos, times, atletas, vínculos de atletas, rodadas, partidas e eventos de partida.
- Cadastro de campeonato com formulário, validação no servidor e proteção CSRF.
- Contadores reais de campeonatos planejados, em andamento e finalizados na home.
- Atualização de campeonatos planejados para em andamento quando a data de início chega e o organizador acessa a home.
- Lista de campeonatos do organizador na home, com paginação de até 10 itens por página.
- Filtros da listagem por status (`PLANEJADO`, `EM_ANDAMENTO` e `FINALIZADO`), aplicados à consulta e à contagem da paginação.
- Busca sem distinção entre maiúsculas e minúsculas por parte do nome, combinável com o filtro de status.
- Destaque visual persistente no filtro de status selecionado.
- Mensagens diferentes quando não há campeonatos no status selecionado.
- Cadastro de times e atletas vinculados ao campeonato, com gravação em transação.
- Criação de rodadas e agendamento de partidas entre times do campeonato.
- Atualização do status das partidas e súmula virtual para registrar gols e cartões; gols atualizam o placar.
- Sorteio e calendario para quatro formatos: pontos corridos, fase de grupos, mata-mata e grupos seguidos de mata-mata.
- Link opcional para uma pessoa preencher a súmula; o organizador também pode preenchê-la na área autenticada.
- Links públicos para acompanhar o campeonato e abrir o placar em modo telão, com atualização automática.
- Upload validado de escudos e emblemas em JPG, PNG ou WebP, armazenados em `public/uploads/`.
- Navbar compartilhado nas telas de gerenciamento e acompanhamento; CSS dessas telas em arquivos próprios de `public/assets/css`.

### Em andamento / ainda não conectado

- Cadastro de formato, turnos e quantidade de grupos; o mata-mata puro exige uma chave com quantidade de times potencia de 2.
- As partidas futuras e alguns dados de times/partidas exibidos na home ainda são exemplos estáticos.
- Ao navegar entre paginas, os links preservam busca e filtro de status.
- Se uma busca não encontrar resultados, a mensagem vazia ainda não menciona o termo pesquisado.
- Tabela de classificação e edição/exclusão de times, partidas e eventos ainda não estão implementadas.
- Implementar tempo de sessão
- Implementar codigo contra ataques de brute force

## Arquitetura e diretórios

```text
app/
  Controllers/   Controladores HTTP (AuthController, HomeController, CampeonatosController, AcompanhamentoController)
  Core/          Router, controller base, autenticação auxiliar e envio de e-mail
  Models/        Acesso a dados (User, CampeonatosModel, TimesModel, RodadasModel e PartidasModel)
  views/         Páginas PHP e fragmentos de layout
  routes.php     Mapeamento de rotas para controllers
config/          Conexão PostgreSQL e configuração SMTP local
database/        Schema SQL e migrações
public/          Front controller e assets públicos (CSS, JS, imagens)
```

O ponto de entrada é `public/index.php`. O `Router` despacha as rotas de `app/routes.php`; controllers chamam models e renderizam views por meio da classe base `App\Core\Controller`.

## Requisitos

- PHP compatível com os recursos usados pelo projeto (incluindo tipos union e `str_starts_with`; PHP 8+).
- Composer.
- PostgreSQL.
- Servidor web configurado para apontar o document root para `public/` e encaminhar URLs não existentes para `public/index.php`.

## Configuração local

1. Instale as dependências com `composer install`.
2. Copie `.env.example` para `.env` e preencha as configurações do banco e do SMTP. Para SMTP real, use credenciais próprias e mantenha o `.env` fora do Git.

3. Crie o banco e aplique `database/schema.sql` nele.
   Se o banco já existia, execute também `database/migration-compartilhamento-imagens.sql` para adicionar imagens e tokens de compartilhamento.
4. O envio de e-mail lê as variáveis `MAIL_*` do `.env`; não coloque credenciais em arquivos PHP versionados.
5. Inicie/configure o servidor web com `public/` como raiz pública. Em instalação sob um subdiretório, confira a URL base usada pelos links e formulários.

`config/database.php` carrega as variáveis do `.env` e cria a conexão PDO com PostgreSQL. Atualmente a DSN fixa a porta `5432`, embora `DB_PORT` seja lida; ajuste essa implementação se usar outra porta.

## Rotas existentes

| Método | Caminho | Ação |
| --- | --- | --- |
| GET | `/` | Exibe login |
| GET, POST | `/login` | Exibe e processa login |
| POST | `/logout` | Encerra a sessão |
| GET, POST | `/register` | Exibe e processa cadastro de usuário |
| GET, POST | `/esqueci-senha` | Solicita redefinição de senha |
| GET, POST | `/redefinir-senha` | Exibe e salva nova senha usando token |
| GET | `/home` | Página inicial com busca, filtros e paginação (parâmetros opcionais `busca`, `status` e `pagina`; requer login; 10 campeonatos por página) |
| GET | `/usuarios/{id}` | Consulta usuário autenticado, sem retornar a senha |
| GET | `/assistente-campeonato` | Abre o assistente e retoma uma conversa do organizador |
| POST | `/assistente-campeonato/conversas` | Inicia uma configuração provisória (requer login, perfil ORGANIZADOR e CSRF) |
| POST | `/assistente-campeonato/conversas/{id}/mensagens` | Envia uma mensagem para a conversa do próprio organizador |
| GET | `/registrar-campeonato` | Exibe o formulário de cadastro (requer login) |
| POST | `/registrar-campeonato` | Valida e cria campeonato planejado (requer login) |
| GET | `/campeonatos/{id}/gerenciar` | Exibe times, rodadas e partidas do campeonato do organizador |
| GET | `/campeonatos/{id}/times/novo` | Exibe o formulário de cadastro de time e atletas |
| POST | `/campeonatos/{id}/times` | Cadastra time e atletas |
| POST | `/campeonatos/{id}/identidade` | Atualiza nome e emblema do campeonato |
| POST | `/campeonatos/{idCampeonato}/times/{idTime}/identidade` | Atualiza nome e imagem do time |
| POST | `/campeonatos/{id}/rodadas` | Cria uma rodada |
| GET, POST | `/campeonatos/{id}/sorteio` | Exibe e executa o sorteio aleatório (antes da criação de rodadas) |
| POST | `/campeonatos/{id}/link-publico` | Gera um link público de acompanhamento |
| POST | `/campeonatos/{id}/rodadas/{idRodada}/partidas` | Agenda uma partida |
| POST | `/campeonatos/{idCampeonato}/partidas/{idPartida}/status` | Atualiza o status de uma partida |
| GET, POST | `/campeonatos/{idCampeonato}/partidas/{idPartida}/sumula` | Exibe a súmula virtual e registra gols/cartões |
| POST | `/campeonatos/{idCampeonato}/partidas/{idPartida}/link-sumula` | Gera um link externo de preenchimento da súmula |
| GET | `/c/{token}` | Página pública de visitantes do campeonato |
| GET | `/tv/{token}` | Placar e programação em modo telão |
| GET | `/tv/{token}/dados` | Dados JSON do telão para atualização parcial |
| GET | `/tv/{token}/partida/{idPartida}` | Telão de uma partida específica |
| GET, POST | `/sumula-compartilhada/{token}` | Abre e preenche uma súmula compartilhada |

### Gerenciamento de times e partidas

O organizador pode cadastrar times com atletas e escudo enviado pelo formulario, criar rodadas, agendar partidas entre times do próprio campeonato e atualizar o status da partida. A súmula em formato de tabela recebe gols e cartões ligados aos atletas; cada gol atualiza o placar. O organizador pode registrar os eventos após login ou gerar um link opcional para outra pessoa preencher. Ações autenticadas verificam propriedade do campeonato e token CSRF.

O cadastro oferece quatro formatos, cada um com regras próprias:

- **Pontos corridos:** todos os times se enfrentam; é possível escolher um ou dois turnos. A classificação define o campeão.
- **Fase de grupos:** os times são distribuídos de forma equilibrada nos grupos; cada grupo tem sua própria classificação e vencedor.
- **Mata-mata:** cada partida elimina um time. A quantidade de participantes deve ser 2, 4, 8, 16 ou outra potência de 2, para formar uma chave completa.
- **Fase de grupos + mata-mata:** escolha 2, 4 ou 8 grupos; os dois primeiros de cada grupo avançam. Isso forma uma chave de 4, 8 ou 16 times.

Pontos corridos e jogos de grupo aceitam um ou dois turnos. No mata-mata, se uma partida terminar empatada, o organizador indica no gerenciamento qual time venceu nos pênaltis. A próxima etapa só pode ser gerada depois que todos os jogos da etapa atual forem encerrados e tiverem um vencedor. A final encerrada permite confirmar o campeão.

O link de visitantes abre a pagina publica e o modo telao, ambos com classificacao. Cada link usa um token aleatorio e o banco guarda somente seu hash. Um novo link substitui o anterior. Escudos e emblemas sao enviados como arquivos JPG, PNG ou WebP de ate 5 MB.

## Cadastro de campeonatos

`App\Controllers\CampeonatosController` concentra a exibição e o processamento do formulário; `CampeonatosModel` acessa o banco. O organizador vem da sessão autenticada. O cadastro oferece pontos corridos, fase de grupos, mata-mata e grupos seguidos de mata-mata. O formulário mostra as configurações de grupos e turnos apenas quando elas se aplicam.

### Regras de status

- Um campeonato é criado como `PLANEJADO`.
- Ao carregar `/home`, o sistema compara `data_inicio` com a data atual no fuso `America/Sao_Paulo`. Se a data de início chegou, muda o status de `PLANEJADO` para `EM_ANDAMENTO`.
- Essa atualização ocorre quando o organizador acessa a home. Sem uma visita, o registro permanece planejado até o próximo acesso; uma tarefa agendada no servidor seria necessária para atualizar mesmo sem visitas.
- A data de termino nao finaliza o campeonato automaticamente. O organizador pode encerrar manualmente quando todos os confrontos do calendario estiverem finalizados; o sistema confere a quantidade e os pares de times previstos.

### Listagem na home

- Os filtros por status usam o parâmetro `status` na URL. Sem esse parâmetro, a listagem mostra todos os campeonatos do organizador.
- A busca usa `busca` e procura o texto em qualquer parte do nome, sem diferenciar maiúsculas de minúsculas. Pode ser combinada com `status`.
- O link do status selecionado recebe destaque visual após a página recarregar.
- A paginação usa o parâmetro `pagina` e exibe até 10 campeonatos por página.
- Os links de paginacao preservam `busca` e `status`, e os cards mostram contagens agregadas.
- Quando não há resultados, a mensagem informa se não existem campeonatos planejados, em andamento ou finalizados; sem filtro, informa que nenhum campeonato foi cadastrado. A mensagem específica para busca sem resultados ainda está pendente.

## Observações

- `database/schema.sql` usa sintaxe PostgreSQL (identity columns, `NOW() + INTERVAL` e booleanos).
- Não há suíte de testes documentada no repositório neste momento.
- Este documento descreve o estado observado no código e deve ser atualizado conforme os fluxos forem implementados.


## Formato, resultados e imagens

- O sorteio mostra uma prévia antes de gravar: pontos corridos cria todos os confrontos da temporada; fase de grupos distribui os times e cria os jogos dentro de cada grupo; mata-mata cria a primeira chave; grupos + mata-mata cria os jogos de grupo e libera a chave eliminatória após a conclusão deles.
- O sorteio apresenta uma previa antes de gravar. As rodadas podem ser removidas para refazer o sorteio; partidas e eventos vinculados tambem sao removidos. A confirmacao exige digitar `REMOVER`.
- Na classificacao, vitoria vale 3 pontos e empate vale 1; os desempates sao saldo de gols, gols marcados e vitorias. No mata-mata, cada etapa so avanca quando todos os confrontos terminam e registram vencedor. O campeonato so pode ser encerrado quando a ultima etapa terminar.
- Partidas encerradas ficam bloqueadas para edicao de eventos. O organizador pode reabri-las para corrigir a sumula. Iniciar, encerrar e reabrir atualizam a tela sem recarrega-la.
- Upload de escudos e emblemas: JPG, PNG ou WebP de ate 5 MB. O servidor valida o tipo real e salva em `public/uploads/`, pasta que precisa permitir escrita no servidor e entrar nos backups.

### Atualizacao do banco

Em bancos existentes, aplique `database/migration-formato-turnos.sql` e depois `database/migration-formatos-competicao.sql` no PostgreSQL. A segunda migracao adiciona a configuracao de grupos, a fase/etapa nas rodadas, a atribuicao de grupo aos times e o vencedor de desempate. Instalacoes novas recebem tudo por `database/schema.sql`.

### Fase 1 — campeonato

Em bancos existentes, aplique também `database/migration-fase1-campeonato.sql`. Instalações novas recebem essas estruturas por `database/schema.sql`.

Na aba **Configurações**, o organizador define categoria/SUB, data de referência da idade, quantidade de grupos, classificados por grupo, descrição e critérios de desempate. Os locais podem ser cadastrados na mesma aba e escolhidos ao agendar ou editar uma partida.

Na aba **Regulamento**, o organizador envia ou substitui um PDF de até 10 MB. O arquivo fica fora da pasta pública e é servido por uma rota autorizada.

### Testes

Instale as dependências e execute:

```bash
composer install
vendor/bin/phpunit
```

### Teste de integração Gemini

Configure `GEMINI_API_KEY` no `.env`. O modelo padrão é `gemini-3.5-flash-lite`;
para selecionar outro modelo disponível na sua conta, defina `GEMINI_MODEL`.

Execute no terminal:

```powershell
php scripts\test-gemini.php
```

O script faz uma única chamada real à API e exibe a resposta textual. O serviço
não repete automaticamente chamadas que atingem limite; para erros `429`,
aguarde e tente novamente. Os limites variam por projeto, modelo e faixa de uso.

O serviço usa o endpoint oficial `generateContent` da Gemini API. Consulte a
[referência do endpoint](https://ai.google.dev/api/generate-content), a
[lista de modelos](https://ai.google.dev/gemini-api/docs/models) e os
[limites de uso](https://ai.google.dev/gemini-api/docs/rate-limits).

### Etapa 3 — assistente de criação de campeonatos

Em bancos existentes, aplique `database/migration-assistente-campeonato.sql`
depois do schema base. A migração é aditiva e pode ser executada novamente.
Instalações novas recebem as tabelas em `database/schema.sql`.

O organizador encontra **Montar com assistente** no painel. As conversas e as
mensagens ficam no PostgreSQL, separadas por usuário. O Gemini recebe apenas a
configuração da conversa e o histórico recente; sua saída usa o schema JSON do
SDK e é validada novamente pelo servidor. O assistente não cria o campeonato.
O assistente solicita o local principal porque a validação atual do controller
recusa o cadastro sem local, embora o formulário tradicional o identifique como
opcional.

Para testar manualmente:

1. Configure `GEMINI_API_KEY` e `GEMINI_MODEL` no `.env` e aplique a migração.
2. Entre com uma conta ORGANIZADOR e escolha **Montar com assistente**.
3. Teste o fluxo progressivo respondendo nome, data de início, local e formato.
   Também é possível informar tudo de uma vez.
4. Teste formatos diferentes: pontos corridos, fase de grupos, mata-mata e
   grupos com mata-mata. No último formato, tente três grupos: o assistente deve
   explicar que a configuração atual aceita 2, 4 ou 8.
5. Informe término anterior ao início e confirme que o dado inválido não entra
   no resumo. Depois recarregue a página: o histórico deve continuar disponível.
6. Inicie **Nova configuração** e confirme que a conversa anterior continua na
   lista. Entre com outro usuário ORGANIZADOR e confirme que não vê as conversas.
7. Confira o painel: nenhum campeonato novo deve ter sido cadastrado.

O teste unitário não chama o Google:

```powershell
php vendor\bin\phpunit --do-not-cache-result
```

Uma conversa real depende da disponibilidade e da quota da Gemini API; `429`
significa aguardar e `5xx` indica indisponibilidade temporária. Os testes
automáticos cobrem o schema JSON, validação, pendências e preservação do
histórico sem fazer chamadas externas.

### Fase 2 — contas e cadastro

Em bancos existentes, aplique `database/migration-perfil-usuario.sql`. Contas atuais permanecem como `ORGANIZADOR`; novos cadastros podem escolher `ORGANIZADOR` ou `EQUIPE`.

Os formulários de cadastro e redefinição de senha compartilham os controles acessíveis de mostrar/ocultar senha em `public/assets/js/senha.js`.

### Fase 4 — atletas

Em bancos existentes, aplique `database/migration-fase4-atletas.sql`.

Atletas podem ficar sem número de camisa. Quando informado, o número deve estar entre 1 e 99 e ser único no time. CPF usa validação local dos dígitos verificadores, é armazenado somente com 11 dígitos e aparece mascarado nas telas.

Data de nascimento é obrigatória junto do CPF. A idade é calculada pela data de referência do campeonato. Categorias SUB mostram aviso quando o atleta está fora da faixa; o organizador pode registrar uma justificativa e aprovar a exceção.

### Fase 5 — grupos e chaves

Em bancos existentes, aplique `database/migration-fase5-chaves.sql`.

Os sorteios de grupos distribuem os times conforme a quantidade configurada e mostram uma prévia antes da confirmação. As tabelas aplicam a ordem dos critérios de desempate e destacam em verde os classificados.

A aba **Chaves** mostra grupos e mata-mata em formato responsivo. O organizador pode ajustar os cruzamentos da primeira fase enquanto as partidas estão agendadas. Também pode habilitar disputa de 3º lugar nas configurações.

### Fase 6 — partida e súmula

Em bancos existentes, aplique `database/migration-fase6-partidas.sql`. A partida pode registrar local, árbitros, capitães e saída de bola. O organizador publica o horário e as equipes confirmam a ciência no painel.

A súmula inclui cronômetro persistido no servidor, períodos, faltas acumulativas e eventos por time. O telão usa o mesmo cronômetro calculado pelos timestamps. A duração padrão é de 20 minutos por período.

### Fase 7 — navegação e telão

As telas internas usam o mesmo componente de navegação, com o destino explícito do botão de retorno e o caminho da página. O telão atualiza placar, cronômetro, faltas por período, local, arbitragem, próximos jogos e classificação por JSON, sem recarregar a página. O endpoint usa o hash do link público e não retorna dados pessoais dos atletas.

Esta fase não exige migração. Para conferir as telas, gere ou abra o link público do campeonato e use **Abrir telão**, **Copiar link do telão** e **Tela cheia**. O organizador também tem esses controles no topo do gerenciamento. As atualizações são feitas a cada cinco segundos; o cronômetro na tela é atualizado a cada segundo.

### Fase 3 — inscrição de equipes

Em bancos existentes, aplique `database/migration-fase3-inscricoes.sql`.

O organizador gera o link de inscrição na aba **Inscrições** do gerenciamento. O link pode ter data limite e valor de inscrição. Equipes autenticadas preenchem time, escudo, atletas e consentimento LGPD. Pagamentos acima de zero exigem comprovante em JPG, PNG ou PDF.

A confirmação pelo organizador cria o time e os atletas no campeonato. Inscrições recusadas mostram o motivo ao responsável. Somente inscrições confirmadas aparecem como campeonatos inscritos da equipe.
