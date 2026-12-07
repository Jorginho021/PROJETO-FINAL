import { ConflictException, Injectable, UnauthorizedException } from '@nestjs/common';
import { InjectRepository } from '@nestjs/typeorm';
import { Repository } from 'typeorm';
import { JwtService } from '@nestjs/jwt';
import * as bcrypt from 'bcrypt';
import { Usuario } from '../entities/usuario.entity';
import { LoginDto, RegisterDto } from './dto';
@Injectable()
export class AuthService {
  constructor(@InjectRepository(Usuario) private users: Repository<Usuario>, private jwt: JwtService) {}
  async register(dto: RegisterDto) {
    const email = dto.email.toLowerCase().trim();
    if (await this.users.findOne({ where: { email } })) throw new ConflictException('Este e-mail já está cadastrado.');
    const user = this.users.create({ nome: dto.nome.trim(), email, telefone: dto.telefone, senhaHash: await bcrypt.hash(dto.senha, 12), perfil: 'cliente' });
    await this.users.save(user);
    return this.issue(user);
  }
  async login(dto: LoginDto) {
    const user = await this.users.createQueryBuilder('u').addSelect('u.senhaHash').where('u.email = :email', { email: dto.email.toLowerCase().trim() }).getOne();
    if (!user || !(await bcrypt.compare(dto.senha, user.senhaHash))) throw new UnauthorizedException('E-mail ou senha incorretos.');
    return this.issue(user);
  }
  private issue(user: Usuario) {
    const payload = { sub: user.id, id: user.id, email: user.email, perfil: user.perfil };
    return { accessToken: this.jwt.sign(payload), usuario: { id: user.id, nome: user.nome, email: user.email, perfil: user.perfil } };
  }
}
