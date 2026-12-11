# Levantamento de requisitos — Quadra Marcada

## Objetivo
Sistema web para consulta de quadras Fut7, gerenciamento de disponibilidade e agendamento de reservas.

## Atores
- **Visitante:** consulta quadras e horários públicos.
- **Cliente autenticado:** realiza, acompanha e cancela suas reservas.
- **Administrador:** gerencia quadras, preços, horários e acompanha reservas.

## Requisitos funcionais
| ID | Requisito |
|---|---|
| RF01 | Permitir cadastro de cliente com nome, e-mail, telefone e senha. |
| RF02 | Permitir login e emissão de token de sessão. |
| RF03 | Diferenciar os perfis cliente e administrador. |
| RF04 | Permitir ao administrador cadastrar, consultar, editar e excluir quadras. |
| RF05 | Cadastrar tipo, endereço, descrição, preço/hora e situação da quadra. |
| RF06 | Permitir configurar horário de abertura e fechamento. |
| RF07 | Exibir quadras disponíveis para consulta. |
| RF08 | Consultar reservas por intervalo de datas. |
| RF09 | Permitir cliente autenticado solicitar uma reserva. |
| RF10 | Validar período e impedir conflitos na mesma quadra. |
| RF11 | Calcular valor total com base no preço por hora e duração. |
| RF12 | Permitir consultar os dados e o status das reservas. |
| RF13 | Permitir cancelar reserva sem apagar seu histórico. |
| RF14 | Restringir operações administrativas ao perfil administrador. |
| RF15 | Exibir mensagens de sucesso e erro na interface. |

## Requisitos não funcionais
| ID | Requisito |
|---|---|
| RNF01 | Interface responsiva para computador e celular. |
| RNF02 | API REST com NestJS e comunicação JSON/HTTP. |
| RNF03 | Persistência relacional em PostgreSQL, acessada via TypeORM. |
| RNF04 | Senhas armazenadas somente como hash bcrypt. |
| RNF05 | Rotas protegidas por JWT e autorização por perfil. |
| RNF06 | Validar e sanitizar dados recebidos no servidor. |
| RNF07 | Impedir reservas conflitantes também no banco de dados. |
| RNF08 | Manter separação entre apresentação, regras de negócio e persistência. |
| RNF09 | Automatizar testes das regras críticas com Vitest. |
| RNF10 | Configurações e segredos fornecidos por variáveis de ambiente. |
| RNF11 | Usar HTTPS em implantação pública e backups regulares do banco. |
| RNF12 | Registrar e documentar instalação, endpoints e execução. |

## Regras de negócio
1. O horário final deve ser posterior ao inicial.
2. Uma quadra inativa não recebe novas reservas.
3. Reservas confirmadas não podem se sobrepor na mesma quadra.
4. Horários adjacentes são permitidos (ex.: 10h–11h e 11h–12h).
5. O valor é calculado por preço/hora × duração.
6. Cancelar altera o status para `cancelada`, preservando o registro.
7. Novos cadastros públicos recebem perfil `cliente`; nunca podem escolher `admin`.
8. Exclusão de quadra vinculada a reservas é bloqueada.

## Critérios de aceite
- Cliente consegue registrar-se e autenticar-se.
- Usuário comum não consegue executar operações de administrador.
- Administrador consegue manter quadras e seus valores/horários.
- Cliente autenticado consegue reservar horários livres e cancelar.
- Duas reservas conflitantes na mesma quadra são rejeitadas.
- Os testes automatizados das regras principais passam.
