import { ApiProperty } from '@nestjs/swagger';
import { IsEmail, IsNotEmpty, IsString, MinLength } from 'class-validator';

export class RegisterClientDto {
  @ApiProperty({ example: '123456789', description: 'Client document ID' })
  @IsString()
  @IsNotEmpty()
  @MinLength(6)
  document: string;

  @ApiProperty({ example: 'Juan Perez', description: 'Client full name' })
  @IsString()
  @IsNotEmpty()
  @MinLength(3)
  name: string;

  @ApiProperty({ example: 'juan.perez@example.com', description: 'Client email address' })
  @IsEmail()
  @IsNotEmpty()
  email: string;

  @ApiProperty({ example: '3001234567', description: 'Client cellphone number' })
  @IsString()
  @IsNotEmpty()
  @MinLength(10)
  cellphone: string;
}
