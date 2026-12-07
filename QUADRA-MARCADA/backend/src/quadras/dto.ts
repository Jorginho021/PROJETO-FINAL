import { IsBoolean, IsIn, IsNumber, IsOptional, IsString, Min, MinLength, MaxLength, Matches } from 'class-validator';
export class QuadraDto {
  @IsString() @MinLength(3) @MaxLength(80) nome: string;
  @IsOptional() @IsIn(['society','futsal','campo','outro']) tipo?: string;
  @IsOptional() @IsString() endereco?: string;
  @IsOptional() @IsString() descricao?: string;
  @IsNumber() @Min(0.01) precoHora: number;
  @IsOptional() @IsBoolean() ativa?: boolean;
  @IsOptional() @Matches(/^([01]\\d|2[0-3]):[0-5]\\d$/) horarioAbertura?: string;
  @IsOptional() @Matches(/^([01]\\d|2[0-3]):[0-5]\\d$/) horarioFechamento?: string;
}
