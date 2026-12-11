# API REST

Prefixo local: `http://localhost:3000/api`

| Método | Endpoint | Acesso | Função |
|---|---|---|---|
| POST | `/auth/registrar` | Público | Cadastro de cliente |
| POST | `/auth/login` | Público | Login |
| GET | `/quadras` | Público | Listar quadras |
| GET | `/quadras/:id` | Público | Consultar quadra |
| POST | `/quadras` | Admin | Criar quadra |
| PATCH | `/quadras/:id` | Admin | Editar quadra |
| DELETE | `/quadras/:id` | Admin | Excluir quadra |
| GET | `/reservas?de=&ate=` | Público | Consultar agenda |
| GET | `/reservas/:id` | Público | Consultar reserva |
| POST | `/reservas` | Cliente autenticado | Criar reserva |
| PATCH | `/reservas/:id` | Cliente autenticado | Editar reserva |
| PATCH | `/reservas/:id/cancelar` | Cliente autenticado | Cancelar reserva |

Para rotas protegidas enviar `Authorization: Bearer <accessToken>`.

## Exemplos

Cadastro:
```json
{"nome":"Cliente Exemplo","email":"cliente@exemplo.com","telefone":"51999999999","senha":"SenhaSegura123"}
```
Login:
```json
{"email":"cliente@exemplo.com","senha":"SenhaSegura123"}
```
Quadra (administrador):
```json
{"nome":"Quadra Central","tipo":"society","precoHora":120,"ativa":true,"horarioAbertura":"08:00","horarioFechamento":"23:00"}
```
Reserva:
```json
{"quadraId":1,"nomeCliente":"Cliente Exemplo","telefone":"51999999999","inicio":"2026-12-10T18:00:00.000Z","fim":"2026-12-10T19:00:00.000Z"}
```

O primeiro usuário registrado é cliente por segurança. Para criar o administrador inicial, atualize manualmente o campo `perfil` para `admin` no banco, após o cadastro.
