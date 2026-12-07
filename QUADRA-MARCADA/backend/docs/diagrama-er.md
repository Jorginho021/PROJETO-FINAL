# Modelo Entidade-Relacionamento

```mermaid
erDiagram
  USUARIOS ||--o{ RESERVAS : realiza
  QUADRAS ||--o{ RESERVAS : recebe
  USUARIOS {
    int id PK
    varchar nome
    varchar email UK
    varchar telefone
    varchar senha_hash
    varchar perfil
  }
  QUADRAS {
    int id PK
    varchar nome UK
    varchar tipo
    varchar endereco
    text descricao
    decimal preco_hora
    boolean ativa
    time horario_abertura
    time horario_fechamento
  }
  RESERVAS {
    int id PK
    int quadra_id FK
    int usuario_id FK
    varchar nome_cliente
    varchar telefone
    timestamptz inicio
    timestamptz fim
    decimal valor_total
    varchar status
  }
```

**Relacionamentos:** um usuário pode realizar várias reservas; cada reserva pertence a uma quadra; uma quadra pode receber várias reservas. O usuário de uma reserva pode ficar nulo quando uma conta for removida, mantendo o histórico.
