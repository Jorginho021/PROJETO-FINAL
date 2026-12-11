# Quadra Marcada

Sistema web demonstrativo para cadastrar quadras esportivas e administrar reservas.

## 1. Requisitos

- Hospedagem com PHP 8.1+ e MySQL/MariaDB, extensão PDO MySQL habilitada.

- Visual Studio Code.
- Navegador atualizado (Chrome, Edge ou Firefox).
- Extensão Live Server no VS Code (recomendada).
- PHP e MySQL para executar a versão completa.

### Publicar no InfinityFree

1. No painel InfinityFree, crie um banco em **MySQL Databases** e confira o host, nome do banco, usuário e senha exibidos. O host não é `localhost`.
2. Abra `config/database.local.php` e informe a senha atual do MySQL no campo `password`. Host, banco e usuário já estão preenchidos com os dados de conexão disponíveis; se o painel mostrar valores diferentes, substitua-os pelos valores atuais do painel. Deixe `base_url` vazio se os arquivos ficarem diretamente em `htdocs`.
3. No phpMyAdmin, selecione o banco recém-criado e importe `database.sql` uma única vez.
4. Envie **todo o conteúdo que está dentro da pasta `QUADRA-MARCADA`** diretamente para `htdocs`, mantendo a estrutura de pastas e os arquivos `.htaccess`. Não envie a pasta externa `QUADRA-MARCADA-COMPLETO`.
5. No painel, selecione PHP 8.1 ou superior, se disponível. A aplicação usa PHP 8.1+ e MySQL com PDO. A pasta `backend/` contém uma API separada em NestJS/PostgreSQL, não utilizada pela versão PHP e bloqueada para acesso direto na hospedagem compartilhada.
6. Abra seu domínio. A página inicial é `index.php`. Acesse **Entrar** e clique em **Configurar o primeiro administrador**. Depois de criar o administrador, cadastre uma quadra antes de testar o aluguel público.

**Banco que já possui tabelas do projeto:** não reimporte `database.sql`. Execute somente as migrações `database-migration-*.sql` que ainda não foram aplicadas. Não execute a mesma migração duas vezes.

**Segurança:** `config/database.local.php` contém a senha do banco. Não o publique em repositórios. Os diretórios `config/`, `includes/` e `backend/`, além dos arquivos SQL e de documentação, estão protegidos contra acesso direto.

## 2. Demonstração estática

1. Extraia a pasta `QUADRA-MARCADA`.
2. Abra a pasta no VS Code.
3. Instale a extensão **Live Server**, caso ainda não tenha.
4. Clique com o botão direito em `index.html`.
5. Escolha **Open with Live Server**.

Essa demonstração salva os dados no `localStorage` do navegador. Para a aplicação PHP, use um servidor com PHP/MySQL, importe `database.sql`, configure o acesso ao banco e abra a raiz do site. A página inicial pública é `index.php`; o painel administrativo fica em `painel.php` após o login.

## 3. Organização dos arquivos

- `index.html`: estrutura da página, menus, formulários e áreas de listagem.
- `css/style.css`: cores, espaçamentos, cartões, botões e adaptação para telas pequenas.
- `index.php`: página inicial com os caminhos para aluguel, proprietários e administração.
- `alugar.php`: reserva pública de uma quadra disponível, sem criar conta.
- `painel.php`: visão geral restrita a usuários autenticados.
- `assets/css/style.css`: estilos compartilhados pelas páginas PHP.
- `assets/css/pages/`: estilos específicos da página inicial, aluguel, painel, quadras, reservas, usuários, pagamentos, relatórios e autenticação.
- `cadastro.php`: solicita uma conta de operador; um administrador precisa aprová-la antes do acesso.
- `database-migration-cadastro.sql` e `database-migration-aluguel-publico.sql`: atualizações para bancos que já existiam.
- `config/database.local.example.php`: modelo de configuração privada para hospedagem.
- `js/config.js`: endereço da API. Vazio significa modo demonstração.
- `js/demo.js`: simulação da API com armazenamento local e regras de validação.
- `js/api.js`: camada que centraliza as operações de comunicação.
- `js/app.js`: comportamento da tela, eventos, formulários, listagens e navegação.

### Migrações do banco de dados

Em uma instalação nova, `database.sql` cria as colunas necessárias. Se o banco já existia, selecione-o no phpMyAdmin e execute uma vez cada migração: [`database-migration-cadastro.sql`](./database-migration-cadastro.sql) e [`database-migration-aluguel-publico.sql`](./database-migration-aluguel-publico.sql). Cadastros de proprietários ficam pendentes até um administrador aprová-los na tela **Usuários**.

Reservas públicas feitas em `alugar.php` são confirmadas imediatamente; o pagamento fica pendente e deve ser combinado diretamente com a quadra. O nome e telefone do cliente aparecem na agenda administrativa.

## 4. Funcionalidades implementadas

### Quadras
- Cadastrar nome, tipo, preço por hora e disponibilidade.
- Listar quadras cadastradas.
- Editar os dados de uma quadra.
- Excluir quadras sem reservas vinculadas.
- Impedir nomes repetidos (no modo demonstração).

### Reservas
- Selecionar uma quadra disponível.
- Informar cliente, telefone, início e fim.
- Permitir que clientes reservem publicamente sem criar conta.
- Calcular o valor pelo preço por hora e impedir conflitos de horário.
- Listar reservas por dia ou semana.
- Editar e excluir reservas.
- Impedir horário final anterior ou igual ao inicial.
- Impedir sobreposição de reservas na mesma quadra.
- Impedir reserva em quadra indisponível.

## 5. Testes manuais sugeridos

1. Cadastre uma quadra Society com preço 100.
2. Cadastre uma segunda quadra Futsal com preço 80.
3. Faça uma reserva na primeira quadra.
4. Tente criar outra reserva na mesma quadra com horário sobreposto: o sistema deve bloquear.
5. Crie uma reserva na segunda quadra no mesmo horário: deve permitir.
6. Edite uma reserva e altere o horário.
7. Exclua uma reserva.
8. Tente excluir uma quadra que ainda possui reserva: o sistema deve bloquear.
9. Marque uma quadra como indisponível e confira se ela não aparece como opção selecionável para novas reservas.
10. Atualize a página e confirme que os dados continuam no navegador.

### Fluxos do portal PHP

1. Acesse a página inicial e escolha **Quero alugar**.
2. Faça uma reserva futura para uma quadra disponível e confira o contato na agenda administrativa.
3. Tente reservar o mesmo horário novamente; o sistema deve impedir o conflito.
4. Envie um cadastro de proprietário e aprove-o na tela **Usuários** antes de tentar entrar.

## 6. Integração com back-end

Por padrão, `API_URL` em `js/config.js` está vazio e o projeto usa o modo demonstração.

Para integrar um servidor, configure a URL base e implemente os endpoints abaixo:

| Método | Rota | Finalidade |
|---|---|---|
| GET | `/quadras` | Listar quadras |
| GET | `/quadras/:id` | Consultar uma quadra |
| POST | `/quadras` | Cadastrar uma quadra |
| PATCH | `/quadras/:id` | Alterar uma quadra |
| DELETE | `/quadras/:id` | Excluir uma quadra |
| GET | `/reservas?de=...&ate=...` | Listar reservas do intervalo |
| GET | `/reservas/:id` | Consultar uma reserva |
| POST | `/reservas` | Cadastrar uma reserva |
| PATCH | `/reservas/:id` | Alterar uma reserva |
| DELETE | `/reservas/:id` | Excluir uma reserva |

O servidor deve validar novamente todos os dados, principalmente conflitos de horário. Validação feita apenas no navegador não protege um sistema real.

## 7. Limitações importantes

- O modo demonstração salva dados somente no navegador e dispositivo utilizados.
- Não existe banco de dados remoto incluído neste pacote.
- A integração real depende de um back-end que implemente os endpoints descritos.
- A lista de exigências/rubrica do professor não estava junto do arquivo de código recebido. Portanto, este pacote organiza e amplia o sistema existente, mas a conformidade com cada item da atividade precisa ser comparada com as orientações do professor.
