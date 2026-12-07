import { Module } from '@nestjs/common';
import { TypeOrmModule } from '@nestjs/typeorm';
import { JwtModule } from '@nestjs/jwt';
import { Usuario } from './entities/usuario.entity';
import { Quadra } from './entities/quadra.entity';
import { Reserva } from './entities/reserva.entity';
import { AuthModule } from './auth/auth.module';
import { QuadrasModule } from './quadras/quadras.module';
import { ReservasModule } from './reservas/reservas.module';

@Module({
  imports: [
    TypeOrmModule.forRoot({
      type: 'postgres',
      url: process.env.DATABASE_URL,
      autoLoadEntities: true,
      synchronize: false,
      ssl: process.env.DATABASE_SSL === 'true' ? { rejectUnauthorized: false } : false,
    }),
    TypeOrmModule.forFeature([Usuario, Quadra, Reserva]),
    JwtModule.register({ secret: process.env.JWT_SECRET || 'desenvolvimento-inseguro', signOptions: { expiresIn: process.env.JWT_EXPIRES_IN || '8h' } }),
    AuthModule, QuadrasModule, ReservasModule,
  ],
})
export class AppModule {}
