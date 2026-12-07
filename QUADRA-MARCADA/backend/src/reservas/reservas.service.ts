import { BadRequestException, ConflictException, Injectable, NotFoundException } from '@nestjs/common';
import { InjectRepository } from '@nestjs/typeorm';
import { Between, Repository } from 'typeorm';
import { Reserva } from '../entities/reserva.entity';
import { Quadra } from '../entities/quadra.entity';
import { ReservaDto } from './dto';
@Injectable()
export class ReservasService {
  constructor(@InjectRepository(Reserva) private repo: Repository<Reserva>, @InjectRepository(Quadra) private quadras: Repository<Quadra>) {}
  listar(de?: string, ate?: string) {
    const qb = this.repo.createQueryBuilder('r').leftJoinAndSelect('r.quadra','q').orderBy('r.inicio','ASC');
    if (de) qb.andWhere('r.fim > :de', { de });
    if (ate) qb.andWhere('r.inicio < :ate', { ate });
    return qb.getMany();
  }
  async buscar(id: number) { const r = await this.repo.findOne({ where: { id }, relations: { quadra: true } }); if (!r) throw new NotFoundException('Reserva não encontrada.'); return r; }
  private async validar(dto: ReservaDto, ignorarId?: number) {
    const inicio = new Date(dto.inicio), fim = new Date(dto.fim);
    if (!Number.isFinite(+inicio) || !Number.isFinite(+fim) || fim <= inicio) throw new BadRequestException('O horário final deve ser posterior ao inicial.');
    const q = await this.quadras.findOne({ where: { id: dto.quadraId } });
    if (!q || !q.ativa) throw new BadRequestException('Quadra inexistente ou indisponível.');
    const conflito = await this.repo.createQueryBuilder('r')
      .where('r.quadra_id = :quadraId', { quadraId: dto.quadraId })
      .andWhere('r.status = :status', { status: 'confirmada' })
      .andWhere('r.inicio < :fim AND r.fim > :inicio', { inicio, fim })
      .andWhere(ignorarId ? 'r.id <> :ignorarId' : '1=1', ignorarId ? { ignorarId } : {})
      .getOne();
    if (conflito) throw new ConflictException('Já existe uma reserva nesse horário para esta quadra.');
    const horas = (+fim - +inicio) / 3600000;
    return { q, inicio, fim, valor: (Number(q.precoHora) * horas).toFixed(2) };
  }
  async criar(dto: ReservaDto, usuarioId?: number) {
    const v = await this.validar(dto);
    const reserva = this.repo.create({ ...dto, usuarioId: usuarioId || null, inicio: v.inicio, fim: v.fim, valorTotal: v.valor, status: 'confirmada' });
    return this.repo.save(reserva);
  }
  async alterar(id: number, dto: ReservaDto) {
    const r = await this.buscar(id); if (r.status === 'cancelada') throw new BadRequestException('Não é possível editar uma reserva cancelada.');
    const v = await this.validar(dto, id); Object.assign(r, dto, { inicio: v.inicio, fim: v.fim, valorTotal: v.valor }); return this.repo.save(r);
  }
  async cancelar(id: number) { const r = await this.buscar(id); if (r.status === 'cancelada') return r; r.status = 'cancelada'; return this.repo.save(r); }
}
