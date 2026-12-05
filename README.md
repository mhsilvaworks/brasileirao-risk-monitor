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
   * Atualização restrita por *whitelist* de colunas (prevenção contra **Mass Assignment**) e vinculação estrita de tipos via `bindValue` (`PARAM_STR`, `PARAM_INT`, `PARAM_NULL`), eliminando **SQL Injection** e garantindo conformidade em análises estáticas (SAST).

---

## 3. Rastreabilidade e Integração Contínua (CI/CD)

* **Histórico completo de Branches, Pull Requests e GitHub Actions:** consulte [`docs/COLABORACAO.md`](docs/COLABORACAO.md).
* **Pipeline de CI:** [https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions](https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions)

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
  * `sha-8f4ee529080c8eb291674f4fe05ce276003e63e2`: imagem associada ao commit da publicação.
* **Digest verificado na publicação:**
  * `sha256:52c1d7dd7c7c99292346e8e001705577011fc39cc873680e2d66540c94f2cf4e`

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
* **PHP 8.3 com Apache**, na porta `8082`.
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

### 5. Parar os serviços

```bash
# Preserva o volume e os dados
docker compose down

# Atenção: remove o volume e apaga os dados persistidos
docker compose down -v
```

---

## 6. Endpoints da API e Testes (`curl`)

> *(Nota para Windows PowerShell: utilize `curl.exe` para evitar conflito com o alias `Invoke-WebRequest`.)*

### `GET /health`
> `[AGUARDANDO ENSAIO — Colar comando curl.exe (porta 8082) e resposta JSON esperada fornecidos pelo Thales]`

### `GET /api/tabela`
> `[AGUARDANDO ENSAIO — Colar comando curl.exe (porta 8082) e resposta JSON esperada fornecidos pelo Thales]`

---

## 7. Evidências de DevSecOps e Ensaio de Deploy

* **Imagem Docker Validada (GHCR):** `ghcr.io/mhsilvaworks/brasileirao-risk-monitor:sha-8f4ee529080c8eb291674f4fe05ce276003e63e2` (`sha256:52c1d7dd7c7c99292346e8e001705577011fc39cc873680e2d66540c94f2cf4e`)
* **Auditoria de Dependências (`composer audit`):** `[AGUARDANDO ENSAIO — Colar saída/evidência]`
* **Saúde dos Contêineres, Logs e Recuperação de Falha:** `[AGUARDANDO ENSAIO — Colar evidências coletadas no ensaio]`