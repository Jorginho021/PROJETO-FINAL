# FUT7 Arena

Sistema de gestão de quadras, reservas e pagamentos feito em PHP 8.2+, MySQL, PDO, HTML, CSS e JavaScript. Não utiliza Node.js, TypeScript ou PostgreSQL.

## Funcionalidades

- Autenticação por sessão, senha com `password_hash()`/`password_verify()`, proteção CSRF e criação segura do primeiro administrador.
- Cadastro, edição e exclusão de usuários. Somente administradores gerenciam a equipe; o último administrador e usuários com reservas vinculadas não podem ser removidos.
- Cadastro, edição, disponibilidade e exclusão de quadras.
- Reservas por quadra, responsável, data e horário; agenda diária e semanal; edição e cancelamento.
- Prevenção de sobreposição na mesma quadra com transação e bloqueio da linha da quadra. Reservas canceladas não bloqueiam horários.
- Cálculo do preço proporcional à duração e ao preço por hora. Cada reserva cria um pagamento pendente automaticamente.
- Pagamentos pendentes/pagos, totais, histórico e relatórios por período com exportação CSV.
- Layout responsivo, formulários validados no servidor, consultas preparadas e mensagens de retorno.

## Requisitos

- XAMPP com PHP 8.2 ou superior e MySQL/MariaDB.
- Extensões PHP `pdo_mysql` e `mbstring` habilitadas.
- Navegador moderno.

## Instalação no XAMPP

1. Inicie os módulos **Apache** e **MySQL** no painel do XAMPP.
2. Copie a pasta `fut7` deste projeto para `C:\xampp\htdocs\fut7`. O arquivo principal deve ficar em `C:\xampp\htdocs\fut7\index.php`.
3. Abra `http://localhost/phpmyadmin/`, crie (ou selecione) o banco `fut7_db`, escolha a opção **Importar**, selecione `database.sql` e execute. O script também cria o banco caso ainda não exista.
4. A conexão PDO usa estas configurações locais padrão: servidor `127.0.0.1`, porta `3306`, banco `fut7_db`, usuário `root` e senha vazia (padrão do XAMPP). Se sua instalação tiver credenciais diferentes, defina antes de iniciar o Apache as variáveis de ambiente `FUT7_DB_HOST`, `FUT7_DB_PORT`, `FUT7_DB_NAME`, `FUT7_DB_USER` e `FUT7_DB_PASSWORD`, e reinicie o Apache. A aplicação não guarda uma senha de banco no código.
5. Se o PHP não reconhecer `pdo_mysql` ou `mbstring`, abra `C:\xampp\php\php.ini`, habilite `extension=pdo_mysql` e `extension=mbstring` (remova `;` no início, se houver) e reinicie o Apache.
6. Acesse `http://localhost/fut7/`. No primeiro acesso, crie o administrador com um e-mail válido e uma senha de pelo menos 10 caracteres. O cadastro inicial fica indisponível assim que existir um usuário.

## Configuração da conexão

O arquivo `config/database.php` cria uma conexão PDO MySQL com `utf8mb4`, exceções habilitadas e prepared statements nativos. Os valores padrão são adequados para o XAMPP local. Para outros ambientes, configure as variáveis de ambiente descritas acima e mantenha os segredos fora do repositório.

O caminho base padrão é `/fut7`. Para outro caminho, defina `FUT7_BASE_URL` antes de iniciar o Apache, por exemplo `/meu-projeto`.

## Versionamento com Git e GitHub

Para manter este projeto em um repositório separado, abra o terminal dentro da pasta `fut7` e execute:

```bash
git init
git add .
git commit -m "Cria sistema de gestão FUT7"
git branch -M main
git remote add origin https://github.com/<usuario>/<repositorio>.git
git push -u origin main
```

Crie antes um repositório vazio no GitHub e substitua os marcadores pela URL do seu repositório. O `.gitignore` evita versionar arquivos locais de configuração, logs e dependências.

## Uso

- Cadastre as quadras com preço por hora e disponibilidade.
- Cadastre usuários da equipe; defina o perfil de administrador apenas para quem deve gerenciar usuários.
- Crie reservas futuras. O responsável precisa ser um usuário já cadastrado.
- Horários só se sobrepõem quando pertencem à mesma quadra; o horário final de uma reserva pode coincidir com o início da próxima.
- Marque pagamentos como pagos na tela **Pagamentos**. Cancelar uma reserva libera o horário e mantém o pagamento no histórico para auditoria.
- Filtre a tela **Relatórios** por datas e exporte os resultados em CSV.

## Segurança e limitações conhecidas

- Páginas operacionais exigem sessão autenticada; a administração de usuários é restrita ao perfil administrador.
- Operações de escrita usam token CSRF e prepared statements. Os dados são validados no servidor e a saída HTML é escapada.
- O primeiro administrador é criado pelo formulário `setup_admin.php`, disponível somente enquanto a tabela de usuários estiver vazia.
- Uma quadra com reservas ou um usuário associado a reservas não pode ser excluído por integridade referencial; deixe a quadra indisponível ou edite o cadastro do usuário.
- O projeto foi estruturado para uso local/estudo em XAMPP. Para publicação na internet, configure HTTPS, credenciais restritas no MySQL, backups e política de retenção de dados.

## Testes

O ambiente de desenvolvimento usado para gerar este projeto não tem `php` no PATH nem uma base MySQL disponível. Portanto, os fluxos de navegador e operações PDO devem ser validados na instalação local seguindo os passos acima. Não foi possível confirmar transações e conflitos contra um servidor MySQL nesta máquina.
