import { Body, Controller, Get, HttpCode, Post, Query } from '@nestjs/common';
import {
  ApiOperation,
  ApiQuery,
  ApiResponse,
  ApiSecurity,
  ApiTags,
} from '@nestjs/swagger';
import { ConfirmPaymentDto } from './dto/confirm-payment.dto';
import { GetBalanceDto } from './dto/get-balance.dto';
import { PayDto } from './dto/pay.dto';
import { RechargeWalletDto } from './dto/recharge-wallet.dto';
import { RegisterClientDto } from './dto/register-client.dto';
import { WalletService } from './wallet.service';

@ApiTags('wallet')
@ApiSecurity('X-API-KEY')
@Controller()
export class WalletController {
  constructor(private readonly walletService: WalletService) { }

  @Post('clients/register')
  @HttpCode(201)
  @ApiOperation({ summary: 'Register a new client' })
  @ApiResponse({ status: 201, description: 'Client registered successfully.' })
  @ApiResponse({ status: 400, description: 'Invalid payload.' })
  registerClient(@Body() registerClientDto: RegisterClientDto) {
    return this.walletService.registerClient(registerClientDto);
  }

  @Post('wallet/recharge')
  @HttpCode(201)
  @ApiOperation({ summary: 'Recharge wallet balance' })
  @ApiResponse({ status: 201, description: 'Recharge completed.' })
  @ApiResponse({ status: 400, description: 'Invalid payload.' })
  rechargeWallet(@Body() rechargeWalletDto: RechargeWalletDto) {
    return this.walletService.rechargeWallet(rechargeWalletDto);
  }

  @Post('wallet/pay')
  @HttpCode(201)
  @ApiOperation({ summary: 'Start a payment and generate a token' })
  @ApiResponse({ status: 201, description: 'Token emailed to the customer.' })
  @ApiResponse({
    status: 400,
    description: 'Invalid payload or insufficient balance.',
  })
  pay(@Body() payDto: PayDto) {
    return this.walletService.pay(payDto);
  }

  @Post('wallet/confirm')
  @HttpCode(200)
  @ApiOperation({ summary: 'Confirm payment using a token' })
  @ApiResponse({ status: 200, description: 'Payment confirmed.' })
  @ApiResponse({
    status: 400,
    description: 'Invalid token or expired session.',
  })
  confirmPayment(@Body() confirmPaymentDto: ConfirmPaymentDto) {
    return this.walletService.confirmPayment(confirmPaymentDto);
  }

  @Get('wallet/balance')
  @ApiQuery({
    name: 'document',
    required: true,
    description: 'Client document ID',
  })
  @ApiQuery({
    name: 'cellphone',
    required: true,
    description: 'Client cellphone number',
  })
  @ApiOperation({ summary: 'Retrieve wallet balance' })
  @ApiResponse({ status: 200, description: 'Balance returned.' })
  @ApiResponse({ status: 400, description: 'Invalid payload.' })
  getBalance(@Query() getBalanceDto: GetBalanceDto) {
    return this.walletService.getBalance(getBalanceDto);
  }
}
