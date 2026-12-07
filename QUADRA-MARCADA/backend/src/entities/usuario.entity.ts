import { Entity, PrimaryGeneratedColumn, Column, CreateDateColumn, UpdateDateColumn, OneToMany } from 'typeorm';
import { Reserva } from './reserva.entity';
@Entity('usuarios')
export class Usuario {
  @PrimaryGeneratedColumn() id: number;
  @Column({ length: 120 }) nome: string;
  @Column({ unique: true, length: 190 }) email: string;
  @Column({ length: 25, nullable: true }) telefone: string;
  @Column({ name: 'senha_hash', select: false }) senhaHash: string;
  @Column({ type: 'varchar', length: 20, default: 'cliente' }) perfil: 'cliente' | 'admin';
  @CreateDateColumn({ name: 'criado_em' }) criadoEm: Date;
  @UpdateDateColumn({ name: 'atualizado_em' }) atualizadoEm: Date;
  @OneToMany(() => Reserva, reserva => reserva.usuario) reservas: Reserva[];
}
