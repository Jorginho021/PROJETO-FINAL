# Entrega complementar — Quadra Marcada

O ZIP original continha uma interface funcional em modo demonstração (HTML/CSS/JS), módulos PHP legados e um SQL MySQL. Não continha API NestJS, banco PostgreSQL/TypeORM ou testes Vitest executáveis. Para atender à lista de requisitos, foi acrescentada a pasta `backend/` com API NestJS, entidades TypeORM, esquema PostgreSQL, autenticação JWT, autorização por perfil, gestão de quadras, reservas com bloqueio de conflito, cancelamento, documentação de requisitos, diagrama ER e testes Vitest.

## Itens contemplados nesta complementação
- Requisitos funcionais e não funcionais: `backend/docs/requisitos.md`
- Diagrama ER: `backend/docs/diagrama-er.md`
- PostgreSQL e TypeORM: `backend/database/schema.sql` e `backend/src/entities`
- API NestJS: `backend/src`
- Cadastro/login: `backend/src/auth`
- CRUD administrativo de quadras: `backend/src/quadras`
- Horários e valores: campos da quadra e cálculo da reserva
- Consulta de quadras/agenda: endpoints GET
- Reserva e bloqueio de conflitos: `backend/src/reservas`
- Acompanhamento/cancelamento: consulta e endpoint `/cancelar`
- Front-end: interface existente em `index.html`, `css/` e `js/`
- Integração: `js/api.js` e configuração em `js/config.js`
- Testes: `backend/src/reservas/reservas.service.spec.ts`

## Importante
A implementação foi adicionada ao projeto sem apagar a versão PHP/HTML anterior. A API precisa ser instalada e executada com Node.js e PostgreSQL conforme `backend/README.md`. A interface atual foi originalmente criada para o modo demonstração e precisa de uma etapa de integração visual de login/perfil para consumir todo o fluxo autenticado; os endpoints e contratos da API já estão documentados. Os testes foram criados, mas precisam ser executados no ambiente com dependências instaladas.
