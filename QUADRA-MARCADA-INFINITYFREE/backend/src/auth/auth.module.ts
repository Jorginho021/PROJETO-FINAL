import { Module } from '@nestjs/common';
import { TypeOrmModule } from '@nestjs/typeorm';
import { JwtModule } from '@nestjs/jwt';
import { Usuario } from '../entities/usuario.entity';
import { AuthController } from './auth.controller';
import { AuthService } from './auth.service';
@Module({ imports: [TypeOrmModule.forFeature([Usuario]), JwtModule.register({ secret: process.env.JWT_SECRET || 'desenvolvimento-inseguro', signOptions: { expiresIn: process.env.JWT_EXPIRES_IN || '8h' } })], controllers: [AuthController], providers: [AuthService] })
export class AuthModule {}
