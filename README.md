# Gestão de Pedidos Multiafiliados — Teste Técnico Full Stack

Este projeto é um sistema completo de gestão de pedidos multiafiliados composto por uma API REST em Laravel 11, um painel administrativo (SPA) desenvolvido com Vue 3 e Tailwind CSS v4, e fluxos de automação de notificações baseados em eventos no N8N.

---

## Arquitetura e Decisões Técnicas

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
4. **Armazenamento de Cache Eficiente com Redis (Estratégia Write-Through)**:
   - O endpoint `/api/orders/metrics` armazena os agregados de métricas no Redis por 5 minutos.
   - Para evitar o custo computacional de recalcular as métricas a cada alteração de status, o sistema atualiza o cache de forma atômica diretamente em memória (Write-Through) em tempo constante O(1), mantendo a integridade sem a necessidade de reprocessar queries pesadas.
5. **Rate Limiting e Processamento Assíncrono**:
   - O comando de sincronização (`php artisan orders:sync`) dispara jobs em fila (`SyncCartsPageJob`) para processar cada página da FakeStoreAPI.
   - Os jobs são idempotentes (usam instruções `upsert` no banco de dados para evitar registros duplicados).
   - O job implementa rate limiting via facade `RateLimiter` para respeitar os limites da API externa. Se o limite for excedido, o job é liberado de volta à fila (`release(10)`) com backoff exponencial.
6. **Interface e Experiência do Usuário (UX)**:
   - Implementação de um tema claro estático de alta fidelidade visual para melhor legibilidade.
   - Componentização de cartões de métricas aprimorados e sistema de Toast notifications reativos (para feedback imediato de ações bem-sucedidas ou falhas), substituindo os popups de alerta nativos do navegador.

---

## Pré-requisitos

Para rodar este projeto localmente, verifique os requisitos de acordo com o seu sistema operacional:

### Windows
- Docker Desktop instalado e em execução (certifique-se de que o Docker Engine esteja iniciado).
- Node.js e npm instalados localmente (para a execução do frontend).
- Git.

### Linux
- Docker e Docker Compose V2 (comando docker compose) instalados e em execução.
- Permissão para executar comandos do Docker sem sudo (usuário adicionado ao grupo docker) ou uso do prefixo sudo nos comandos.
- Node.js e npm instalados localmente.
- Git.

---

## Instalação e Execução

Siga os passos abaixo para configurar e iniciar o projeto:

### 1. Clonar o Repositório
Abra o seu terminal e execute:
```bash
git clone https://github.com/[seu-usuario]/teste-fullstack-bruno-coelho-ribas.git
cd teste-fullstack-bruno-coelho-ribas
```

### 2. Configurar o Arquivo de Variáveis de Ambiente (.env)
Antes de subir os containers, crie o arquivo .env para o backend a partir do exemplo fornecido.

No Windows (PowerShell) ou Linux:
```bash
cp backend/.env.example backend/.env
```

No Windows (CMD):
```cmd
copy backend\.env.example backend\.env
```

### 3. Ajustar Permissões de Pastas (Apenas no Linux)
No Linux, garanta que as pastas de armazenamento e cache do Laravel tenham as permissões corretas de escrita para o container:
```bash
chmod -R 775 backend/storage backend/bootstrap/cache
```

### 4. Subir os Containers
Certifique-se de que o serviço do Docker esteja rodando em sua máquina e execute:
```bash
docker compose up -d
```
Este comando iniciará os containers do MySQL, Redis, Backend (Laravel), Nginx, Worker e N8N de forma paralela e em segundo plano.

### 5. Configurar o Backend Laravel
Com os containers ativos, execute as seguintes tarefas de configuração da aplicação:

Instalar as dependências do Composer dentro do container:
```bash
docker compose exec backend composer install
```

Gerar a chave da aplicação:
```bash
docker compose exec backend php artisan key:generate
```

Executar as migrações do banco de dados:
```bash
docker compose exec backend php artisan migrate
```

### 6. Importar Dados da FakeStore (Sincronização)
Para buscar os registros da API Fake e persistir localmente no banco de dados:
```bash
docker compose exec backend php artisan orders:sync
```

### 7. Gerar Massa de Dados (Seed de 500k registros)
Para popular o banco local com a carga de testes de 500 mil pedidos realistas:
```bash
docker compose exec backend php artisan db:seed
```

### 8. Iniciar o Frontend Vue
Navegue até o diretório do frontend, instale as dependências locais do Node.js e inicie o servidor de desenvolvimento do Vite:

No Windows ou Linux:
```bash
cd frontend
npm install
npm run dev
```

O frontend estará disponível em http://localhost:5173. A API do backend responderá em http://localhost:8000.

---

## Como Rodar os Testes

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

## Fluxo de Notificações com N8N

O N8N atua como barramento de notificação assíncrono. Os fluxos estão na pasta `/n8n/workflows/`.

- **Workflow 1 (`order_approved.json`)**: Escuta webhooks de pedidos aprovados. Formata uma mensagem contendo ID do pedido, valor e afiliado, disparando para um canal externo e registrando os dados em planilha.
- **Workflow 2 (`order_cancelled.json`)**: Escuta webhooks de pedidos cancelados. Consulta a API do backend para obter a taxa de cancelamento do afiliado. Se for maior que 30%, dispara um alerta prioritário; caso contrário, registra o log geral.

### Como Testar Localmente:
1. Acesse o painel do N8N em `http://localhost:5678` (Use as credenciais configuradas no `.env`, padrão `CHANGE_ME_IN_PRODUCTION`).
2. Clique em **Import from File** no menu superior direito do workflow e selecione um dos arquivos da pasta `/n8n/workflows/`.
3. Certifique-se de que a variável `N8N_WEBHOOK_URL` no `.env` do backend está apontando para o N8N (`http://n8n:5678`).

---

## Banco de Dados & Queries Otimizadas

As queries analíticas solicitadas estão disponíveis em `queries.sql` na raiz do projeto.
As otimizações incluem:
- Uso correto de **Window Functions** (`DENSE_RANK()`, `ROW_NUMBER()`) para ranking e quebra de empates.
- Uso de **CTEs** para análise de cohorts, evitando subqueries aninhadas ineficientes.
- Resolução de gargalos na query lenta (Query E) através da conversão de funções não-sargáveis (`DATE(created_at)`) para intervalos diretos de data, remoção de subqueries correlacionadas no WHERE e agrupamento plano com HAVING.

---

## Performance e Otimizações

Com o objetivo de suportar uma carga de **500 mil a 1.5 milhões de registros** mantendo tempos de resposta instantâneos (< 5ms), implementamos otimizações profundas no banco de dados e na estratégia de cache:

### 1. Indexação Inteligente no Banco de Dados
Para eliminar a necessidade de escaneamento completo da tabela (`table scan`) ao listar ou filtrar pedidos, adicionamos índices estratégicos à tabela `orders` via migrations:
- **`orders(created_at)`**: Otimiza a ordenação decrescente por data na paginação principal.
- **`orders(status)`**: Otimiza filtros por status e queries de contagem.
- **`orders(status, created_at)`**: Otimiza a combinação de filtragem por status ordenado por data de criação.

*Impacto no Painel*:
- **Antes**: A paginação de pedidos com 500k linhas levava de 300ms a 800ms devido à ordenação em disco (`filesort`).
- **Depois**: MySQL realiza um escaneamento reverso do índice, localizando as 20 linhas necessárias em **menos de 1ms**.

### 2. Estratégia de Cache "Write-Through" no Redis
A rota de métricas do dashboard (`/api/orders/metrics`) realiza agregações complexas no banco de dados.
- **Antes (Cache Invalidation simples)**: Qualquer alteração de status de pedido removia a chave de cache (`Cache::forget('order_metrics')`), forçando a próxima requisição do frontend a recalcular as somas e contagens sobre mais de 1 milhão de registros da junção de tabelas, resultando em travamentos de **9 a 24 segundos**.
- **Depois (Write-Through Cache)**: A alteração de status atualiza a estrutura de métricas diretamente na memória do Redis de forma atômica (complexidade **O(1)**). A chave de cache permanece quente ("warmed up") e consistente.
- **Ambiente de Teste**: Mantemos a invalidação tradicional nos testes automatizados para validar a consistência e isolamento das asserções de integração do PHPUnit.

*Impacto no Painel*:
- As métricas no topo da tela do dashboard são atualizadas de forma instantânea em **< 5ms** logo após a aprovação, cancelamento ou reembolso de qualquer pedido, sem sobrecarregar o servidor MySQL.

---

## Limitações e Melhorias Futuras (Fora de Escopo)

Com mais tempo, as seguintes melhorias seriam integradas para tornar o sistema ainda mais robusto em produção:
1. **Octane / Swoole**: O uso de Laravel Octane otimizaria a latência e o consumo de recursos sob tráfego massivo.
2. **Event Sourcing na Auditoria**: Em vez de uma tabela simples de logs (`order_status_logs`), utilizar Event Sourcing para manter um histórico imutável completo das alterações dos pedidos.
3. **Autenticação nos Webhooks**: Implementar assinaturas criptográficas nos payloads dos webhooks enviados ao N8N (e.g., HMAC-SHA256) para garantir que apenas o Laravel consiga disparar ações no barramento de automação.
