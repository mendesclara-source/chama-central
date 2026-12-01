# PLANEJAMENTO — Chama Central

**Atividade Final — Desenvolvimento Full Stack 2026–2**
Sistema interno de chamados de suporte técnico da empresa fictícia **MarTech**.

> Documento da Etapa 1 de 6 (Planejamento). Sujeito à aprovação do aluno antes do início da Etapa 2 (Banco de dados).

---

## 1. Objetivo e definição de MVP

Desenvolver um MVP funcional e **seguro** de gerenciamento de chamados de suporte, no qual:

- funcionários abrem e acompanham seus próprios chamados;
- um administrador gerencia todos os chamados (status, resposta, exclusão);
- **nenhuma restrição possa ser contornada pela interface ou pela URL** — toda permissão é verificada no back-end.

O MVP contempla integralmente os requisitos funcionais RF01–RF05 e os requisitos de segurança RS01–RS10 do enunciado. Não contempla, por decisão do aluno, os desafios adicionais da seção 12 (ver seção 9).

## 2. Perfis, usuários e histórias de usuário

| Perfil | Capacidades |
|---|---|
| **Funcionário** | Cadastro público, login/logout, abrir chamados, visualizar apenas os seus, editar/excluir **somente** se *Pendente*, acompanhar status |
| **Administrador** | Login/logout, visualizar **todos** os chamados com autor, alterar status, registrar resposta, excluir qualquer chamado |

**Usuários de demonstração (apenas dados fictícios — criados pelo `db/seed.sql`):**

| Usuário | Perfil | Origem |
|---|---|---|
| Roberto | Administrador | Criado exclusivamente pelo script de inicialização (RF01) |
| Carlos | Funcionário | Seed com chamados próprios |
| Mariana | Funcionário | Seed com chamados **distintos** dos de Carlos |

**Histórias de usuário**

1. Como visitante, quero me cadastrar informando nome, e-mail, senha e confirmação, para ter uma conta de funcionário (e-mail único; perfil sempre *funcionário*).
2. Como usuário, quero fazer login e logout, para acessar somente o que meu perfil permite.
3. Como funcionário, quero abrir chamado com título, descrição, categoria e prioridade, para solicitar atendimento.
4. Como funcionário, quero editar e excluir meus chamados **pendentes**, para corrigir ou cancelar solicitações.
5. Como funcionário, quero acompanhar o status dos meus chamados, para saber quando serão atendidos.
6. Como administrador, quero ver todos os chamados com autor, alterar o status, responder e excluir qualquer chamado, para gerenciar o suporte.

## 3. Backlog técnico priorizado (MoSCoW)

| ID | Item | Prioridade | Depende de | Critério de aceitação (resumo) | Etapa |
|----|------|-----------|------------|--------------------------------|-------|
| B01 | Modelagem `users`/`tickets` + `schema.sql` | Must | — | Tabelas criadas com PK, FK 1:N, UNIQUE em e-mail, NOT NULL e DEFAULT conforme RF04 | 2 |
| B02 | `seed.sql` (Roberto, Carlos, Mariana + chamados fictícios) | Must | B01 | Executa sem erro; senhas somente em hash; chamados distintos por usuário | 2 |
| B03 | Cadastro (RF01) | Must | B01 | Valida no servidor; e-mail único; perfil **ignorado** se enviado (RS10); senha com `password_hash()` | 3 |
| B04 | Login (RF02) | Must | B01, B03 | `password_verify()`; mensagem de erro genérica; `session_regenerate_id(true)`; redireciona por perfil | 3 |
| B05 | Logout (RF02) | Must | B04 | `session_destroy()` + remoção do cookie; acesso posterior é bloqueado | 3 |
| B06 | Proteção de rotas (`includes/auth.php`) | Must | B04 | Toda página privada valida sessão e perfil **no servidor** (RS02, RS03) | 3 |
| B07 | Criar chamado (RF03/RF04) | Must | B01, B06 | Todo chamado nasce *Pendente*; campos validados no servidor (RS09); token CSRF (RS07) | 4 |
| B08 | Listar chamados por perfil (RF03) | Must | B06 | Funcionário vê só os seus; admin vê todos com autor | 4 |
| B09 | Detalhar chamado com checagem de dono (RS06) | Must | B08 | Acessar chamado de terceiro alterando o ID na URL é **negado** ao funcionário | 4 |
| B10 | Editar chamado (RF04) | Must | B07 | Só dono **e** somente se *Pendente* — verificado no servidor | 4 |
| B11 | Excluir chamado (RF04) | Must | B07 | Dono apenas se *Pendente*; admin qualquer — verificado no servidor | 4 |
| B12 | Alterar status + resposta (RF04, admin) | Must | B08 | Só admin; fluxo Pendente → Em atendimento → Resolvido; token CSRF | 4 |
| B13 | Painel de indicadores (RF05) | Must | B08 | Contagens calculadas dinamicamente do banco, respeitando o perfil | 4 |
| B14 | Escape anti-XSS em toda saída (RS05) | Must | B07 | `<script>` digitado em título/descrição é exibido como texto, nunca executado | 4–5 |
| B15 | Auditoria: 12 testes do checklist | Must | B03–B14 | Todos executados e registrados em `TESTES.md` com resultado | 5 |
| B16 | Correções da auditoria | Must | B15 | Nenhum teste reprovado ao final | 5 |
| B17 | Documentação (`README`, `SEGURANCA`, `TESTES`, `PROMPTS`) | Must | B15 | Reflete o que foi implementado e testado | 6 |
| B18 | Histórico Git com commits incrementais | Must | — | Commits ao concluir cada etapa | 1–6 |
| B19 | Respostas das 15 perguntas de validação | Must | B15–B17 | Seção própria do `TESTES.md` | 6 |
| S01 | Estilização com Bootstrap 5 local | Should | — | Layout legível e responsivo; **apenas CSS** | 4 |
| S02 | Mensagens de erro amigáveis | Should | B03–B12 | Erros claros sem vazar detalhes internos | 4 |
| C01 | Desafios adicionais (busca/filtro, paginação, bloqueio de login, log de auditoria, expiração de sessão) | Could | — | **Adiados por decisão do aluno** (“nenhum por ora”) | — |

## 4. Arquitetura

### 4.1 Stack (restrições aprovadas pelo aluno)

| Camada | Tecnologia |
|---|---|
| Estrutura | HTML5 |
| Estilo | CSS + **Bootstrap 5 local** (`css/bootstrap.min.css`) — apenas estilização |
| Comportamento | JavaScript nativo (mínimo, apenas se necessário) |
| Back-end | **PHP 8.2 “puro”** (sem framework) |
| Banco | **MySQL** via **PDO + prepared statements** (XAMPP) |
| Servidor | Apache do XAMPP |

### 4.2 Padrão de navegação — formulários clássicos (decisão do aluno)

O navegador envia `POST` para arquivos `.php` e o servidor devolve a página de resposta (sem SPA, sem framework). O `index.html` é a entrada do site (tela de login + link de cadastro) e não contém dados sensíveis.

**Fluxo típico:** `index.html` → `login.php` (POST) → `painel.php` → `chamados.php` → ações (POST) → resposta HTML.

### 4.3 Estrutura de pastas

```
Atividade final/
├── index.html              # Entrada: formulário de login + link de cadastro
├── cadastro.html           # Formulário de cadastro (RF01)
├── login.php               # Autentica, regenera ID da sessão, redireciona por perfil
├── logout.php              # Encerra a sessão (POST + CSRF)
├── cadastrar.php           # Valida e grava usuário (perfil sempre "funcionario")
├── csrf_token.php          # Emite o token CSRF para os formulários estáticos (RS07)
├── painel.php              # RF05 — indicadores dinâmicos por perfil
├── chamados.php            # Lista: funcionário = os seus; admin = todos
├── chamado_novo.php        # Abre chamado (funcionário)
├── chamado_editar.php      # Edita (dono + Pendente, no servidor)
├── chamado_detalhe.php     # Visualiza (checagem de dono — RS06)
├── chamado_excluir.php     # Exclui (POST + CSRF + dono/admin)
├── chamado_acoes.php       # Admin: altera status e registra resposta (POST + CSRF)
├── includes/
│   ├── config.php          # PDO (conexão), sessão segura, headers, handler de erros
│   ├── auth.php            # exigeLogin() e exigePerfil() — verificações de permissão
│   ├── csrf.php            # geração e validação (hash_equals) do token CSRF
│   ├── funcoes.php         # e() escape anti-XSS, validações e formatadores
│   ├── cabecalho.php       # Topo HTML compartilhado (dados sempre escapados)
│   └── rodape.php          # Rodapé HTML compartilhado
├── css/
│   ├── bootstrap.min.css   # Bootstrap 5 local (estilização)
│   └── estilo.css          # Estilos do projeto
├── db/
│   ├── schema.sql          # Criação das tabelas
│   └── seed.sql            # Roberto/Carlos/Mariana + chamados fictícios
├── README.md
├── PLANEJAMENTO.md         # Este documento
├── SEGURANCA.md
├── TESTES.md
└── PROMPTS.md
```

### 4.4 Mapa de páginas × permissões (verificação sempre no back-end)

| Arquivo | Método | Visitante | Funcionário | Administrador |
|---|---|---|---|---|
| `index.html`, `cadastro.html` | GET | ✅ | — | — |
| `cadastrar.php`, `login.php` | POST | ✅ | — | — |
| `painel.php` | GET | ❌ | ✅ (só seus números) | ✅ (todos) |
| `chamados.php` | GET | ❌ | ✅ (só os seus) | ✅ (todos) |
| `chamado_novo.php` | GET/POST | ❌ | ✅ | ❌ (perfil não abre chamado, conforme enunciado) |
| `chamado_editar.php` | GET/POST | ❌ | ✅ apenas dono + Pendente | ❌ |
| `chamado_detalhe.php` | GET | ❌ | ✅ apenas dono | ✅ qualquer |
| `chamado_excluir.php` | POST | ❌ | ✅ apenas dono + Pendente | ✅ qualquer |
| `chamado_acoes.php` | POST | ❌ | ❌ negado | ✅ status/resposta |
| `logout.php` | POST | ❌ | ✅ | ✅ |

> Ocultar botões na interface **não** é segurança: a coluna acima é o que o **servidor** valida.

## 5. Modelagem do banco de dados (resumo — detalhes e SQL na Etapa 2)

Relação **1:N**: um usuário possui vários chamados.

**`users`**: `id` (PK, INT AUTO_INCREMENT) · `nome` (VARCHAR 100, NOT NULL) · `email` (VARCHAR 150, **UNIQUE**, NOT NULL) · `password_hash` (VARCHAR 255, NOT NULL) · `perfil` (ENUM('funcionario','administrador') DEFAULT 'funcionario') · `created_at` (TIMESTAMP DEFAULT CURRENT_TIMESTAMP).

**`tickets`**: `id` (PK) · `user_id` (FK → `users.id`, NOT NULL, índice) · `titulo` (VARCHAR 150) · `descricao` (TEXT) · `categoria` (ENUM hardware/software/rede/outros) · `prioridade` (ENUM baixa/media/alta) · `status` (ENUM pendente/em_atendimento/resolvido **DEFAULT 'pendente'**) · `resposta` (TEXT NULL) · `created_at` · `updated_at`.

**Justificativas:** hash de senha em coluna de 255 caracteres (`password_hash` gera strings longas); `UNIQUE` em `email` garante RF01 no nível do banco; `DEFAULT 'pendente'` materializa o RF04; ENUM/valores fixos evitam estados inválidos; índice em `user_id` acelera a listagem por usuário. (Tipos, restrições e on-delete serão justificados linha a linha no script da Etapa 2.)

## 6. Segurança — mapeamento RS01–RS10

| ID | Requisito | Implementação planejada | Onde |
|----|-----------|--------------------------|------|
| RS01 | Senhas | `password_hash(PASSWORD_DEFAULT)` + `password_verify()` | `cadastrar.php`, `login.php` |
| RS02 | Páginas privadas | `session_status()` verificado em **todas** as páginas privadas | `includes/auth.php` |
| RS03 | Permissões | `exigePerfil('administrador')` por rota, conforme mapa 4.4 | `includes/auth.php` |
| RS04 | SQL Injection | PDO com *prepared statements* em **100%** das consultas | `includes/config.php` + páginas |
| RS05 | XSS | Helper `e()` = `htmlspecialchars(ENT_QUOTES,'UTF-8')` em **toda** saída | `includes/funcoes.php` |
| RS06 | IDOR | Toda consulta de chamado exige `user_id` do dono (admin só onde a regra permite) | `chamado_detalhe/editar/excluir` |
| RS07 | CSRF | Token por sessão em todo `POST` que altera dados, comparado com `hash_equals()` | `includes/csrf.php` |
| RS08 | Sessão | `session_regenerate_id(true)` no login; `session_destroy()` + cookie no logout; cookies `HttpOnly`/`SameSite=Lax`/`Strict Mode` | `login.php`, `logout.php`, `config.php` |
| RS09 | Validação | Validação de **todos** os campos no servidor (allow-lists para categoria/prioridade/status) | todas as ações POST |
| RS10 | Escalonamento | `perfil` **nunca** lido da requisição: cadastro grava `'funcionario'` fixo; admin nasce só do seed | `cadastrar.php`, `seed.sql` |

## 7. Critérios de aceitação

**Funcionais (RF01–RF05):** cadastro com e-mail único e confirmação de senha · login redireciona ao painel do perfil e logout encerra a sessão · chamado nasce *Pendente* com todos os campos · fluxo Pendente → Em atendimento → Resolvido apenas pelo admin · painel com contagens dinâmicas por perfil.

**Segurança:** os **12 testes do checklist** do enunciado executados na aplicação local, com resultado registrado (`TESTES.md`).

**Não funcionais:** nenhum dado real no repositório · nenhuma senha em texto puro · nenhum arquivo de configuração com credenciais expostas.

**Definition of done por etapa:** funcionalidade implementada + testada manualmente no navegador + commit Git realizado + progresso informado ao aluno.

## 8. Organização das etapas e progresso

| # | Etapa | Peso | Conteúdo |
|---|-------|------|----------|
| 1 | Planejamento | **8%** | Este documento: requisitos, MVP, backlog, arquitetura, decisões |
| 2 | Banco de dados | **13%** | Modelagem, `schema.sql`, `seed.sql` com dados fictícios |
| 3 | Autenticação | **21%** | Cadastro, login, logout, sessão segura (RS01, RS02, RS08, RS09, RS10) |
| 4 | Funcionalidade e CRUD | **25%** | Chamados, fluxo, painel, permissões (RS03, RS06, RS07) |
| 5 | Auditoria de segurança | **21%** | 12 testes, correção de falhas (RS04, RS05 em profundidade) |
| 6 | Validação e entrega | **12%** | Documentação, 15 perguntas, Git final |

## 9. Fora de escopo (decidido com o aluno)

- **Desafios adicionais (seção 12):** nenhum por ora — foco exclusivo nos requisitos obrigatórios.
- **Tecnologias:** apenas HTML5, CSS, Bootstrap 5 (CSS), JavaScript nativo e PHP puro — restrição do aluno.
- Sem bibliotecas de front-end adicionais, sem frameworks PHP, sem ORM.

## 10. Justificativas das decisões técnicas

| Decisão | Justificativa | Origem |
|---|---|---|
| MySQL via PDO | Exigido por RS04; enunciado cita “PHP e MySQL”; disponível no XAMPP | Aluno aprovou |
| Formulários clássicos no `index.html` | Simples, demonstra processamento real no back-end; JS mínimo **apenas** para buscar o token CSRF em `csrf_token.php` (correção F1 da auditoria — ver `SEGURANCA.md` §4.1) | Aluno aprovou |
| Bootstrap 5 local, só CSS | Estilização offline garantida; sem componentes JS que possam dar falsa sensação de segurança | Aluno aprovou |
| Arquivos na pasta original + link no `htdocs` | Mantém o projeto onde o aluno sempre trabalhou e permite servir pelo Apache | Aluno aprovou |
| PHP puro com `includes/` | Separação de responsabilidades (config/autenticação/CSRF/utilitários) sem framework | Restrição do aluno |
| Perfil fixo no servidor no cadastro | Impede escalonamento de privilégio (RS10) | Enunciado (RS10) |
| Erro genérico no login | Evita confirmação de existência de e-mail (enumeração de usuários) | Boa prática (RS02) |
| Desenvolvimento incremental | Recomendado pela seção 7 do enunciado; permite validação por etapa | Enunciado |
| Uso de IA | Autorizado pelo enunciado, com revisão e aprovação do aluno a cada etapa; principais prompts em `PROMPTS.md` | Enunciado |

## 11. Riscos e mitigações

| Risco | Mitigação |
|---|---|
| XAMPP desligado ao testar | Instruções de inicialização no `README.md` |
| Git ausente na máquina | Instalação portátil aprovada; commits incrementais por etapa |
| OneDrive sincronizando a pasta | Arquivos escritos localmente; commits rápidos; sem lock prolongado |
| Respostas de segurança “achadas” sem teste | Nenhum RS dado como concluído sem o teste correspondente no checklist |
