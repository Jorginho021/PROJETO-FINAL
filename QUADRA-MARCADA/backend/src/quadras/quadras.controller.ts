import { Body, Controller, Delete, Get, Param, ParseIntPipe, Patch, Post, UseGuards } from '@nestjs/common';
import { JwtAuthGuard } from '../common/jwt-auth.guard';
import { AdminGuard } from '../common/roles.guard';
import { QuadrasService } from './quadras.service';
import { QuadraDto } from './dto';
@Controller('quadras')
export class QuadrasController {
  constructor(private service: QuadrasService) {}
  @Get() listar() { return this.service.listar(); }
  @Get(':id') buscar(@Param('id', ParseIntPipe) id: number) { return this.service.buscar(id); }
  @UseGuards(JwtAuthGuard, AdminGuard) @Post() criar(@Body() dto: QuadraDto) { return this.service.criar(dto); }
  @UseGuards(JwtAuthGuard, AdminGuard) @Patch(':id') alterar(@Param('id', ParseIntPipe) id: number, @Body() dto: Partial<QuadraDto>) { return this.service.alterar(id, dto); }
  @UseGuards(JwtAuthGuard, AdminGuard) @Delete(':id') excluir(@Param('id', ParseIntPipe) id: number) { return this.service.excluir(id); }
}
