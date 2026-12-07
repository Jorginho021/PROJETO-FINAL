import { IsDateString, IsInt, IsOptional, IsString, MinLength, MaxLength, Min } from 'class-validator';
export class ReservaDto {
  @IsInt() @Min(1) quadraId: number;
  @IsString() @MinLength(3) @MaxLength(120) nomeCliente: string;
  @IsString() @MinLength(8) @MaxLength(25) telefone: string;
  @IsDateString() inicio: string;
  @IsDateString() fim: string;
}
