import { Module } from '@nestjs/common';
import { TypeOrmModule } from '@nestjs/typeorm';
import { Quadra } from '../entities/quadra.entity';
import { Reserva } from '../entities/reserva.entity';
import { QuadrasController } from './quadras.controller';
import { QuadrasService } from './quadras.service';
@Module({ imports: [TypeOrmModule.forFeature([Quadra, Reserva])], controllers: [QuadrasController], providers: [QuadrasService] })
export class QuadrasModule {}
