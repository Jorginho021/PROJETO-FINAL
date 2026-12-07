import { IsEmail, IsOptional, IsString, MinLength, MaxLength, Matches } from 'class-validator';
export class RegisterDto {
  @IsString() @MinLength(3) @MaxLength(120) nome: string;
  @IsEmail() email: string;
  @IsOptional() @IsString() @MaxLength(25) telefone?: string;
  @IsString() @MinLength(8) senha: string;
}
export class LoginDto {
  @IsEmail() email: string;
  @IsString() senha: string;
}
