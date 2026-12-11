import { Body, Controller, Get, Param, ParseIntPipe, Patch, Post, Query, Req, UseGuards } from '@nestjs/common';
import { JwtAuthGuard } from '../common/jwt-auth.guard';
import { ReservasService } from './reservas.service';
import { ReservaDto } from './dto';
@Controller('reservas')
export class ReservasController {
  constructor(private service: ReservasService) {}
  @Get() listar(@Query('de') de?: string, @Query('ate') ate?: string) { return this.service.listar(de, ate); }
  @Get(':id') buscar(@Param('id', ParseIntPipe) id: number) { return this.service.buscar(id); }
  @UseGuards(JwtAuthGuard) @Post() criar(@Body() dto: ReservaDto, @Req() req: any) { return this.service.criar(dto, req.user.id); }
  @UseGuards(JwtAuthGuard) @Patch(':id') alterar(@Param('id', ParseIntPipe) id: number, @Body() dto: ReservaDto) { return this.service.alterar(id, dto); }
  @UseGuards(JwtAuthGuard) @Patch(':id/cancelar') cancelar(@Param('id', ParseIntPipe) id: number) { return this.service.cancelar(id); }
}
