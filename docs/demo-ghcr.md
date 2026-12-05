# Ensaio de deploy e rollback com GHCR

Use um projeto Compose de demonstração e portas disponíveis. São necessárias duas imagens publicadas por SHA que incluam os endpoints da #6 e sejam compatíveis com o mesmo schema. Use o checkout da primeira versão para preparar o schema e compare o schema das duas versões antes de executar. Caso haja uma mudança incompatível, prepare e teste a restauração do banco em ambiente separado antes de usar essas imagens para o ensaio.

A CI executa lint, PHPUnit e `composer audit` antes do job que constrói e envia a imagem ao GHCR. Este ensaio implanta a imagem publicada em Docker Compose local.

## Preparar a demonstração

Configure o `.env` e as credenciais conforme o README. Crie um override local fora do repositório. O Compose precisa aceitar a marcação `!reset`.

```yaml
services:
  app:
    build: !reset null
    image: "${ARENA_DEMO_IMAGE:?Informe a imagem GHCR por SHA}"
```

Em Bash, ajuste o caminho do override e substitua os dois SHAs:

```bash
imagem_anterior=ghcr.io/mhsilvaworks/brasileirao-risk-monitor:sha-SHA_ANTERIOR
imagem_nova=ghcr.io/mhsilvaworks/brasileirao-risk-monitor:sha-SHA_NOVO
export APP_PORT=8083
export ARENA_DEMO_IMAGE="$imagem_anterior"
base_url="http://localhost:$APP_PORT"
compose=(docker compose -p arena-demo -f docker-compose.yml -f /tmp/arena-ghcr.yml)
"${compose[@]}" pull app db
"${compose[@]}" up -d --no-build --wait
"${compose[@]}" exec -T app php scripts/sync-and-calculate.php
"${compose[@]}" ps
curl -fsS "$base_url/health"
curl -fsS "$base_url/api/tabela"
```

## Detectar falha e recuperar

Pare apenas o banco da demonstração. O healthcheck da imagem verifica o Apache, enquanto o endpoint `/health` precisa detectar a falha do banco (#6).

```bash
"${compose[@]}" stop db
curl -sS -w '\nHTTP %{http_code}\n' "$base_url/health"
"${compose[@]}" ps -a
"${compose[@]}" logs --tail=30 app db
"${compose[@]}" up -d --no-build --wait db
curl -fsS "$base_url/health"
curl -fsS "$base_url/api/tabela"
```

Registre o HTTP 503 esperado durante a falha e o 200 esperado após recuperar. Revise os logs antes de anexá-los.

## Atualizar e voltar à versão anterior

```bash
tabela_antes=$(mktemp)
curl -fsS "$base_url/api/tabela" > "$tabela_antes"

export ARENA_DEMO_IMAGE="$imagem_nova"
"${compose[@]}" pull app
"${compose[@]}" up -d --no-build --no-deps --wait app
"${compose[@]}" ps
curl -fsS "$base_url/health"
curl -fsS "$base_url/api/tabela"

export ARENA_DEMO_IMAGE="$imagem_anterior"
"${compose[@]}" up -d --no-build --no-deps --wait app
"${compose[@]}" ps
curl -fsS "$base_url/health"
tabela_depois=$(mktemp)
curl -fsS "$base_url/api/tabela" > "$tabela_depois"
diff -u "$tabela_antes" "$tabela_depois"
```

Compare temporada, clubes e pontos se o JSON incluir campos voláteis. Mantenha o mesmo projeto Compose e o mesmo volume MySQL, e execute a carga apenas antes da atualização. Registre os dois SHAs e digests, o estado dos serviços, os códigos HTTP e a comparação dos dados no README (#29) e no PDF (#33). O resultado depende da integração da #6, da publicação das imagens e da execução do ensaio em um host com acesso ao Docker.
