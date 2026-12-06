# Ensaio de deploy e rollback com GHCR

Use um projeto Compose de demonstração, portas disponíveis e uma imagem GHCR por SHA com os endpoints da #6. Para executar também o ensaio opcional de rollback, prepare duas imagens compatíveis com o mesmo schema.

A CI executa lint, PHPUnit e `composer audit` antes do job que constrói e envia a imagem ao GHCR. Este ensaio implanta a imagem publicada em Docker Compose local.

## Preparar a demonstração

Configure o `.env` e as credenciais conforme o README. Crie um override local fora do repositório. O Compose precisa aceitar a marcação `!reset`.

```yaml
services:
  app:
    build: !reset null
    image: "${ARENA_DEMO_IMAGE:?Informe a imagem GHCR por SHA}"
```

Em Bash, ajuste o caminho do override e informe o SHA da imagem demonstrada:

```bash
imagem_anterior=ghcr.io/mhsilvaworks/brasileirao-risk-monitor:sha-7d3a87c56d6d903d875a49a8a55b2dafca308a99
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

## Explicar atualização e rollback

Para atualizar, selecione a nova tag por SHA e recrie somente o serviço `app`. Para rollback, volte à tag anterior preservando o mesmo projeto Compose e volume MySQL. Confira a compatibilidade de schema antes da troca. Os comandos abaixo permitem executar um ensaio adicional se houver uma segunda imagem compatível.

```bash
imagem_nova=ghcr.io/mhsilvaworks/brasileirao-risk-monitor:sha-SHA_NOVO
```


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

Compare temporada, clubes e pontos se o JSON incluir campos voláteis. Mantenha o mesmo projeto Compose e o mesmo volume MySQL, e execute a carga apenas antes da atualização. Registre o SHA e digest da imagem demonstrada, o estado dos serviços e os códigos HTTP. Se executar a troca de versão, inclua os dois SHAs, digests e a comparação dos dados no README (#29) e no PDF (#33). O resultado depende da integração da #6, da publicação da imagem e da execução do ensaio em um host com acesso ao Docker.

## Evidência do ensaio com o GHCR

O [ensaio automatizado](https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions/runs/47586988515) baixou `ghcr.io/mhsilvaworks/brasileirao-risk-monitor:sha-7d3a87c56d6d903d875a49a8a55b2dafca308a99` (`sha256:37c77de7eaf0d3aeeebcd0cc1ba510de53bf3fae6d5e45d369a9a80a5e7ea4ed`) e iniciou Apache/PHP e MySQL via Compose com banco descartável. Com os dados de teste, `GET /api/tabela` retornou HTTP 200 e a classificação esperada. `GET /health` retornou HTTP 200 com o banco ativo, 503 com o banco parado e 200 após reiniciar o banco. A [CI que publicou a imagem](https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions/runs/47586413371) também passou na auditoria de dependências.
