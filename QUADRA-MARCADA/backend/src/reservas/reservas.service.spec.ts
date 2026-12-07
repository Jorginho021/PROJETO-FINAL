import { describe, it, expect, vi } from 'vitest';
import { ConflictException, BadRequestException } from '@nestjs/common';
import { ReservasService } from './reservas.service';

describe('ReservasService - regras de agenda', () => {
  const quadra = { id: 1, ativa: true, precoHora: '100.00' };
  function service(conflito: any = null) {
    const qb: any = {
      where: vi.fn().mockReturnThis(), andWhere: vi.fn().mockReturnThis(),
      getOne: vi.fn().mockResolvedValue(conflito)
    };
    const repo: any = {
      createQueryBuilder: vi.fn().mockReturnValue(qb),
      create: vi.fn(x => x), save: vi.fn(async x => x),
      findOne: vi.fn(async () => ({ id: 9, status: 'confirmada', quadra })),
    };
    const quadras: any = { findOne: vi.fn(async () => quadra) };
    return { sut: new ReservasService(repo, quadras), repo, qb };
  }
  const dto = { quadraId: 1, nomeCliente: 'Cliente Teste', telefone: '51999999999', inicio: '2026-12-10T10:00:00.000Z', fim: '2026-12-10T11:00:00.000Z' };
  it('calcula o valor pela duração e preço da quadra', async () => {
    const { sut, repo } = service();
    await sut.criar(dto, 3);
    expect(repo.save).toHaveBeenCalledWith(expect.objectContaining({ valorTotal: '100.00', usuarioId: 3 }));
  });
  it('bloqueia sobreposição de horários', async () => {
    const { sut } = service({ id: 5 });
    await expect(sut.criar(dto)).rejects.toBeInstanceOf(ConflictException);
  });
  it('rejeita horário final anterior ao inicial', async () => {
    const { sut } = service();
    await expect(sut.criar({ ...dto, fim: dto.inicio })).rejects.toBeInstanceOf(BadRequestException);
  });
  it('cancela reserva sem apagar o histórico', async () => {
    const { sut, repo } = service();
    const result = await sut.cancelar(9);
    expect(result.status).toBe('cancelada');
    expect(repo.save).toHaveBeenCalled();
  });
});
