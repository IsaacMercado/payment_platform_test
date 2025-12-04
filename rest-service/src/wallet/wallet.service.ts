import { Inject, Injectable, InternalServerErrorException } from '@nestjs/common';
import { Client } from 'nestjs-soap';
import { ConfirmPaymentDto } from './dto/confirm-payment.dto';
import { GetBalanceDto } from './dto/get-balance.dto';
import { PayDto } from './dto/pay.dto';
import { RechargeWalletDto } from './dto/recharge-wallet.dto';
import { RegisterClientDto } from './dto/register-client.dto';

@Injectable()
export class WalletService {
  constructor(@Inject('WALLET_SOAP_CLIENT') private readonly soapClient: Client) { }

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

  private parseDataFloats(data: any, floatFields: string[]): any {
    for (const field of floatFields) {
      if (data[field] !== undefined) {
        data[field] = parseFloat(data[field]);
      }
    }
    return data;
  }

  private async executeSoapRequest(
    requestFn: () => Promise<any>,
    floatFields: string[] = [],
  ): Promise<any> {
    try {
      const result = await requestFn();
      const data = this.parseSoapResponse(result[0]);
      if (data.success && data.data && floatFields.length > 0) {
        this.parseDataFloats(data.data, floatFields);
      }
      return data;
    } catch (error) {
      throw new InternalServerErrorException(error.message);
    }
  }

  async registerClient(registerClientDto: RegisterClientDto) {
    return this.executeSoapRequest(
      () => this.soapClient.registerClientAsync(registerClientDto),
      ['wallet_balance'],
    );
  }

  async rechargeWallet(rechargeWalletDto: RechargeWalletDto) {
    return this.executeSoapRequest(
      () => this.soapClient.rechargeWalletAsync(rechargeWalletDto),
      ['previous_balance', 'amount_added', 'new_balance'],
    );
  }

  async pay(payDto: PayDto) {
    return this.executeSoapRequest(
      () => this.soapClient.payAsync(payDto),
      ['amount'],
    );
  }

  async confirmPayment(confirmPaymentDto: ConfirmPaymentDto) {
    return this.executeSoapRequest(
      () => this.soapClient.confirmPaymentAsync(confirmPaymentDto),
      ['amount_paid', 'previous_balance', 'new_balance'],
    );
  }

  async getBalance(getBalanceDto: GetBalanceDto) {
    return this.executeSoapRequest(
      () => this.soapClient.getBalanceAsync(getBalanceDto),
      ['balance'],
    );
  }
}
