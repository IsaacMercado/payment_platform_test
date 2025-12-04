import { ApiProperty } from '@nestjs/swagger';
import { IsNotEmpty, IsNumber, IsOptional, IsString, Min } from 'class-validator';

export class PayDto {
  @ApiProperty({ example: '123456789', description: 'Client document ID' })
  @IsString()
  @IsNotEmpty()
  document: string;

  @ApiProperty({ example: 10000, description: 'Amount to pay', minimum: 1 })
  @IsNumber()
  @Min(1)
  amount: number;

  @ApiProperty({ example: 'Test purchase', description: 'Payment description', required: false })
  @IsString()
  @IsOptional()
  description?: string;
}
