import { ApiProperty } from '@nestjs/swagger';
import {
  IsEmail,
  IsNotEmpty,
  IsString,
  Matches,
  MaxLength,
  MinLength,
} from 'class-validator';

export class RegisterClientDto {
  @ApiProperty({
    example: '123456789',
    description: 'Client document ID (6-12 numeric digits)',
    minLength: 6,
    maxLength: 12,
    pattern: '^[0-9]+$',
  })
  @IsString()
  @IsNotEmpty()
  @MinLength(6, { message: 'Document must be at least 6 digits' })
  @MaxLength(12, { message: 'Document cannot exceed 12 digits' })
  @Matches(/^[0-9]+$/, { message: 'Document must contain only numbers' })
  document: string;

  @ApiProperty({ example: 'Juan Perez', description: 'Client full name' })
  @IsString()
  @IsNotEmpty()
  @MinLength(3)
  name: string;

  @ApiProperty({
    example: 'juan.perez@example.com',
    description: 'Client email address',
  })
  @IsEmail()
  @IsNotEmpty()
  email: string;

  @ApiProperty({
    example: '3001234567',
    description: 'Client cellphone number (10 numeric digits)',
    minLength: 10,
    maxLength: 10,
    pattern: '^[0-9]{10}$',
  })
  @IsString()
  @IsNotEmpty()
  @MinLength(10, { message: 'Cellphone must be exactly 10 digits' })
  @MaxLength(10, { message: 'Cellphone must be exactly 10 digits' })
  @Matches(/^[0-9]{10}$/, {
    message: 'Cellphone must be exactly 10 numeric digits',
  })
  cellphone: string;
}
