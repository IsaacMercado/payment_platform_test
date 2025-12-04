import { Inject, Injectable, InternalServerErrorException } from '@nestjs/common';
import { Client } from 'nestjs-soap';
import { RegisterClientDto } from './dto/register-client.dto';
import { RechargeWalletDto } from './dto/recharge-wallet.dto';
import { PayDto } from './dto/pay.dto';
import { ConfirmPaymentDto } from './dto/confirm-payment.dto';
import { GetBalanceDto } from './dto/get-balance.dto';

@Injectable()
export class WalletService {
  constructor(@Inject('WALLET_SOAP_CLIENT') private readonly soapClient: Client) {}

  private parseSoapResponse(response: any): any {
    if (!response || !response.return) {
      return response;
    }
    return this.parseSoapValue(response.return);
  }

  private parseSoapValue(value: any): any {
    if (value === null || value === undefined) return value;

    // Handle primitive values wrapped in $value
    if (value.$value !== undefined) {
      const val = value.$value;
      if (val === 'true') return true;
      if (val === 'false') return false;
      return val;
    }

    // Handle Arrays/Maps
    if (value.item) {
      const items = Array.isArray(value.item) ? value.item : [value.item];

      // Check if it's a Map (array of key-value pairs)
      const isMap = items.every(
        (i: any) => i.key !== undefined && i.value !== undefined,
      );

      if (isMap) {
        const result: any = {};
        for (const item of items) {
          const key = item.key.$value;
          result[key] = this.parseSoapValue(item.value);
        }
        return result;
      } else {
        // It's a regular list
        return items.map((i: any) => this.parseSoapValue(i));
      }
    }

    // Handle empty arrays (SOAP-ENC:Array)
    if (
      value.attributes &&
      (value.attributes['xsi:type']?.includes('Array') ||
        value.attributes['SOAP-ENC:arrayType'])
    ) {
      return [];
    }

    return value;
  }

  async registerClient(registerClientDto: RegisterClientDto) {
    try {
      const result = await this.soapClient.registerClientAsync(registerClientDto);
      return this.parseSoapResponse(result[0]);
    } catch (error) {
      throw new InternalServerErrorException(error.message);
    }
  }

  async rechargeWallet(rechargeWalletDto: RechargeWalletDto) {
    try {
      const result = await this.soapClient.rechargeWalletAsync(rechargeWalletDto);
      return this.parseSoapResponse(result[0]);
    } catch (error) {
      throw new InternalServerErrorException(error.message);
    }
  }

  async pay(payDto: PayDto) {
    try {
      const result = await this.soapClient.payAsync(payDto);
      return this.parseSoapResponse(result[0]);
    } catch (error) {
      throw new InternalServerErrorException(error.message);
    }
  }

  async confirmPayment(confirmPaymentDto: ConfirmPaymentDto) {
    try {
      const result = await this.soapClient.confirmPaymentAsync(confirmPaymentDto);
      return this.parseSoapResponse(result[0]);
    } catch (error) {
      throw new InternalServerErrorException(error.message);
    }
  }

  async getBalance(getBalanceDto: GetBalanceDto) {
    try {
      const result = await this.soapClient.getBalanceAsync(getBalanceDto);
      return this.parseSoapResponse(result[0]);
    } catch (error) {
      throw new InternalServerErrorException(error.message);
    }
  }
}
