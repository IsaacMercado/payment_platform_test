import { ApiProperty } from '@nestjs/swagger';
import { IsNotEmpty, IsString, Length } from 'class-validator';

export class ConfirmPaymentDto {
  @ApiProperty({ example: 'sess_12345', description: 'Payment session ID' })
  @IsString()
  @IsNotEmpty()
  sessionId: string;

  @ApiProperty({
    example: '123456',
    description: '6-digit confirmation token',
    minLength: 6,
    maxLength: 6,
  })
  @IsString()
  @IsNotEmpty()
  @Length(6, 6)
  token: string;
}
