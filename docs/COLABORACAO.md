# Rastreabilidade e Colaboração (Issue #32)

Este documento registra a organização do fluxo de trabalho em Git, o histórico de *branches*, os *Pull Requests* (PRs) mesclados e a integração contínua (CI/CD) do projeto **brasileirao-risk-monitor**.

---

## 1. Fluxo de Branches (Git Flow Simplificado)

O repositório utiliza a branch `main` como linha principal estável e branches isoladas por funcionalidade (`feat/*`) e documentação (`docs/*`), exigindo integração via Pull Request:

* **`main`**: Versão principal integrada e validada do sistema.
* **Banco de Dados e Persistência:**
  * `feat/database-schema-seed-v2` e `feat/database-seed` — Modelagem relacional (`schema.sql`), chaves estrangeiras (`ON DELETE SET NULL`) e carga inicial.
  * `feat/usuario-repository` — Camada de persistência de usuários com *whitelist* e tipagem estrita (`bindValue`).
  * `feat/clube-repository-and-standings` — Repositório de clubes e dados de classificação.
* **Autenticação, Portal e Perfil:**
  * `feat/issue-43-access-portal` — Controle de sessão (prevenção contra IDOR), proteção CSRF (HTTP 403) e gestão de perfil (`perfil.php`).
* **Motor Estatístico, API e Interface:**
  * `feat/standings-service`, `feat/probabilidades-motor-estatistico` e `feat/issue-11-monte-carlo` — Cálculo de probabilidades e simulador Monte Carlo.
  * `feat/api-sync-db` e `feat/sync-service` — Endpoints de API e sincronização de dados.
  * `feat/issue-44-global-layout`, `feat/issues-15-16-dashboard-radiography` e `feat/simulador-ui` — Layout global, radiografia por clube e calculadora de placares.
* **Infraestrutura, CI/CD e Documentação:**
  * `feat/devops-ci-cd` — Automação de esteira CI/CD, conteinerização Docker e verificações DevSecOps.
  * `docs/readme-colaboracao-entrega` — Consolidação do `README.md`, rastreabilidade de colaboração e evidências finais.

---

## 2. Histórico de Pull Requests Mesclados

Principais integrações registradas no histórico da branch `main` (extraídas via `git log`):

| PR | Branch de Origem | Escopo da Entrega | Commit de Merge |
| :--- | :--- | :--- | :--- |
| **#69** | `feat/issue-43-access-portal` | Portal de acesso, autenticação e gerenciamento de perfil seguro (`perfil.php`) | `ab6b9f9` |
| **#70** | `feat/issue-44-global-layout` | Componentes globais de layout compartilhado | `aac169d` |
| **#73** | `feat/issue-11-monte-carlo` | Implementação do simulador Monte Carlo da Série A | `ff4f7d3` |
| **#74** | `feat/radiografia-probabilidades` | Radiografia probabilística por clube | `5985461` |
| **#75** | `feat/calculadora-placares-visao-geral` | Calculadora de placares na Visão Geral | `7d78ac3` |
| **#76** | `feat/issues-15-16-dashboard-radiography` | Dashboard principal e radiografia estatística | `289a24c` |
| **#77** | `feat/minha-versao-arena` | Integração final da versão ARENA e configurações locais/Docker | `e42f6f8` |

*(Observação: Os PRs da API `#6` e de Compose/DevSecOps `#25` / `#28` / `#31` serão adicionados aqui assim que concluídos no ensaio final).*

---

## 3. Execuções de Integração Contínua (GitHub Actions)

* **URL geral da aba Actions:** `https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions`
* **Execuções validadas na branch `main` (Workflow `CI`):**
  - **CI #42 (Merge PR #77 — Integração final na `main`):** https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions/runs/46477404866
  - **CI #36 (Merge PR #73 — Simulador Monte Carlo na `main`):** https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions/runs/46470844884
  - **CI #20 (Merge PR #69 — Portal de acesso e perfil seguro na `main`):** https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions/runs/45989033831