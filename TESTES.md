# TESTES.md — Resultados dos testes realizados

Projeto **Chama Central** (MarTech) — Atividade Final, Desenvolvimento Full Stack 2026-2.

> *“A afirmação da IA de que o código é seguro não substitui os testes.”*
> Por isso **todos os testes abaixo foram executados de fato** contra o servidor
> local (Apache + MySQL do XAMPP) e seus resultados registrados aqui.

---

## 1. Ambiente e como executar

- **Ambiente:** XAMPP local (`http://localhost/Atividade-final/`), PHP via Apache, MySQL `chama_central`.
- **Suítes:** scripts PowerShell (`Invoke-WebRequest` + `curl.exe` + `mysql.exe`)
  que autenticam, extraem tokens CSRF e fazem as verificações HTTP/SQL.
- **Os testes são destrutivos** (criam/editam/excluem dados). Antes de cada
  execução, restaurar o estado inicial:
  ```bat
  mysql -u root < db\seed.sql
  ```
- Os resultados abaixo correspondem à **execução final** (pós-correções), com seed restaurado.

## 2. Resultados por etapa (regressão completa)

| Suíte | Escopo | Resultado |
|-------|--------|-----------|
| Etapa 3 — Autenticação | login/cadastro/logout/sessão/escalona­mento | **23/23 aprovações** |
| Etapa 4 — CRUD e funcionalidade | RF01–RF05, permissões, fluxo, XSS/SQLi no CRUD | **48/48 aprovações** |
| Auditoria — checklist oficial | 12 testes da seção 8 do enunciado | **51/51 verificações** |
| Correção F2 (erros internos) | MySQL fora do ar → página 500 sem vazamento | **7/7 aprovações** |
| Correção F4+F5 (confirm/headers) | confirm só com ID + headers de segurança | **9/9 aprovações** |

**Total: 138 verificações executadas · 138 aprovadas · 0 reprovadas.**

## 3. Checklist oficial de auditoria (12 testes — seção 8)

| # | Teste | Como foi executado | Resultado |
|---|-------|--------------------|-----------|
| 1 | **Acesso sem autenticação** — acessar página privada sem login | GET de `painel/chamados/detalhe/editar/novo` + POST `excluir`/`acoes` sem sessão → todas redirecionam (`erro=acesso`), sem vazar dados | [x] **Aprovado** |
| 2 | **Credenciais inválidas** — login com senha incorreta | Senha errada, e-mail inexistente e senha vazia → sempre recusados, com **mesma resposta** (sem revelar se o e-mail existe) | [x] **Aprovado** |
| 3 | **Armazenamento de senhas** — inspecionar tabela de usuários | SQL na tabela `users`: 3/3 com hash `$2y$` (bcrypt), **0** em texto puro (nenhuma contém `senha123` nem hash curto) | [x] **Aprovado** |
| 4 | **Acesso a registros de terceiros (IDOR)** — como Carlos, abrir chamado de Mariana | Mariana com ID alterado (`id=1`): detalhe → `403`, editar → `403`, excluir → `403` e registro intacto no banco | [x] **Aprovado** |
| 5 | **Escalonamento de privilégios** — cadastrar manipulando o campo de perfil | POST com `perfil=administrador`, `admin=1`, `level=99` → conta gravada como **funcionario**; apenas 1 admin no banco (seed) | [x] **Aprovado** |
| 6 | **Acesso administrativo indevido** — como funcionário, rota administrativa | POST em `chamado_acoes.php` → `403 Acesso negado` no servidor; formulário admin **oculto** na interface; status do chamado não muda | [x] **Aprovado** |
| 7 | **Manipulação de status** — alterar status com conta de funcionário | Campos injetados (`status`, `novo_status`, `resposta`) na edição → só os campos permitidos mudam; colunas de status/resposta **inalteradas**; ação direta → `403` | [x] **Aprovado** |
| 8 | **SQL Injection** — entradas especiais nos formulários | `' OR '1'='1'` no login → não autentica; payload `'); DROP TABLE users; --` gravado como **dado literal**; tabelas intactas; `id` não numérico → redireciona sem dados | [x] **Aprovado** |
| 9 | **Cross-Site Scripting (XSS)** — HTML/JS nos campos | `<script>`, `<img onerror>`, `<svg onload>` em título, descrição, resposta e **nome** → exibidos sempre como texto (`&lt;script&gt;…`), nunca executados (listagem, detalhe e painel) | [x] **Aprovado** |
| 10 | **CSRF** — requisição de alteração sem token válido | Sem token → `403`; token inválido → `403`; **token de outra sessão** → `403`; login e cadastro sem token → rejeitados (`erro=csrf`, nada gravado); logout sem token → `403` | [x] **Aprovado** |
| 11 | **Restrição de edição** — editar/excluir chamado em atendimento | GET e POST de edição de chamado **em atendimento/resolvido** → `403` (revalidado no servidor); exclusão idem; registros intactos | [x] **Aprovado** |
| 12 | **Encerramento da sessão** — logout e acessar página privada | ID da sessão **regenerado** após o login (RS08); após `logout.php` (POST + token) a mesma sessão é **bloqueada** no painel | [x] **Aprovado** |

```
Total: 12 aprovados / 0 reprovados / 0 não testados (12 testes).
```

> Caso algum teste falhe, a causa é identificada e corrigida **antes** de registrar o
> resultado. Exemplo real: na primeira execução do checklist, a falha registrada era
> de um erro no próprio script de teste (pareamento errado de sessão/token), não do
> sistema — o teste foi corrigido, o seed restaurado e a suíte reexecutada em verde.

## 4. Correções da auditoria — testes específicos

| Correção | Teste executado | Resultado |
|----------|-----------------|-----------|
| **F1** — token CSRF em login/cadastro | `POST` sem token → `erro=csrf` **sem gravar nada**; com token (via `csrf_token.php`, como o JS faz) → OK; regressão das3 suítes | Aprovado |
| **F2** — erros internos sem vazamento | MySQL **desligado** → login devolve página 500 genérica, sem `SQLSTATE`/`PDOException`/caminhos; exceção no log do Apache; MySQL religado → sistema normal | Aprovado (7/7) |
| **F4** — `confirm()` sem dado do usuário | Chamado com título `');alert(1);//` → botão usa `confirm('Excluir o chamado #123?')`, título exibido escapado, nenhum JS cru | Aprovado |
| **F5** — headers de segurança | `curl -I` em página pública e autenticada: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: same-origin` | Aprovado |

## 5. Validação individual da aprendizagem — 15 perguntas (seção 11)

**1. Qual é a diferença entre autenticação e autorização?**
Autenticação é **verificar quem é** o usuário (e-mail + senha → sessão, em
`login.php`). Autorização é **verificar o que ele pode fazer** depois de autenticado
(perfil funcionário × administrador, aplicado em `includes/auth.php` com
`exigeLogin()`/`exigePerfil()`). No Chama Central as duas coisas são checadas **no
servidor**: autenticação em toda página privada, autorização nas rotas de admin
(`chamado_acoes.php`) e no recorte dos dados (`WHERE user_id = ?` da sessão).

**2. Por que as senhas não devem ser armazenadas em texto puro?**
Porque qualquer vazamento do banco (SQL Injection, backup perdido, servidor
comprometido) exporia imediatamente todas as senhas — inclusive as reutilizadas
por usuários em outros sistemas. Aqui as senhas passam por `password_hash()`
(bcrypt) e são conferidas com `password_verify()`; a inspeção da tabela `users`
(checklist, teste 3) confirma **zero** senhas em texto puro.

**3. Qual é a diferença entre hashing e criptografia?**
Hashing é **unidirecional**: transforma os dados em uma “impressão” irreversível,
usada para comparação (é o caso do bcrypt nas senhas). Criptografia é
**bidirecional** e depende de chave: o que se cifra pode ser decifrado — útil para
dados que precisam ser recuperados, mas inadequada para senhas, pois quem tem a
chave (ou quebra o algoritmo) lê tudo.

**4. Como o sistema identifica o usuário autenticado?**
Por meio da **sessão PHP**: após validar as credenciais, `login.php` chama
`session_regenerate_id(true)` e grava `$_SESSION['user_id']`, `nome` e `perfil`.
Todas as páginas privadas chamam `exigeLogin()`, que lê esses índices e redireciona
para o login se estiverem vazios. O navegador só carrega o identificador da sessão
em um cookie `HttpOnly` (não acessível por JavaScript).

**5. Em qual arquivo é realizada a verificação das permissões?**
Em **`includes/auth.php`** — com `exigeLogin()` (RS02) e `exigePerfil()`
(RS03), chamados no topo de cada página/ação. É nele que “moram” as regras de
acesso; a listagem também é recortada por perfil em `chamados.php`/`painel.php`
(RS06) usando o id da sessão.

**6. Por que ocultar um botão não impede uma operação indevida?**
Porque a interface é apenas apresentação: qualquer pessoa pode reenviar a mesma
requisição com `curl`, alterar o HTML ou digitar a URL. A garantia precisa estar no
**servidor**. No projeto isso é duplo: o formulário de administrador nem é renderizado
para o funcionário **e**, mesmo que ele envie o POST na mão, `chamado_acoes.php`
responde `403 Acesso negado` (teste 6 do checklist).

**7. O que acontece se um funcionário alterar o ID de um chamado na URL?**
O servidor recusa. `chamado_detalhe/editar/excluir.php` validam que o chamado
pertence ao `user_id` da sessão (ou que o usuário é administrador); caso contrário
retornam `403 Acesso negado` **sem exibir nenhum dado**. Testado com Mariana
alterando para `id=1` (chamado do Carlos) — detalhe, edição e exclusão negados
(checklist, teste 4).

**8. Como prepared statements ajudam a prevenir SQL Injection?**
A consulta é enviada ao MySQL **com placeholders** (`?`/`:nome`) e compilada pelo
servidor *antes* de os dados chegar; os valores viajam por canal separado e nunca
são interpretados como sintaxe. Aqui o PDO roda com
`ATTR_EMULATE_PREPARES = false` (compilação real, não emulação no PHP) e **todas**
as consultas usam `prepare()` — as três consultas sem placeholder são strings
fixas. Testes com `' OR '1'='1'` e `DROP TABLE` não autenticaram nem derrubaram
nada (checklist, teste 8).

**9. Qual é a finalidade de um token CSRF?**
Provar que a requisição partiu do **nosso** formulário e não de um site malicioso
que se aproveitou da sessão aberta da vítima. O token é gerado por sessão
(`includes/csrf.php`), entregue em campo oculto, comparado com `hash_equals()` e
exigido em **toda** operação que altera dados — inclusive login/cadastro, cujo
formulário é estático e busca o token em `csrf_token.php` (correção F1 da
auditoria). Sem/inválido → `403` (checklist, teste 10).

**10. Como sua aplicação impede que um funcionário se torne administrador?**
O campo `perfil` **nunca é lido da requisição** (`cadastrar.php` grava a constante
`'funcionario'`; RS10), o administrador só nasce do `db/seed.sql`, as rotas de
admin exigem `exigePerfil('administrador')` no servidor e as ações de status estão
em `chamado_acoes.php` (bloqueada para funcionários). Testado enviando
`perfil=administrador&admin=1&level=99` no cadastro: a conta virou funcionária e o
banco continua com exatamente **1** administrador (checklist, teste 5).

**11. Por que a validação de formulários no front-end não é suficiente?**
Porque o JavaScript/HTML podem ser contornados (requisição feita à mão, campo
removido, `maxlength` ignorado). Toda validação é **repita no servidor**: tamanho,
formato de e-mail, listas de categoria/prioridade/status, senhas mínimas e
regras de status — todos em PHP. Exemplos: `chamado_novo.php` recusa título vazio
independente do HTML; o cadastro confere `perfil` no servidor, não no formulário.

**12. Como você garante que o logout encerra a sessão?**
`logout.php` só aceita **POST com token CSRF** (impede logout forjado por link/imagem)
e executa `session_unset()` + `session_destroy()` + expiração do cookie. O teste 12
comprova: após o logout, a **mesma** sessão não acessa mais o painel e é obrigada a
autenticar de novo; e o ID da sessão já havia sido regenerado no login (RS08).

**13. Qual vulnerabilidade a IA identificou durante a auditoria?**
A auditoria de código identificou, entre outras: **F1 (média)** — login e cadastro
aceitavam POST **sem token CSRF**, pois o formulário é estático (mitigado só por
Origin/Referer); **F2 (média)** — `display_errors=On` podia vazar stack trace com
SQL e caminhos em erro inesperado; e as informativas **F4** (`confirm()` com título
do usuário em atributo JS) e **F5** (ausência de headers de segurança). F1, F2, F4
e F5 foram **corrigidas após aprovação** e retestadas. As demais observações
(**F3** enumeração de e-mail no cadastro e **F6** cookie `secure=false` em HTTP
local) são **riscos aceitos e justificados** em `SEGURANCA.md` §4.2 — a seção 4.1
desse documento distingue exatamente o que foi identificado na auditoria.

**14. Qual decisão sugerida pela IA você precisou revisar ou modificar?**
A sugestão inicial era manter os formulários de login/cadastro protegidos **apenas**
por validação de Origin/Referer (por serem HTML estático). Revisei essa decisão
durante a auditoria: como o cadastro é uma operação que **altera dados**, o RS07
exige token — então aprovamos a implementação do `csrf_token.php` com preenchimento
via JavaScript, mantendo o Origin/Referer como camada extra. Também foi ajustada a
proposta original do `confirm()` de exclusão (título do usuário → apenas o ID).
Toda alteração passou por aprovação antes de o código ser modificado.

**15. Como você demonstraria que o controle de acesso funciona corretamente?**
Com **testes executados**, não com afirmação: (a) suítes HTTP que autenticam como
cada perfil e tentam **todas** as operações nas páginas alheias — detalhe, edição,
exclusão, ação de admin, cadastro com perfil inflado — esperando `403`/redirect a
cada uma; (b) inspeção direta do banco (perfil gravado, senhas em hash, integridade
das tabelas após payloads); (c) o **checklist oficial de 12 testes**, com 12/12
aprovados, mais as três suítes de regressão (138 verificações no total), todos os
resultados neste arquivo. Qualquer alteração futura pode ser revalidada rodando as
mesmas suítes.

---

**Resumo:** 12/12 testes oficiais aprovados · 138 verificações executadas ·
0 falhas pendentes (correções F1/F2/F4/F5 aplicadas e retestadas — ver
[SEGURANCA.md](SEGURANCA.md)).
