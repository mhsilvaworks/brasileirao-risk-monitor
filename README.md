# Monitor de Risco Brasileirão (Série A)

## Build e execução isolada da imagem Docker

Para construir somente a imagem PHP 8.3 com Apache, sem iniciar o MySQL:

```bash
docker build -t brasileirao-risk-monitor:latest .
```

Para executar um container a partir da imagem:

```bash
docker run -d \
  --name brasileirao-risk-monitor \
  -p 8083:80 \
  brasileirao-risk-monitor:latest
```

### Imagem publicada no GitHub Container Registry (GHCR)

A imagem também é publicada automaticamente no GitHub Container Registry após a integração de alterações na branch `main`, desde que os testes da CI sejam aprovados.

Imagem:

```text
ghcr.io/mhsilvaworks/brasileirao-risk-monitor
```

Tags disponíveis:
- `latest`: versão mais recente publicada.
- `sha-8f4ee529080c8eb291674f4fe05ce276003e63e2`: imagem associada ao commit da publicação.

Para baixar a imagem:

```bash
docker pull ghcr.io/mhsilvaworks/brasileirao-risk-monitor:latest
```

Para executar um container utilizando a imagem publicada:

```bash
docker run -d \
  --name brasileirao-risk-monitor \
  -p 8083:80 \
  ghcr.io/mhsilvaworks/brasileirao-risk-monitor:latest
```

Digest verificado na publicação:

```text
sha256:52c1d7dd7c7c99292346e8e001705577011fc39cc873680e2d66540c94f2cf4e
```

Para executar um container a partir da imagem local:

```bash
docker run -d \
  --name brasileirao-risk-monitor \
  -p 8083:80 \
  brasileirao-risk-monitor:latest
```

Para verificar o estado do container:

```bash
docker ps
```

Para consultar os logs:

```bash
docker logs brasileirao-risk-monitor
```

Para parar e remover o container:

```bash
docker rm -f brasileirao-risk-monitor
```

**Observação:** a execução isolada disponibiliza apenas o serviço PHP/Apache. Para iniciar também o MySQL e configurar as variáveis de ambiente necessárias, utilize o Docker Compose, conforme as instruções desta seção.

## Ambiente local com Docker Compose

### Pré-requisitos

- Docker Engine
- Docker Compose v2

### 1. Configurar o ambiente

Copie o arquivo de exemplo:

```bash
cp .env.example .env
```

Edite o `.env` e configure as senhas do usuário da aplicação e do administrador do MySQL. Configure também o token da API football-data.org, quando disponível.

Não envie o arquivo `.env` ao Git.

### 2. Iniciar os serviços

```bash
docker compose up --build -d
```

O ambiente utiliza:

- PHP 8.3 com Apache, na porta 8082.
- MySQL 8.0, na porta 3309.
- Volume persistente `mysql_data`.

A aplicação aguarda o MySQL ficar saudável antes de iniciar.

### 3. Verificar os serviços

```bash
docker compose ps
```

Consultar os logs:

```bash
docker compose logs -f
```

### 4. Banco de dados

Na primeira inicialização de um volume vazio, o MySQL executa automaticamente `database/schema.sql`.

Consultar as tabelas:

```bash
docker compose exec db sh -c \
  'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" "$MYSQL_DATABASE" -e "SHOW TABLES;"'
```

O volume `mysql_data` preserva os dados entre reinicializações.

O arquivo `database/seed.sql` não contém dados esportivos fixos. A fonte desses dados é a API football-data.org.

### 5. Preparar schema e dados esportivos

- **Volume novo** — o MySQL aplica `database/schema.sql` automaticamente. Confira as tabelas com o comando acima.
- **Banco legado do PR #38** — faça backup, confirme a origem do schema e aplique `database/migrations/001_alinhar_schema_mvp.sql` com a conta administrativa. Use a migração somente nesse banco legado. Um banco criado pelo schema vigente já contém as alterações.

```bash
docker compose exec -T db sh -c \
  'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot "$MYSQL_DATABASE"' \
  < database/migrations/001_alinhar_schema_mvp.sql
```

No container PHP, use `DB_HOST=db` e `DB_PORT=3306`. O Compose recebe `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` e `FOOTBALL_DATA_TOKEN` do ambiente externo. Configure um token válido no `.env` e, se ajustou o arquivo após subir os serviços, execute `docker compose up -d app` para aplicar a nova configuração. Depois carregue as partidas e calcule as probabilidades:

```bash
docker compose exec -T app php scripts/sync-and-calculate.php
```

Concluída a carga, consulte os endpoints da #6 na porta configurada por `APP_PORT`:

```bash
curl -fsS http://localhost:8082/health
curl -fsS http://localhost:8082/api/tabela
```

## Evidência do ensaio com o GHCR

O [ensaio automatizado](https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions/runs/47586988515) baixou `ghcr.io/mhsilvaworks/brasileirao-risk-monitor:sha-7d3a87c56d6d903d875a49a8a55b2dafca308a99` (`sha256:37c77de7eaf0d3aeeebcd0cc1ba510de53bf3fae6d5e45d369a9a80a5e7ea4ed`) e iniciou Apache/PHP e MySQL via Compose com banco descartável. Com os dados de teste, `GET /api/tabela` retornou HTTP 200 e a classificação esperada. `GET /health` retornou HTTP 200 com o banco ativo, 503 com o banco parado e 200 após reiniciar o banco. A [CI que publicou a imagem](https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions/runs/47586413371) também passou na auditoria de dependências.

### 6. Parar os serviços

```bash
docker compose down
```

O comando preserva o volume do MySQL.


## API de leitura

Com o ambiente Compose ativo e os dados carregados, consulte a saúde do serviço e a classificação atual:

```bash
curl -i http://localhost:8082/health
curl -i http://localhost:8082/api/tabela
```

As respostas são JSON. `/health` retorna HTTP 200 quando o banco responde e HTTP 503 quando o serviço está indisponível. `/api/tabela` retorna `status: ok`, a temporada e os clubes ordenados quando há dados, ou HTTP 503 com um motivo explícito quando a temporada ou a classificação ainda não está disponível. Os endpoints aceitam somente GET.
