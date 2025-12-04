import { Body, Controller, Post } from '@nestjs/common';
import { ApiOperation, ApiResponse, ApiTags } from '@nestjs/swagger';
import { ConfirmPaymentDto } from './dto/confirm-payment.dto';
import { GetBalanceDto } from './dto/get-balance.dto';
import { PayDto } from './dto/pay.dto';
import { RechargeWalletDto } from './dto/recharge-wallet.dto';
import { RegisterClientDto } from './dto/register-client.dto';
import { WalletService } from './wallet.service';

@ApiTags('wallet')
@Controller('wallet')
export class WalletController {
  constructor(private readonly walletService: WalletService) {}

  @Post('register')
  @ApiOperation({ summary: 'Register a new client' })
  @ApiResponse({ status: 201, description: 'Client registered successfully.' })
  @ApiResponse({ status: 400, description: 'Invalid data.' })
  registerClient(@Body() registerClientDto: RegisterClientDto) {
    return this.walletService.registerClient(registerClientDto);
  }

  @Post('recharge')
  @ApiOperation({ summary: 'Recharge wallet balance' })
  @ApiResponse({ status: 201, description: 'Recharge successful.' })
  @ApiResponse({ status: 400, description: 'Invalid data.' })
  rechargeWallet(@Body() rechargeWalletDto: RechargeWalletDto) {
    return this.walletService.rechargeWallet(rechargeWalletDto);
  }

  @Post('pay')
  @ApiOperation({ summary: 'Initiate a payment and generate token' })
  @ApiResponse({ status: 201, description: 'Token sent to email.' })
  @ApiResponse({ status: 400, description: 'Invalid data or insufficient balance.' })
  pay(@Body() payDto: PayDto) {
    return this.walletService.pay(payDto);
  }

  @Post('confirm')
  @ApiOperation({ summary: 'Confirm payment with token' })
  @ApiResponse({ status: 201, description: 'Payment successful.' })
  @ApiResponse({ status: 400, description: 'Incorrect token or session expired.' })
  confirmPayment(@Body() confirmPaymentDto: ConfirmPaymentDto) {
    return this.walletService.confirmPayment(confirmPaymentDto);
  }

  @Post('balance')
  @ApiOperation({ summary: 'Check wallet balance' })
  @ApiResponse({ status: 201, description: 'Balance check successful.' })
  @ApiResponse({ status: 400, description: 'Invalid data.' })
  getBalance(@Body() getBalanceDto: GetBalanceDto) {
    return this.walletService.getBalance(getBalanceDto);
  }
}
