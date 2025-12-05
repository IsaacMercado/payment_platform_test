import {
  BadGatewayException,
  GatewayTimeoutException,
  Inject,
  Injectable,
  Logger,
} from '@nestjs/common';
import { ConfigService } from '@nestjs/config';
import { Client } from 'nestjs-soap';
import { ConfirmPaymentDto } from './dto/confirm-payment.dto';
import { GetBalanceDto } from './dto/get-balance.dto';
import { PayDto } from './dto/pay.dto';
import { RechargeWalletDto } from './dto/recharge-wallet.dto';
import { RegisterClientDto } from './dto/register-client.dto';

@Injectable()
export class WalletService {
  private static readonly SOAP_TIMEOUT_ERROR = 'SOAP_TIMEOUT';
  private readonly logger = new Logger(WalletService.name);
  private readonly soapTimeout: number;

  constructor(
    @Inject('WALLET_SOAP_CLIENT') private readonly soapClient: Client,
    private readonly configService: ConfigService,
  ) {
    this.soapTimeout = Number(
      this.configService.get<number>('SOAP_TIMEOUT_MS', 5000),
    );
  }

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
      const result = await this.withTimeout(requestFn());
      const [rawResponse] = Array.isArray(result) ? result : [result];
      const data = this.parseSoapResponse(rawResponse);

      if (data?.success && data.data && floatFields.length > 0) {
        this.parseDataFloats(data.data, floatFields);
      }

      return data;
    } catch (error) {
      if (
        error instanceof GatewayTimeoutException ||
        error instanceof BadGatewayException
      ) {
        throw error;
      }

      if (error?.message === WalletService.SOAP_TIMEOUT_ERROR) {
        throw new GatewayTimeoutException({
          success: false,
          cod_error: 'SOAP_TIMEOUT',
          message_error: 'El servicio SOAP demoró demasiado en responder',
          data: {},
        });
      }

      this.logger.error(
        `SOAP request failed: ${error?.message ?? 'Unknown error'}`,
        error?.stack,
      );
      throw this.mapSoapError(error);
    }
  }

  private withTimeout<T>(promise: Promise<T>): Promise<T> {
    let timer: NodeJS.Timeout;

    const timeoutPromise = new Promise<never>((_, reject) => {
      timer = setTimeout(
        () => reject(new Error(WalletService.SOAP_TIMEOUT_ERROR)),
        this.soapTimeout,
      );
    });

    return Promise.race([
      promise.finally(() => clearTimeout(timer)),
      timeoutPromise,
    ]);
  }

  private mapSoapError(error: any): BadGatewayException {
    const payload = this.extractFaultPayload(error);
    return new BadGatewayException(payload);
  }

  private extractFaultPayload(error: any) {
    const parsedFault = this.extractFaultFromObject(
      error?.root?.Envelope?.Body?.Fault,
    );
    if (parsedFault) {
      return parsedFault;
    }

    const xmlBody = error?.body || error?.response?.body;
    if (typeof xmlBody === 'string') {
      const xmlFault = this.extractFaultFromXml(xmlBody);
      if (xmlFault) {
        return xmlFault;
      }
    }

    return {
      success: false,
      cod_error: 'SOAP_COMM_ERROR',
      message_error: 'No fue posible comunicarse con el servicio SOAP',
      data: {
        detail: error?.message ?? 'unknown_error',
      },
    };
  }

  private extractFaultFromObject(fault: any) {
    if (!fault) {
      return null;
    }

    return {
      success: false,
      cod_error: fault.faultcode ?? 'SOAP_FAULT',
      message_error: fault.faultstring ?? 'Error al procesar la solicitud SOAP',
      data: fault.detail ?? {},
    };
  }

  private extractFaultFromXml(xml: string) {
    const codeMatch = xml.match(/<faultcode>(.*?)<\/faultcode>/i);
    const messageMatch = xml.match(/<faultstring>(.*?)<\/faultstring>/i);

    if (!codeMatch && !messageMatch) {
      return null;
    }

    return {
      success: false,
      cod_error: codeMatch?.[1] ?? 'SOAP_FAULT',
      message_error: messageMatch?.[1] ?? 'Error al procesar la solicitud SOAP',
      data: {},
    };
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
