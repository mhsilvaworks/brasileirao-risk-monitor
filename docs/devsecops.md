# Verificação DevSecOps

## Controles existentes

| Controle | Evidência |
| --- | --- |
| Configuração externa | `.env.example` contém valores de exemplo. O Compose recebe senhas e token por ambiente e exige as senhas. `git check-ignore .env` confirmou a exclusão do arquivo local. `.dockerignore` exclui `.env` e `.env.*` da imagem. |
| Token da fonte de partidas | `ApiDataProvider` envia o token no cabeçalho `X-Auth-Token` do backend. O navegador recebe os dados processados pela aplicação. |
| Portal | `AuthService` usa `password_hash` e `password_verify`. Cadastro e perfil validam CSRF. Os repositórios usam PDO e parâmetros nas consultas com entrada de usuário. O portal escapa valores conforme o contexto do HTML. |
| Logs | `Logger` sanitiza chaves sensíveis, incluindo senhas, token, cabeçalhos de autenticação, cookies e identificadores de sessão. A filtragem depende dos dados e formatos recebidos. |
| CI e publicação | `.github/workflows/ci.yml` define `contents: read`. O job de publicação recebe também `packages: write` e autentica no GHCR com `secrets.GITHUB_TOKEN`. Ele depende do job de testes e auditoria e roda em push na main. |

## Evidências e limites

- No checkout disponível, `git log --all --format=%H -- .env` não retornou commits, e `git ls-files '*env*'` listou apenas `.env.example`. Uma inspeção por padrões nas alterações do histórico local não encontrou os formatos pesquisados de tokens GitHub, AWS, chaves privadas ou token hexadecimal de 32 caracteres atribuído a `FOOTBALL_DATA_TOKEN`. A inspeção foi limitada às referências locais e a esses padrões. Se surgir uma ocorrência, registre somente o caminho e o commit e revogue ou rotacione a credencial.
- O passo **Auditar dependências** (`composer audit`) passou no [run da main que publicou a imagem com a API](https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions/runs/47586413371). A auditoria roda antes da publicação e interrompe o pipeline quando falha.
- No [ensaio da imagem publicada](https://github.com/mhsilvaworks/brasileirao-risk-monitor/actions/runs/47586988515), os testes confirmaram os campos esperados para saúde e classificação e a resposta genérica de indisponibilidade. A revisão do trecho de logs de Apache e MySQL exibido durante a falha encontrou os códigos HTTP esperados e mensagens operacionais, sem credenciais reais, identificadores de sessão ou stack traces. O ambiente usou credenciais descartáveis e dados sintéticos.
