import { Module } from '@nestjs/common';
import { ConfigModule, ConfigService } from '@nestjs/config';
import { SoapModule } from 'nestjs-soap';
import { WalletService } from './wallet.service';
import { WalletController } from './wallet.controller';

@Module({
  imports: [
    SoapModule.registerAsync({
      clientName: 'WALLET_SOAP_CLIENT',
      imports: [ConfigModule],
      inject: [ConfigService],
      useFactory: async (configService: ConfigService) => ({
        uri: configService.get<string>('SOAP_WSDL_URL'),
      }),
    }),
  ],
  controllers: [WalletController],
  providers: [WalletService],
})
export class WalletModule { }
