import { ApiProperty } from '@nestjs/swagger';
import { Type } from 'class-transformer';
import { IsNotEmpty, IsNumber, IsString, Min } from 'class-validator';

export class RechargeWalletDto {
  @ApiProperty({ example: '123456789', description: 'Client document ID' })
  @IsString()
  @IsNotEmpty()
  document: string;

  @ApiProperty({
    example: '3001234567',
    description: 'Client cellphone number',
  })
  @IsString()
  @IsNotEmpty()
  cellphone: string;

  @ApiProperty({
    example: 50000,
    description: 'Amount to recharge (min: $1)',
    minimum: 1,
  })
  @IsNumber()
  @Min(1, { message: 'Recharge amount must be at least $1' })
  @Type(() => Number)
  value: number;
}
