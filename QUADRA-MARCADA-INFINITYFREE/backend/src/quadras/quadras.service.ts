import { ConflictException, Injectable, NotFoundException } from '@nestjs/common';
import { InjectRepository } from '@nestjs/typeorm';
import { Repository } from 'typeorm';
import { Quadra } from '../entities/quadra.entity';
import { Reserva } from '../entities/reserva.entity';
import { QuadraDto } from './dto';
@Injectable()
export class QuadrasService {
  constructor(@InjectRepository(Quadra) private repo: Repository<Quadra>, @InjectRepository(Reserva) private reservas: Repository<Reserva>) {}
  listar() { return this.repo.find({ order: { nome: 'ASC' } }); }
  async buscar(id: number) { const q = await this.repo.findOne({ where: { id } }); if (!q) throw new NotFoundException('Quadra não encontrada.'); return q; }
  async criar(dto: QuadraDto) { if (await this.repo.findOne({ where: { nome: dto.nome } })) throw new ConflictException('Já existe uma quadra com esse nome.'); return this.repo.save(this.repo.create(dto)); }
  async alterar(id: number, dto: Partial<QuadraDto>) { const q = await this.buscar(id); Object.assign(q, dto); return this.repo.save(q); }
  async excluir(id: number) { const q = await this.buscar(id); if (await this.reservas.exist({ where: { quadraId: id } })) throw new ConflictException('A quadra possui reservas vinculadas.'); await this.repo.remove(q); }
}
