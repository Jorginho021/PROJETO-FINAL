# Backend NestJS — Quadra Marcada

## Requisitos
- Node.js 20+
- PostgreSQL 14+
- npm

## Instalação
1. Crie um banco PostgreSQL chamado `quadra_marcada`.
2. Execute `database/schema.sql` nesse banco.
3. Entre nesta pasta `backend/`.
4. Instale dependências: `npm install`.
5. Copie `.env.example` para `.env` e ajuste `DATABASE_URL` e `JWT_SECRET`.
6. Execute `npm run start:dev`.

A API ficará em `http://localhost:3000/api`.

## Testes
- `npm test`
- `npm run test:coverage`

## Front-end existente
Na pasta principal do projeto, edite `js/config.js` e configure:
```js
const API_URL = "http://localhost:3000/api";
```
O modo demonstração continua disponível deixando `API_URL` vazio.

## Observações de segurança e escopo
- `synchronize` do TypeORM fica desativado; o esquema SQL é a fonte de estrutura do banco.
- Cadastro público cria somente clientes. Promover a conta inicial para admin deve ser feito manualmente no banco.
- Para produção, configure HTTPS, segredo JWT forte, CORS restrito, backups e política de autorização por proprietário da reserva.
- Os endpoints de leitura de reserva estão públicos para compatibilidade com a agenda atual; em produção, restringir dados pessoais e exigir autenticação.
- O front-end legado continua podendo ser executado em modo demonstração. A API NestJS é o back-end principal proposto nesta entrega.
