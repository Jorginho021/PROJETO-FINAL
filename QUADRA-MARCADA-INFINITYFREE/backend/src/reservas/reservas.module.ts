import { Module } from '@nestjs/common';
import { TypeOrmModule } from '@nestjs/typeorm';
import { Reserva } from '../entities/reserva.entity';
import { Quadra } from '../entities/quadra.entity';
import { ReservasController } from './reservas.controller';
import { ReservasService } from './reservas.service';
@Module({ imports: [TypeOrmModule.forFeature([Reserva, Quadra])], controllers: [ReservasController], providers: [ReservasService] })
export class ReservasModule {}
