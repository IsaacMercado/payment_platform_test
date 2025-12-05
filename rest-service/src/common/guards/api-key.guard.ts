import {
  CanActivate,
  ExecutionContext,
  Injectable,
  UnauthorizedException,
} from '@nestjs/common';
import { ConfigService } from '@nestjs/config';
import { Reflector } from '@nestjs/core';
import { IS_PUBLIC_KEY } from '../decorators/public.decorator';

@Injectable()
export class ApiKeyGuard implements CanActivate {
  constructor(
    private readonly configService: ConfigService,
    private readonly reflector: Reflector,
  ) {}

  canActivate(context: ExecutionContext): boolean {
    const isPublic = this.reflector.getAllAndOverride<boolean>(IS_PUBLIC_KEY, [
      context.getHandler(),
      context.getClass(),
    ]);

    if (isPublic) {
      return true;
    }

    const expectedApiKey = this.configService.get<string>('REST_API_KEY');

    // Allow traffic when no key is configured (e.g., local quick start)
    if (!expectedApiKey) {
      return true;
    }
    const normalizedExpected = expectedApiKey.trim();

    const request = context.switchToHttp().getRequest();
    const providedKeyHeader = request.headers['x-api-key'];
    const providedKey = Array.isArray(providedKeyHeader)
      ? providedKeyHeader[0]
      : providedKeyHeader;

    const normalizedKey = typeof providedKey === 'string' ? providedKey : '';

    if (normalizedKey && normalizedKey === normalizedExpected) {
      return true;
    }

    throw new UnauthorizedException({
      success: false,
      cod_error: 'AUTH_401',
      message_error: 'API Key inválida o ausente',
      data: {},
    });
  }
}
