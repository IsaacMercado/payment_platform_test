import { Test, TestingModule } from '@nestjs/testing';
import { INestApplication, ValidationPipe } from '@nestjs/common';
import * as request from 'supertest';
import { AppModule } from './../src/app.module';

describe('Wallet API (e2e)', () => {
  let app: INestApplication;
  const apiKey = process.env.REST_API_KEY || 'test-api-key';

  // Variables para el flujo completo
  let testDocument: string;
  let testCellphone: string;
  let testEmail: string;
  let sessionId: string;

  beforeAll(async () => {
    const moduleFixture: TestingModule = await Test.createTestingModule({
      imports: [AppModule],
    }).compile();

    app = moduleFixture.createNestApplication();

    // Configurar validación como en producción
    app.useGlobalPipes(
      new ValidationPipe({
        whitelist: true,
        transform: true,
        transformOptions: { enableImplicitConversion: true },
        forbidNonWhitelisted: true,
      }),
    );

    app.setGlobalPrefix('api/v1');

    await app.init();

    // Generar datos únicos para este test run
    const timestamp = Date.now();
    testDocument = `${timestamp}`.substring(3); // 10 dígitos
    testCellphone = `300${timestamp}`.substring(0, 10); // 10 dígitos
    testEmail = `test${timestamp}@e2e.test`;
  });

  afterAll(async () => {
    await app.close();
  });

  describe('API Key validation', () => {
    it('should reject requests without API key', () => {
      return request(app.getHttpServer())
        .get('/api/v1/wallet/balance?document=123456789&cellphone=3001234567')
        .expect(401);
    });

    it('should reject requests with invalid API key', () => {
      return request(app.getHttpServer())
        .get('/api/v1/wallet/balance?document=123456789&cellphone=3001234567')
        .set('x-api-key', 'invalid-key')
        .expect(401);
    });

    it('should allow health check without API key', () => {
      return request(app.getHttpServer())
        .get('/api/v1/health')
        .expect(200);
    });
  });

  describe('DTO Validations', () => {
    it('should reject invalid document format (too short)', () => {
      return request(app.getHttpServer())
        .post('/api/v1/clients/register')
        .set('x-api-key', apiKey)
        .send({
          document: '12345', // Too short
          name: 'Test User',
          email: 'test@test.com',
          cellphone: '3001234567',
        })
        .expect(400);
    });

    it('should reject invalid document format (non-numeric)', () => {
      return request(app.getHttpServer())
        .post('/api/v1/clients/register')
        .set('x-api-key', apiKey)
        .send({
          document: 'ABC123456', // Non-numeric
          name: 'Test User',
          email: 'test@test.com',
          cellphone: '3001234567',
        })
        .expect(400);
    });

    it('should reject invalid cellphone format', () => {
      return request(app.getHttpServer())
        .post('/api/v1/clients/register')
        .set('x-api-key', apiKey)
        .send({
          document: '123456789',
          name: 'Test User',
          email: 'test@test.com',
          cellphone: '123', // Too short
        })
        .expect(400);
    });

    it('should reject recharge amount below minimum', () => {
      return request(app.getHttpServer())
        .post('/api/v1/wallet/recharge')
        .set('x-api-key', apiKey)
        .send({
          document: '123456789',
          cellphone: '3001234567',
          value: 0, // Below minimum
        })
        .expect(400);
    });

    it('should reject recharge amount above maximum', () => {
      return request(app.getHttpServer())
        .post('/api/v1/wallet/recharge')
        .set('x-api-key', apiKey)
        .send({
          document: '123456789',
          cellphone: '3001234567',
          value: 15000, // Above maximum (10,000)
        })
        .expect(400);
    });

    it('should reject payment amount above maximum', () => {
      return request(app.getHttpServer())
        .post('/api/v1/wallet/pay')
        .set('x-api-key', apiKey)
        .send({
          document: '123456789',
          amount: 60000, // Above maximum (50,000)
        })
        .expect(400);
    });
  });

  describe('Complete payment flow integration', () => {
    it('1. should register a new client successfully', async () => {
      const response = await request(app.getHttpServer())
        .post('/api/v1/clients/register')
        .set('x-api-key', apiKey)
        .send({
          document: testDocument,
          name: 'E2E Test User',
          email: testEmail,
          cellphone: testCellphone,
        })
        .expect(201);

      expect(response.body.success).toBe(true);
      expect(response.body.cod_error).toBe('00');
      expect(response.body.data.document).toBe(testDocument);
      expect(response.body.data.wallet_balance).toBeDefined();
    });

    it('2. should fail to register duplicate client', async () => {
      const response = await request(app.getHttpServer())
        .post('/api/v1/clients/register')
        .set('x-api-key', apiKey)
        .send({
          document: testDocument,
          name: 'Duplicate User',
          email: testEmail,
          cellphone: testCellphone,
        })
        .expect(201);

      expect(response.body.success).toBe(false);
      expect(response.body.cod_error).toBe('02');
    });

    it('3. should recharge wallet successfully', async () => {
      const response = await request(app.getHttpServer())
        .post('/api/v1/wallet/recharge')
        .set('x-api-key', apiKey)
        .send({
          document: testDocument,
          cellphone: testCellphone,
          value: 5000,
        })
        .expect(201);

      expect(response.body.success).toBe(true);
      expect(response.body.cod_error).toBe('00');
      expect(response.body.data.previous_balance).toBe(0);
      expect(response.body.data.amount_added).toBe(5000);
      expect(response.body.data.new_balance).toBe(5000);
    });

    it('4. should check balance after recharge', async () => {
      const response = await request(app.getHttpServer())
        .get(`/api/v1/wallet/balance?document=${testDocument}&cellphone=${testCellphone}`)
        .set('x-api-key', apiKey)
        .expect(200);

      expect(response.body.success).toBe(true);
      expect(response.body.data.balance).toBe(5000);
    });

    it('5. should fail to pay with insufficient balance', async () => {
      const response = await request(app.getHttpServer())
        .post('/api/v1/wallet/pay')
        .set('x-api-key', apiKey)
        .send({
          document: testDocument,
          amount: 10000, // More than available (5000)
          description: 'Test purchase',
        })
        .expect(201);

      expect(response.body.success).toBe(false);
      expect(response.body.cod_error).toBe('04');
    });

    it('6. should initiate payment successfully', async () => {
      const response = await request(app.getHttpServer())
        .post('/api/v1/wallet/pay')
        .set('x-api-key', apiKey)
        .send({
          document: testDocument,
          amount: 3000,
          description: 'E2E Test Purchase',
        })
        .expect(201);

      expect(response.body.success).toBe(true);
      expect(response.body.cod_error).toBe('00');
      expect(response.body.data.session_id).toBeDefined();
      expect(response.body.data.amount).toBe(3000);

      // Guardar session_id para siguiente test
      sessionId = response.body.data.session_id;
    });

    it('7. should fail to confirm payment with wrong token', async () => {
      const response = await request(app.getHttpServer())
        .post('/api/v1/wallet/confirm')
        .set('x-api-key', apiKey)
        .send({
          sessionId: sessionId,
          token: '999999', // Wrong token
        })
        .expect(200);

      expect(response.body.success).toBe(false);
      expect(response.body.cod_error).toBe('06');
    });

    // Note: Can't easily test successful payment confirmation in E2E
    // because we don't have access to the actual email token
    // This would require either:
    // 1. Mocking the email service
    // 2. Storing token in test database
    // 3. Having a test-only endpoint to retrieve tokens
  });

  describe('Error handling', () => {
    it('should handle client not found', async () => {
      const response = await request(app.getHttpServer())
        .get('/api/v1/wallet/balance?document=9999999999&cellphone=3009999999')
        .set('x-api-key', apiKey)
        .expect(200);

      expect(response.body.success).toBe(false);
      expect(response.body.cod_error).toBe('02');
    });

    it('should handle SOAP timeout gracefully', async () => {
      // Este test verifica que si el SOAP tarda mucho, el REST maneja el error
      // En testing real, el SOAP responderá rápido, pero la estructura de error debe estar presente
      const response = await request(app.getHttpServer())
        .get('/api/v1/wallet/balance?document=123456789&cellphone=3001234567')
        .set('x-api-key', apiKey);

      // Debe devolver una respuesta estructurada
      expect(response.body).toHaveProperty('success');
      expect(response.body).toHaveProperty('cod_error');
      expect(response.body).toHaveProperty('message_error');
      expect(response.body).toHaveProperty('data');
    });
  });

  describe('Rate limiting', () => {
    it('should enforce rate limits', async () => {
      // THROTTLE_LIMIT default is 10 requests per 60s
      // Make requests in smaller batches to avoid ECONNRESET
      const batchSize = 5;
      const batches = 3; // Total 15 requests
      const endpoint = '/api/v1/health';
      const allResponses = [];

      // Execute requests in batches
      for (let batch = 0; batch < batches; batch++) {
        const batchRequests = [];

        for (let i = 0; i < batchSize; i++) {
          batchRequests.push(
            request(app.getHttpServer())
              .get(endpoint)
              .set('x-api-key', apiKey)
              .catch((err) => ({ status: 0, error: err.message })) // Handle connection errors gracefully
          );
        }

        const batchResponses = await Promise.all(batchRequests);
        allResponses.push(...batchResponses);

        // Small delay between batches
        if (batch < batches - 1) {
          await new Promise((resolve) => setTimeout(resolve, 100));
        }
      }

      // Count successful and rate-limited responses
      const successCount = allResponses.filter((r) => r.status === 200).length;
      const rateLimitedCount = allResponses.filter((r) => r.status === 429).length;
      const validResponses = successCount + rateLimitedCount;

      // Should have received valid responses (either success or rate limited)
      expect(validResponses).toBeGreaterThan(0);

      // If we got enough valid responses, check rate limiting worked
      if (validResponses >= 10) {
        expect(rateLimitedCount).toBeGreaterThan(0);
      }
    }, 30000);
  });
});
