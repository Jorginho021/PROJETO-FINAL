# Quadra Marcada

Sistema web demonstrativo para cadastrar quadras esportivas e administrar reservas.

## 1. Requisitos

- Visual Studio Code.
- Navegador atualizado (Chrome, Edge ou Firefox).
- Extensão Live Server no VS Code (recomendada).

## 2. Como executar

1. Extraia a pasta `QUADRA-MARCADA`.
2. Abra a pasta no VS Code.
3. Instale a extensão **Live Server**, caso ainda não tenha.
4. Clique com o botão direito em `index.html`.
5. Escolha **Open with Live Server**.

O sistema inicia em modo demonstração. Os dados são armazenados no `localStorage` do navegador usado para abrir o projeto.

## 3. Organização dos arquivos

- `index.html`: estrutura da página, menus, formulários e áreas de listagem.
- `css/style.css`: cores, espaçamentos, cartões, botões e adaptação para telas pequenas.
- `assets/css/style.css`: estilos compartilhados pelas páginas PHP.
- `assets/css/pages/`: estilos específicos do painel, quadras, reservas, usuários, pagamentos, relatórios e autenticação.
- `js/config.js`: endereço da API. Vazio significa modo demonstração.
- `js/demo.js`: simulação da API com armazenamento local e regras de validação.
- `js/api.js`: camada que centraliza as operações de comunicação.
- `js/app.js`: comportamento da tela, eventos, formulários, listagens e navegação.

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
