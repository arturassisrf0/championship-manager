# Championship Manager

Sistema web para gerenciamento de campeonatos esportivos, com foco atual em futsal. A aplicação permite organizar equipes, atletas, inscrições, formatos de competição, partidas, súmulas e acompanhamento público em um único ambiente.

O projeto está sendo desenvolvido com **PHP**, **PostgreSQL** e uma arquitetura organizada em camadas, utilizando um roteador próprio e sem framework PHP.

---

## Telas do sistema

> **Dica:** Sugestão de caminho para salvar as capturas no repositório: `docs/screenshots/` (ajuste os caminhos se salvar em outra pasta).

### Cadastro e acesso

<img width="1917" height="972" alt="Captura de tela 2026-12-11 215726" src="https://github.com/user-attachments/assets/b85b4966-70ea-46a0-8c79-ca2450cbaf08" />



### Painel de campeonatos

<img width="1917" height="977" alt="Captura de tela 2026-12-11 215529" src="https://github.com/user-attachments/assets/1eccfb39-f100-44e9-b575-00ab66fc309c" />


### Times e atletas

<img width="1917" height="973" alt="Captura de tela 2026-12-11 215552" src="https://github.com/user-attachments/assets/daa0d6ab-f4e1-4142-9b18-76b1b855e57a" />


### Sorteio de confrontos

<img width="1917" height="977" alt="Captura de tela 2026-12-11 215632" src="https://github.com/user-attachments/assets/182212c6-6221-4712-8679-2e4959a45b51" />


### Rodadas e partidas

<img width="1917" height="977" alt="Captura de tela 2026-12-11 215652" src="https://github.com/user-attachments/assets/2f88569a-1ec7-4e12-a7f1-00da5815244e" />


---

## Sumário

- [Telas do sistema](#telas-do-sistema)
- [Funcionalidades](#funcionalidades)
- [Tecnologias utilizadas](#tecnologias-utilizadas)
- [Arquitetura do projeto](#arquitetura-do-projeto)
- [Fluxo básico de uma requisição](#fluxo-básico-de-uma-requisição)
- [Requisitos](#requisitos)
- [Instalação e configuração](#instalação-e-configuração)
- [Testes automatizados](#testes-automatizados)
- [Segurança e cuidados de implantação](#segurança-e-cuidados-de-implantação)
- [Estado do desenvolvimento](#estado-do-desenvolvimento)
- [Autor](#autor)

---

## Funcionalidades

As funcionalidades abaixo foram identificadas na estrutura e no código-fonte enviado. A presença da implementação não substitui testes completos de funcionamento em ambiente de produção.

### Contas e autenticação

- Cadastro e autenticação de usuários.
- Perfis de usuário: Organizador e Equipe.
- Senhas armazenadas com `password_hash()` e verificadas com `password_verify()`.
- Encerramento de sessão.
- Regeneração do ID da sessão após autenticação.
- Proteção CSRF nos fluxos que recebem formulários.
- Limitação de tentativas para login e solicitação de redefinição de senha.
- Recuperação de senha por token com validade limitada e envio de e-mail via SMTP/PHPMailer.

### Organização de campeonatos

- Cadastro de campeonatos pelo organizador.
- Estados do campeonato: planejado, em andamento e finalizado.
- Listagem dos campeonatos do organizador.
- Busca por nome, filtros por situação e paginação.
- Atualização automática do estado de planejado para em andamento quando a data de início chega e o organizador acessa a página inicial.
- Configurações de categoria, data de referência para idade, grupos, classificados por grupo, descrição e critérios de desempate.
- Cadastro e gerenciamento de locais para realização das partidas.
- Upload e disponibilização de regulamento em PDF.
- Exclusão e finalização de campeonatos, com verificações no fluxo de gerenciamento.

### Formatos de competição

O sistema contém suporte aos seguintes formatos:

- **Pontos corridos:** confrontos entre todos os participantes, com opção de turno e returno.
- **Fase de grupos:** distribuição das equipes em grupos e confrontos dentro de cada grupo.
- **Mata-mata:** chave eliminatória. A quantidade de equipes precisa formar uma chave compatível com potência de dois.
- **Fase de grupos + mata-mata:** fase de grupos seguida de etapa eliminatória, conforme as configurações do campeonato.

O sorteio apresenta uma prévia antes da confirmação. O gerenciamento também contempla geração de etapas seguintes, ajuste de cruzamentos e disputa de terceiro lugar conforme a configuração.

### Equipes, inscrições e atletas

- Cadastro de equipes diretamente pelo organizador.
- Atualização de nome e escudo das equipes.
- Cadastro, edição e remoção de atletas.
- Cadastro de equipes por link de inscrição.
- Definição de prazo e valor de inscrição no fluxo de inscrições.
- Envio de comprovante de pagamento quando aplicável.
- Análise de inscrições pelo organizador, com confirmação ou recusa e possibilidade de informar o motivo.
- Área para a equipe consultar seus campeonatos inscritos.
- Registro de consentimento relacionado à LGPD no formulário de inscrição.
- Validação de CPF por dígitos verificadores e exibição mascarada nas telas.
- Data de nascimento e cálculo de idade com base na data de referência do campeonato.
- Validação de categorias, incluindo categorias SUB e Veterano.
- Possibilidade de registrar justificativa e aprovar exceção de faixa etária.
- Número de camisa opcional, com validação de faixa e unicidade no time quando informado.

### Partidas e súmulas

- Criação de rodadas e partidas.
- Agendamento e edição de partidas.
- Definição de local, arbitragem, capitães e saída de bola.
- Publicação de horários para as equipes.
- Confirmação de ciência do horário pela equipe.
- Atualização do estado da partida.
- Registro de gols, cartões e outros eventos previstos na súmula.
- Edição e remoção de eventos registrados.
- Cronômetro com estado persistido no servidor.
- Controle de períodos e faltas acumulativas por equipe.
- Reabertura de partidas encerradas para correções, conforme as regras do sistema.

### Classificação e acompanhamento

- Classificação de equipes conforme os resultados registrados.
- Critérios de desempate configuráveis.
- Identificação visual das equipes classificadas.
- Visualização de grupos e chaves.
- Link público para acompanhamento do campeonato.
- Modo telão para exibição em TV ou projetor.
- Visualização de uma partida específica no telão.
- Atualização de informações do telão por requisição de dados, sem recarregar a página.
- Link compartilhável para preenchimento de súmula.

### Uploads e documentos

- Upload de escudos e emblemas nos formatos JPG, PNG e WebP, com limite de tamanho validado no servidor.
- Upload de regulamento em PDF, com limite de 10 MB.
- Armazenamento de regulamentos fora da pasta pública, com entrega por rotas da aplicação.

---

## Tecnologias utilizadas

- **PHP** — linguagem principal e implementação do backend.
- **PostgreSQL** — banco de dados relacional.
- **PDO** — acesso ao banco de dados.
- **Composer** — gerenciamento de dependências e autoload.
- **PHP-Dotenv** — carregamento de variáveis de ambiente.
- **PHPMailer** — envio de e-mails por SMTP.
- **PHPUnit** — testes automatizados.
- **HTML, CSS e JavaScript** — interface e interações no navegador.

---

## Arquitetura do projeto

O projeto utiliza uma organização inspirada no padrão MVC, com separação adicional de regras de domínio e serviços.

```text
championship-manager/
├── app/
│   ├── Controllers/    # Recebem requisições e coordenam os fluxos
│   ├── Core/           # Roteador, controller base, e-mail, segurança e uploads
│   ├── Domain/         # Regras e validações do domínio
│   ├── Models/         # Consultas e operações no banco de dados
│   ├── Services/       # Serviços que coordenam operações da aplicação
│   ├── views/          # Telas e componentes PHP
│   └── routes.php      # Definição das rotas
├── config/             # Configurações de banco e e-mail
├── database/           # Schema e migrações SQL
├── public/
│   ├── assets/         # CSS, JavaScript e imagens
│   ├── uploads/        # Arquivos públicos enviados, conforme configuração
│   ├── .htaccess       # Regras para encaminhamento de URLs
│   └── index.php       # Ponto de entrada da aplicação
├── storage/            # Arquivos armazenados fora da pasta pública
├── tests/              # Testes automatizados PHPUnit
├── .env.example        # Exemplo de variáveis de ambiente
├── composer.json
└── README.md
```

---

## Fluxo básico de uma requisição

1. A requisição chega a `public/index.php`.
2. O arquivo carrega o autoload do Composer e a conexão com o banco.
3. O roteador interpreta a URL e consulta as rotas definidas em `app/routes.php`.
4. O controller responsável valida a requisição e coordena a operação.
5. Os models realizam as operações de persistência no PostgreSQL.
6. As views apresentam os dados ao usuário.

As regras reutilizáveis de negócio ficam em `app/Domain/`, enquanto operações que coordenam etapas da aplicação podem ficar em `app/Services/`.

---

## Requisitos

- **PHP 8 ou superior**, com as extensões necessárias para PDO PostgreSQL e manipulação de arquivos.
- **Composer**.
- **PostgreSQL**.
- **Servidor web** configurado para apontar o diretório público para `public/`.
- **Serviço SMTP** para utilizar o envio de e-mails, especialmente a recuperação de senha.

---

## Instalação e configuração

### 1. Clonar o repositório

```bash
git clone [https://github.com/arturassisrf0/championship-manager.git](https://github.com/arturassisrf0/championship-manager.git)
cd championship-manager
```

### 2. Instalar as dependências

```bash
composer install
```

### 3. Configurar as variáveis de ambiente

Copie o arquivo de exemplo:

```bash
cp .env.example .env
```

No Windows, o arquivo também pode ser copiado manualmente.

Edite o `.env` com as configurações do seu ambiente:

```env
DB_HOST=localhost
DB_PORT=5432
DB_NAME=championship_manager
DB_USER=seu_usuario
DB_PASSWORD=sua_senha

MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_ENCRYPTION=none
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=nao-responda@localhost
MAIL_FROM_NAME="Championship Manager"
```

> **Atenção:** Não compartilhe o arquivo `.env` nem envie credenciais ou chaves privadas para o GitHub.

### 4. Criar o banco de dados

Crie o banco PostgreSQL:

```sql
CREATE DATABASE championship_manager;
```

Para uma instalação nova, aplique o schema:

```bash
psql -U seu_usuario -d championship_manager -f database/schema.sql
```

Se preferir, utilize uma ferramenta de administração PostgreSQL para executar o conteúdo de `database/schema.sql`.

> **Instalações existentes:** o projeto possui arquivos de migração em `database/`. A migração necessária depende da versão do banco que já está instalada. Não execute todos os arquivos indiscriminadamente: confira quais alterações já foram aplicadas e faça backup antes de atualizar.

### 5. Configurar o servidor

Configure o servidor web para utilizar `public/` como diretório público (document root). As requisições devem ser encaminhadas para `public/index.php`, conforme as regras de `public/.htaccess`.

O projeto também pode ser executado localmente com um servidor PHP de desenvolvimento, desde que o roteamento e o acesso aos arquivos estejam configurados corretamente.

> **Observação sobre a configuração atual:** `config/database.php` lê `DB_PORT`, mas a DSN PDO está atualmente fixa na porta `5432`. Se o PostgreSQL utilizar outra porta, será necessário ajustar essa implementação.

---

## Testes automatizados

O projeto possui testes PHPUnit para regras de domínio e operações específicas, incluindo:

- Validação de CPF e categorias.
- Critérios de classificação e desempate.
- Geração de chaves.
- Cronômetro e faltas acumulativas.
- Validações de cadastro.
- Perfil de usuário e status de inscrição.
- Operações de atletas e transações de equipes.

Para executar os testes:

```bash
composer install
vendor/bin/phpunit
```

Os testes automatizados não substituem a validação manual dos fluxos completos com PostgreSQL, SMTP e servidor web configurados.

---

## Segurança e cuidados de implantação

O código inclui mecanismos como:

- Hash de senhas.
- Consultas preparadas com PDO em operações de banco.
- Proteção CSRF nos fluxos aplicáveis.
- Regeneração do ID da sessão após login.
- Cookies de sessão com `HttpOnly` e `SameSite`.
- Cabeçalhos HTTP de segurança.
- Limitação de tentativas em login e recuperação de senha.
- Tokens aleatórios para links compartilhados, com armazenamento de hash no banco.
- Validação de uploads no servidor.

Antes de disponibilizar a aplicação publicamente, ainda é necessário revisar a configuração do servidor, HTTPS, permissões de diretórios, credenciais SMTP, backups e o tratamento de erros. A presença desses mecanismos no código não equivale a uma auditoria de segurança.

---

## Estado do desenvolvimento

O projeto está em desenvolvimento. O repositório contém os fluxos e módulos descritos nesta documentação, além de testes automatizados para partes das regras de negócio.

A aplicação deve ser executada e validada em um ambiente configurado para confirmar o funcionamento integrado de todos os recursos. Funcionalidades, regras e requisitos podem mudar conforme a evolução do projeto.

---

## Autor

**Artur de Assis**

- **GitHub:** [@arturassisrf0](https://github.com/arturassisrf0)
- **Repositório:** Championship Manager
```
