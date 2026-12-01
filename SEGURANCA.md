# SEGURANCA.md — Medidas de segurança implementadas e justificativas

Projeto **Chama Central** (MarTech) — Atividade Final, Desenvolvimento Full Stack 2026-2.
Este documento descreve **o que foi implementado, onde está e por quê**, incluindo os
achados da auditoria de segurança (seção 8 do enunciado).

---

## 1. Modelo de ameaças

**Perfis:** anônimo (não autenticado) · funcionário (Carlos/Mariana) · administrador (Roberto).

**Atacantes considerados:**
1. **Visitante anônimo** tentando acessar páginas privadas pela URL;
2. **Funcionário mal-intencionado** tentando ver/editar/excluir chamados de terceiros,
   alterar o status, ou escalar para administrador pela URL/formulário;
3. **Site malicioso** tentando fazer o navegador do usuário enviar requisições
   autenticadas (CSRF);
4. **Injetor de SQL/XSS** enviando payloads nos campos;
5. **Vazamento de dados** (banco, sessão, erros internos).

**Fora de escopo:** desafios adicionais da seção 12 (bloqueio de login, expiração de
sessão por inatividade, log de auditoria, pesquisa/paginação) — decidido não
implementar enquanto os requisitos obrigatórios fossem concluídos; nenhum deles é
exigido para a nota máxima.

## 2. Medidas por requisito (RS01–RS10)

| Req. | Medida | Arquivo(s) | Justificativa |
|------|--------|-----------|---------------|
| **RS01** — senhas | `password_hash()` (bcrypt) no cadastro e no seed; `password_verify()` no login. Nunca texto puro | `cadastrar.php`, `login.php`, `db/seed.sql` | Se o banco vazar, as senhas não são recuperáveis; `password_verify` compara em tempo constante |
| **RS02** — páginas privadas | `exigeLogin()` chamado no topo de **toda** página privada; anônimo é redirecionado | `includes/auth.php` + todas as páginas `.php` | A proteção está no servidor, não no HTML |
| **RS03** — permissões por perfil | `exigePerfil('administrador')` nas ações exclusivas; dados filtrados por perfil nas listagens | `includes/auth.php`, `chamado_acoes.php`, `chamados.php`, `painel.php` | Um funcionário não executa rotas de admin nem vê dados alheios, mesmo digitando a URL |
| **RS04** — SQL Injection | **PDO com prepared statements reais** (`ATTR_EMULATE_PREPARES = false`); nenhuma consulta montada com concatenação de dado | `includes/config.php` + todos os acessos a banco | O dado nunca vira sintaxe; testado com payloads (`OR 1=1`, `DROP TABLE`) |
| **RS05** — XSS | Escape `e()` (`htmlspecialchars` ENT_QUOTES) em **toda** saída de dado; mensagens de erro/ok por mapa fixo de códigos (nada refletido da URL) | `includes/funcoes.php`, `cabecalho.php`, páginas | Impede execução de script em qualquer lugar em que dado do usuário aparece |
| **RS06** — IDOR | Consultas de detalhe/edição/exclusão sempre filtradas pelo `user_id` **da sessão** (nunca do request); `id` da URL precisa ser dono ou admin → senão `403 Acesso negado` | `chamado_detalhe.php`, `chamado_editar.php`, `chamado_excluir.php` | Trocar o número na URL não expõe registros de terceiros |
| **RS07** — CSRF | Token por sessão (`hash_equals`) em **toda** operação POST que altera dados; nos formulários estáticos o token vem de `csrf_token.php` via JS; camada extra de Origin/Referer | `includes/csrf.php`, `csrf_token.php`, `index.html`, `cadastro.html` | Impede que site malicioso dispare ações no navegador da vítima (ver §4.1 — F1) |
| **RS08** — sessão | `use_strict_mode`, cookie `HttpOnly` + `SameSite=Lax`, `session_regenerate_id(true)` no login, `session_destroy()` no logout | `includes/config.php`, `login.php`, `logout.php` | Previne fixação/roubo de sessão e logout efetivo |
| **RS09** — validação no servidor | Todas as entradas aparadas, limites de tamanho, `filter_var` de e-mail, listas fixas de categoria/prioridade/status, `ctype_digit`+cast de `id` | todas as páginas | O front-end também valida, mas **nunca** é a única barreira |
| **RS10** — anti-escalonamento | O campo `perfil` **nunca é lido da requisição**; INSERT fixo `'funcionario'`; admin nasce apenas no seed; botão/rota de admin recusado no servidor | `cadastrar.php`, `db/seed.sql`, `chamado_acoes.php` | Enviar `perfil=admin` no POST não tem efeito (testado) |

**Complementos (não exigidos, adotados por segurança):**
- Headers `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`,
  `Referrer-Policy: same-origin` em toda resposta PHP (`includes/config.php`);
- `display_errors = off` + `set_exception_handler` → falhas inesperadas mostram uma
  página 500 genérica e vão para o log do Apache (`includes/config.php`);
- Hash “fantasma” no login: e-mail inexistente ainda executa `password_verify()` para
  responder igual (anti-enumeração de usuários);
- Logout **somente por POST com token** (não há CSRF de logout via `<img>`/link);
- Falhas de login respondem sempre igual (mesmo redirect `erro=credenciais`).

## 3. Credenciais e dados

- **Nenhuma credencial real no repositório.** O usuário `root` sem senha é o padrão
  de instalação do XAMPP local, sem segredo algum.
- A senha `senha123` aparece apenas como **fictícia de demonstração** (documentada
  no README) e no banco exclusivamente como **hash bcrypt**.
- Todos os dados de negócio (usuários, chamados) são inventados (`db/seed.sql`).

## 4. Auditoria de segurança (seção 8 do enunciado)

A auditoria seguiu o prompt: *“Atue como um auditor de segurança… identifique falhas
concretas, indique os arquivos afetados, classifique a gravidade e proponha testes
locais. Não altere o código até que eu aprove as correções.”* As correções foram
aprovadas pelo aluno e aplicadas com regressão completa.

### 4.1 Vulnerabilidades **identificadas durante a auditoria** (diferentes das demais)

| ID | Falha concreta | Arquivo(s) | Gravidade | Correção aplicada | Teste local |
|----|----------------|-----------|-----------|-------------------|-------------|
| **F1** | `login.php` e `cadastrar.php` aceitavam POST **sem token CSRF** (formulário estático não emite token) — mitigado apenas por Origin/Referer, mas o RS07 exige token em operação que altera dados | `index.html`, `cadastro.html`, `login.php`, `cadastrar.php`, novo `csrf_token.php` | **Média** | Endpoint emite o token em JSON; JS dos HTMLs preenche o campo oculto; o servidor **exige** o token (`?erro=csrf`) | `POST` sem token → rejeitado e nada gravado; com token → OK |
| **F2** | `display_errors=On` no XAMPP: exceção não tratada (ex.: MySQL fora do ar) imprimia stack trace com SQL e caminhos no browser | `includes/config.php` | **Média** | `display_errors=0` + `set_exception_handler` → log no Apache (fora do webroot) + página 500 genérica | Desligar o MySQL → página genérica, sem `SQLSTATE`/caminhos; religar → sistema normal |
| **F4** | `confirm()` recebia o **título do usuário** dentro de atributo JS (`e(addslashes())` — seguro, mas frágil) | `chamados.php` | Informativa | Passou a usar apenas o ID: `confirm('Excluir o chamado #123?')` | Título `');alert(1);//` → confirm sem erro JS, título exibido escapado |
| **F5** | Ausência de headers de segurança | `includes/config.php` | Informativa | Três headers enviados em toda resposta PHP | `curl -I` confirma os headers |

### 4.2 Riscos **aceitos e justificados** (documentados, sem correção de código)

| ID | Risco | Gravidade | Justificativa |
|----|-------|-----------|---------------|
| **F3** | Mensagem “e-mail já cadastrado” no cadastro permite **enumeração de contas** | Baixa | O feedback é exigido pelo RF01; mitigado pela resposta genérica no login e pelo hash fantasma. Eliminaria exigiendo e-mail de confirmação — fora do escopo |
| **F6** | Cookie de sessão com `secure=false` | Informativa | Obrigatório em `http://localhost` (HTTP); em produção com HTTPS basta trocar para `true` (linha comentada em `config.php`) |

### 4.3 Resultado da auditoria

**12/12 testes oficiais aprovados (51/51 verificações), 0 reprovados, 0 não
testados** — detalhes e evidências em [TESTES.md](TESTES.md).
Nenhuma falha permaneceu após as correções aprovadas.

## 5. Resumo para revisão rápida

```
Anônimo  → só index.html, cadastro.html, login.php, cadastrar.php, csrf_token.php
Funcionário → CRUD apenas dos SEUS chamados; edita/exclui só "Pendente"
Administrador → todos os chamados + fluxo de status + resposta
Ninguém  → escalar perfil, executar SQL, refletir JS, burlar CSRF/IDOR
```
