import { ApiProperty } from '@nestjs/swagger';
import { Type } from 'class-transformer';
import {
  IsNotEmpty,
  IsNumber,
  IsOptional,
  IsString,
  Max,
  Min,
} from 'class-validator';

export class PayDto {
  @ApiProperty({ example: '123456789', description: 'Client document ID' })
  @IsString()
  @IsNotEmpty()
  document: string;

  @ApiProperty({
    example: 10000,
    description: 'Amount to pay (min: $1, max: $50,000)',
    minimum: 1,
    maximum: 50000,
  })
  @IsNumber()
  @Min(1, { message: 'Payment amount must be at least $1' })
  @Max(50000, { message: 'Payment amount cannot exceed $50,000' })
  @Type(() => Number)
  amount: number;

  @ApiProperty({
    example: 'Test purchase',
    description: 'Payment description',
    required: false,
  })
  @IsString()
  @IsOptional()
  description?: string;
}
