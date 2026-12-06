# Monitor de Risco Brasileirão (Série A) — ARENA_

Sistema de monitoramento probabilístico, simulação Monte Carlo e gestão de perfil de torcedores da Série A do Campeonato Brasileiro, estruturado com **CI/CD**, conteinerização **Docker** e segurança **DevSecOps (*Shift-Left*)**.

---

## 1. Identificação e Equipe

* **Equipe do Projeto (Avaliação e Entrega Moodle):**
  * **Rodrigo Marcondes Casseres de Paiva** — RA: `22509503`
  * **Matheus Henrique da Silva** — RA: `14238938674`
  * **Thales de Freitas Dias** — RA: `22510038`
* **Divisão Técnica de Trabalho:**
  * **Persistência, Segurança de Aplicação e Documentação (`#29`, `#32`, `#33`):** `schema.sql`, `Database.php`, `perfil.php`, `UsuarioRepository.php` e consolidação documental.
  * **API e Testes (`#6`):** Endpoints `GET /api/tabela` e `GET /health`.
  * **Infraestrutura, DevSecOps e Deploy (`#25`, `#28`, `#31`):** Docker, GHCR, Compose, `composer audit` e ensaio de implantação.

---

## 2. Arquitetura e Segurança *Shift-Left*

O núcleo da aplicação foi projetado para garantir reprodutibilidade de ambiente, resiliência e mitigação de vulnerabilidades desde a camada de código:

1. **Provisionamento Automatizado (`database/schema.sql`):**
   * *Database as Code* com integridade referencial (`ON DELETE SET NULL`), unicidade de e-mail e execução automática na inicialização do volume MySQL.
2. **Resiliência e Observabilidade (`src/Database.php`):**
   * Conexão centralizada via `PDO` com `ATTR_EMULATE_PREPARES => false` e tratamento de exceções (`try/catch`) que registra falhas internamente via `error_log` sem expor credenciais ou caminhos do servidor.
3. **Proteção de Borda e Sessão (`public/perfil.php`):**
   * Verificação obrigatória de sessão ativa (prevenção contra acesso não autorizado e **IDOR**) e validação de token **CSRF** via `hash_equals` com bloqueio HTTP `403`.
4. **Persistência Blindada e Tipada (`src/Repositories/UsuarioRepository.php`):**
   * Atualização restrita por *whitelist* de colunas (prevenção contra **Mass Assignment**) e vinculação estrita de tipos via `bindValue` (`PARAM_STR`, `PARAM_INT`, `PARAM_NULL`), reduzindo o risco de injeção SQL nas operações parametrizadas.

---

## 3. Rastreabilidade e Integração Contínua (CI/CD)

* **Histórico completo de Branches, Pull Requests (`#78`–`#82`) e GitHub Actions:** consulte [`docs/COLABORACAO.md`](docs/COLABORACAO.md).
* **Pipeline de CI:** https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions

---

## 4. Build e Execução Isolada da Imagem Docker

Para construir somente a imagem PHP 8.3 com Apache, sem iniciar o MySQL:

```bash
docker build -t brasileirao-risk-monitor:latest .
```

Para executar um container a partir da imagem local:

```bash
docker run -d \
  --name brasileirao-risk-monitor \
  -p 8083:80 \
  brasileirao-risk-monitor:latest
```

### Imagem publicada no GitHub Container Registry (GHCR)

A imagem também é publicada automaticamente no GitHub Container Registry após a integração de alterações na branch `main`, desde que os testes da CI sejam aprovados.

* **Imagem:** `ghcr.io/mhsilvaworks/brasileirao-risk-monitor`
* **Tags disponíveis:**
  * `latest`: versão mais recente publicada.
  * `sha-7d3a87c56d6d903d875a49a8a55b2dafca308a99`: imagem associada ao commit da publicação.
* **Digest verificado na publicação:**
  * `sha256:37c77de7eaf0d3aeeebcd0cc1ba510de53bf3fae6d5e45d369a9a80a5e7ea4ed`

Para baixar e executar a imagem publicada:

```bash
docker pull ghcr.io/mhsilvaworks/brasileirao-risk-monitor:latest

docker run -d \
  --name brasileirao-risk-monitor \
  -p 8083:80 \
  ghcr.io/mhsilvaworks/brasileirao-risk-monitor:latest
```

Comandos úteis do container isolado:

```bash
# Verificar estado
docker ps

# Consultar logs
docker logs brasileirao-risk-monitor

# Parar e remover
docker rm -f brasileirao-risk-monitor
```

> **Observação:** A execução isolada disponibiliza apenas o serviço PHP/Apache. Para iniciar também o MySQL e configurar as variáveis de ambiente necessárias, utilize o Docker Compose abaixo.

---

## 5. Ambiente Local com Docker Compose

### Pré-requisitos
* Docker Engine
* Docker Compose v2

### 1. Configurar o ambiente
Copie o arquivo de exemplo (no PowerShell, `Copy-Item .env.example .env`; no Linux/Bash, `cp .env.example .env`):

```bash
cp .env.example .env
```

Edite o `.env` e configure as senhas do usuário da aplicação e do administrador do MySQL. Configure também o token da API `football-data.org`, quando disponível. **Não envie o arquivo `.env` ao Git.**

### 2. Iniciar os serviços

```bash
docker compose up --build -d
```

O ambiente utiliza:
* **PHP 8.3 com Apache**, na porta **`8084`** (ambiente local) — *nota: o ensaio automatizado no GitHub Actions utiliza `APP_PORT=8082`*.
* **MySQL 8.0**, na porta `3309`.
* **Volume persistente** `mysql_data` (a aplicação aguarda o MySQL ficar saudável antes de iniciar).

### 3. Verificar os serviços e logs

```bash
docker compose ps
docker compose logs -f
```

### 4. Banco de dados
Na primeira inicialização de um volume vazio, o MySQL executa automaticamente `database/schema.sql`.

Consultar as tabelas:

```bash
docker compose exec db sh -c \
  'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" "$MYSQL_DATABASE" -e "SHOW TABLES;"'
```

* O volume `mysql_data` preserva os dados entre reinicializações.
* O arquivo `database/seed.sql` não contém dados esportivos fixos; a fonte desses dados é a API `football-data.org`.

### 5. Preparar schema e dados esportivos
* **Volume novo** — o MySQL aplica `database/schema.sql` automaticamente. Confira as tabelas com o comando acima.
* **Banco legado do PR `#38`** — faça backup, confirme a origem do schema e aplique `database/migrations/001_alinhar_schema_mvp.sql` com a conta administrativa. Use a migração somente nesse banco legado; um banco criado pelo schema vigente já contém as alterações:

```bash
docker compose exec -T db sh -c \
  'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot "$MYSQL_DATABASE"' \
  < database/migrations/001_alinhar_schema_mvp.sql
```

No container PHP, use `DB_HOST=db` e `DB_PORT=3306`. O Compose recebe `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` e `FOOTBALL_DATA_TOKEN` do ambiente externo. Configure um token válido no `.env` e, se ajustou o arquivo após subir os serviços, execute `docker compose up -d app` para aplicar a nova configuração. Depois carregue as partidas e calcule as probabilidades:

```bash
docker compose exec -T app php scripts/sync-and-calculate.php
```

Concluída a carga, consulte os endpoints da `#6` na porta local (`8084`):

```bash
curl -fsS http://localhost:8084/health
curl -fsS http://localhost:8084/api/tabela
```

### 6. Parar os serviços

```bash
# Preserva o volume e os dados
docker compose down

# Atenção: remove o volume e apaga os dados persistidos
docker compose down -v
```

---

## 6. Endpoints da API e Testes (`curl`)

> *(Nota para Windows PowerShell: utilize `curl.exe` para evitar conflito com o alias `Invoke-WebRequest`. No ambiente local utiliza-se a porta `8084`; nos logs do ensaio do GitHub Actions a porta configurada é `8082`.)*

### `GET /health`
Verifica a saúde da aplicação e da conectividade com o banco de dados:

```bash
curl -i http://localhost:8084/health
```

* **Banco disponível (`HTTP 200 OK`):**
  ```json
  {"status":"ok","database":"ok"}
  ```
* **Banco indisponível (`HTTP 503 Service Unavailable`):**
  ```json
  {"status":"unavailable","database":"unavailable"}
  ```

### `GET /api/tabela`
Retorna a classificação atualizada e os indicadores probabilísticos:

```bash
curl -i http://localhost:8084/api/tabela
```

* **Retorno esperado (`HTTP 200 OK`):** JSON contendo `status: "ok"`, identificação da temporada (`temporada: 1`) e a lista ordenada dos clubes com suas métricas.

---

## 7. Evidências de DevSecOps e Ensaio de Deploy

* **Imagem Docker Validada (GHCR):** `ghcr.io/mhsilvaworks/brasileirao-risk-monitor:sha-7d3a87c56d6d903d875a49a8a55b2dafca308a99` (`sha256:37c77de7eaf0d3aeeebcd0cc1ba510de53bf3fae6d5e45d369a9a80a5e7ea4ed`).
* **Auditoria de Dependências (`composer audit`):** Validada com sucesso no passo **"Auditar dependências"** do *run* de publicação da imagem no GitHub Actions, sem vulnerabilidades conhecidas bloqueantes.
* **Saúde dos Contêineres, Logs e Recuperação de Falha:** Comprovada no passo **"Validar API e recuperar banco"** do ensaio automatizado com a imagem publicada do GHCR (porta `8082`), registrando `docker compose ps`, logs dos serviços e a transição completa de resiliência no endpoint `/health`: **`200` (operação normal) → `503` (interrupção do MySQL) → `200` (recuperação automática após restabelecimento do banco)**.