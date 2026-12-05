# Monitor de Risco Brasileirão (Série A) — ARENA_

Sistema de monitoramento probabilístico, simulação Monte Carlo e gestão de perfil de torcedores da Série A do Campeonato Brasileiro, estruturado com **CI/CD**, conteinerização **Docker** e segurança **DevSecOps (*Shift-Left*)**.

---

## 1. Identificação e Equipe

* **Dupla Inscrita em DevOps (Avaliação e Entrega Moodle):**
  * `[Rodrigo Marcondes Casseres de Paiva]` — RA: `[22509503]`
  * `[Matheus Henrique da Silva]` — RA: `[14238938674]`
  * `[Thales de Freitas Dias]` — RA: `[22510038]`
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
* **Pipeline de CI:** https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions

---

## 4. Build e Execução Isolada da Imagem Docker

Para construir somente a imagem PHP 8.3 com Apache, sem iniciar o MySQL:

```bash
docker build -t brasileirao-risk-monitor:latest .