# Gestão de Pedidos Multiafiliados — Teste Técnico Full Stack

Este projeto é um sistema completo de gestão de pedidos multiafiliados composto por uma API REST em Laravel 11, um painel administrativo (SPA) desenvolvido com Vue 3 e Tailwind CSS v4, e fluxos de automação de notificações baseados em eventos no N8N.

---

## 🚀 Arquitetura e Decisões Técnicas

A aplicação foi estruturada focando em desacoplamento, performance e facilidade de manutenção:
1. **Decoupled Architecture**: O projeto está dividido em pastas independentes:
   - `/backend`: API Laravel 11.
   - `/frontend`: Aplicação SPA Vue 3 + Vite + Tailwind CSS v4.
   - `/docker`: Arquivos de configuração de containers.
   - `/n8n`: Workflows exportados para automações de notificação.
2. **Camada de Serviço e Repositório (Service-Repository Pattern)**:
   - `OrderService`: Responsável pelas regras de negócio, validação da máquina de estados, disparos de eventos de transição e invalidação de cache.
   - `OrderRepository`: Concentra as queries do Eloquent e operações agregadas do MySQL de forma otimizada.
3. **Máquina de Estados de Pedido**:
   - Status válidos: `pending`, `approved`, `cancelled`, `refunded`.
   - Transições controladas e validadas:
     - `pending` ➔ `approved` ou `cancelled`
     - `approved` ➔ `refunded`
   - O histórico de alterações é registrado na tabela `order_status_logs` para fins de auditoria.
4. **Armazenamento de Cache Eficiente (Redis)**:
   - O endpoint `/api/orders/metrics` armazena os agregados de métricas no Redis por 5 minutos.
   - O cache é invalidado imediatamente sempre que um pedido sofre alteração de status, garantindo integridade de dados.
5. **Rate Limiting e Processamento Assíncrono**:
   - O comando de sincronização (`php artisan orders:sync`) dispara jobs em fila (`SyncCartsPageJob`) para processar cada página da FakeStoreAPI.
   - Os jobs são idempotentes (usam instruções `upsert` no banco de dados para evitar registros duplicados).
   - O job implementa rate limiting via facade `RateLimiter` para respeitar os limites da API externa. Se o limite for excedido, o job é liberado de volta à fila (`release(10)`) com backoff exponencial.

---

## 🛠️ Pré-requisitos

Para rodar este projeto localmente, você precisa ter instalado:
- **Docker** e **Docker Compose**
- **Git**

---

## ⚙️ Instalação e Execução

Siga os passos abaixo para iniciar os serviços usando o Docker Compose:

1. **Clonar o Repositório**:
   ```bash
   git clone https://github.com/[seu-usuario]/teste-fullstack-bruno-coelho-ribas.git
   cd teste-fullstack-bruno-coelho-ribas
   ```

2. **Subir os Containers**:
   ```bash
   docker compose up -d
   ```
   *Isso iniciará os containers de MySQL, Redis, Backend (Laravel), Nginx, Worker e N8N.*

3. **Configurar o Backend**:
   Após o container do backend estar online, execute as migrations e configure a chave da aplicação:
   ```bash
   docker compose exec backend composer install
   # Configura a chave do app
   docker compose exec backend php artisan key:generate
   # Executa as migrations do banco de dados
   docker compose exec backend php artisan migrate
   ```

4. **Importar Dados da FakeStore (Sincronização)**:
   Para buscar os registros da API Fake e persistir localmente:
   ```bash
   docker compose exec backend php artisan orders:sync
   ```

5. **Gerar Massa de Dados (Escala - 500k registros)**:
   Para popular o banco local com 500 mil pedidos realistas e testar a escala da aplicação:
   ```bash
   docker compose exec backend php artisan db:seed
   ```

6. **Iniciar o Frontend**:
   Navegue até a pasta do frontend, instale as dependências e inicie o servidor de desenvolvimento:
   ```bash
   cd frontend
   npm install
   npm run dev
   ```
   O frontend estará acessível em `http://localhost:5173`. O backend responderá em `http://localhost:8000`.

---

## 🧪 Como Rodar os Testes

Os testes automatizados foram criados utilizando o framework PHPUnit do Laravel. Eles rodam em memória (`:memory:`) com SQLite e não afetam o banco de dados principal.

Para rodar a suite de testes:
```bash
docker compose exec backend php artisan test
```

Os testes cobrem:
- Validação das transições permitidas e proibidas da Máquina de Estados.
- Funcionamento do Cache de métricas e sua invalidação automática após alteração de status.
- Integração do comando `orders:sync` e envio dos jobs de página para a fila.

---

## 🔗 Fluxo de Notificações com N8N

O N8N atua como barramento de notificação assíncrono. Os fluxos estão na pasta `/n8n/workflows/`.

- **Workflow 1 (`order_approved.json`)**: Escuta webhooks de pedidos aprovados. Formata uma mensagem contendo ID do pedido, valor e afiliado, disparando para um canal externo e registrando os dados em planilha.
- **Workflow 2 (`order_cancelled.json`)**: Escuta webhooks de pedidos cancelados. Consulta a API do backend para obter a taxa de cancelamento do afiliado. Se for maior que 30%, dispara um alerta prioritário; caso contrário, registra o log geral.

### Como Testar Localmente:
1. Acesse o painel do N8N em `http://localhost:5678` (Use as credenciais configuradas no `.env`, padrão `CHANGE_ME_IN_PRODUCTION`).
2. Clique em **Import from File** no menu superior direito do workflow e selecione um dos arquivos da pasta `/n8n/workflows/`.
3. Certifique-se de que a variável `N8N_WEBHOOK_URL` no `.env` do backend está apontando para o N8N (`http://n8n:5678`).

---

## 📈 Banco de Dados & Queries Otimizadas

As queries analíticas solicitadas estão disponíveis em `queries.sql` na raiz do projeto.
As otimizações incluem:
- Uso correto de **Window Functions** (`DENSE_RANK()`, `ROW_NUMBER()`) para ranking e quebra de empates.
- Uso de **CTEs** para análise de cohorts, evitando subqueries aninhadas ineficientes.
- Resolução de gargalos na query lenta (Query E) através da conversão de funções não-sargáveis (`DATE(created_at)`) para intervalos diretos de data, remoção de subqueries correlacionadas no WHERE e agrupamento plano com HAVING.

---

## 🔍 Limitações e Melhorias Futuras (Fora de Escopo)

Com mais tempo, as seguintes melhorias seriam integradas para tornar o sistema ainda mais robusto em produção:
1. **Octane / Swoole**: O uso de Laravel Octane otimizaria a latência e o consumo de recursos sob tráfego massivo.
2. **Event Sourcing na Auditoria**: Em vez de uma tabela simples de logs (`order_status_logs`), utilizar Event Sourcing para manter um histórico imutável completo das alterações dos pedidos.
3. **Autenticação nos Webhooks**: Implementar assinaturas criptográficas nos payloads dos webhooks enviados ao N8N (e.g., HMAC-SHA256) para garantir que apenas o Laravel consiga disparar ações no barramento de automação.
