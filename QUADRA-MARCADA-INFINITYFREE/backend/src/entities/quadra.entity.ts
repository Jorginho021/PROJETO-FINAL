import { Entity, PrimaryGeneratedColumn, Column, CreateDateColumn, UpdateDateColumn, OneToMany } from 'typeorm';
import { Reserva } from './reserva.entity';
@Entity('quadras')
export class Quadra {
  @PrimaryGeneratedColumn() id: number;
  @Column({ length: 80, unique: true }) nome: string;
  @Column({ length: 30, default: 'society' }) tipo: string;
  @Column({ length: 255, nullable: true }) endereco: string;
  @Column({ type: 'text', nullable: true }) descricao: string;
  @Column({ name: 'preco_hora', type: 'numeric', precision: 10, scale: 2 }) precoHora: string;
  @Column({ default: true }) ativa: boolean;
  @Column({ name: 'horario_abertura', type: 'time', default: '08:00' }) horarioAbertura: string;
  @Column({ name: 'horario_fechamento', type: 'time', default: '23:00' }) horarioFechamento: string;
  @CreateDateColumn({ name: 'criado_em' }) criadoEm: Date;
  @UpdateDateColumn({ name: 'atualizado_em' }) atualizadoEm: Date;
  @OneToMany(() => Reserva, reserva => reserva.quadra) reservas: Reserva[];
}
