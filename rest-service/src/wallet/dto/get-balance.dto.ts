import { ApiProperty } from '@nestjs/swagger';
import { IsNotEmpty, IsString } from 'class-validator';

export class GetBalanceDto {
  @ApiProperty({ example: '123456789', description: 'Client document ID', required: true })
  @IsString()
  @IsNotEmpty()
  document: string;

  @ApiProperty({
    example: '3001234567',
    description: 'Client cellphone number',
    required: true,
  })
  @IsString()
  @IsNotEmpty()
  cellphone: string;
}
