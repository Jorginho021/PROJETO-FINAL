import { Entity, PrimaryGeneratedColumn, Column, ManyToOne, JoinColumn, CreateDateColumn, UpdateDateColumn, Index } from 'typeorm';
import { Quadra } from './quadra.entity';
import { Usuario } from './usuario.entity';
@Entity('reservas')
@Index('idx_reservas_quadra_periodo', ['quadraId', 'status', 'inicio', 'fim'])
export class Reserva {
  @PrimaryGeneratedColumn() id: number;
  @Column({ name: 'quadra_id' }) quadraId: number;
  @Column({ name: 'usuario_id', nullable: true }) usuarioId: number;
  @Column({ name: 'nome_cliente', length: 120 }) nomeCliente: string;
  @Column({ name: 'telefone', length: 25 }) telefone: string;
  @Column({ type: 'timestamptz' }) inicio: Date;
  @Column({ type: 'timestamptz' }) fim: Date;
  @Column({ name: 'valor_total', type: 'numeric', precision: 10, scale: 2 }) valorTotal: string;
  @Column({ type: 'varchar', length: 20, default: 'confirmada' }) status: 'confirmada' | 'cancelada';
  @ManyToOne(() => Quadra, quadra => quadra.reservas, { onDelete: 'RESTRICT' })
  @JoinColumn({ name: 'quadra_id' }) quadra: Quadra;
  @ManyToOne(() => Usuario, usuario => usuario.reservas, { nullable: true, onDelete: 'SET NULL' })
  @JoinColumn({ name: 'usuario_id' }) usuario: Usuario;
  @CreateDateColumn({ name: 'criado_em' }) criadoEm: Date;
  @UpdateDateColumn({ name: 'atualizado_em' }) atualizadoEm: Date;
}
