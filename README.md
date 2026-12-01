# Chama Central — Sistema de Chamados de Suporte

Sistema seguro de abertura, acompanhamento e resolução de chamados de suporte da
empresa fictícia **MarTech**. Projeto da **Atividade Final** da disciplina
Desenvolvimento Full Stack 2026-2.

Tecnologias: **HTML5 · CSS · Bootstrap 5 (local) · JavaScript · PHP puro · MySQL**.
Arquivo principal de entrada: **`index.html`**.

---

## 1. Visão geral

| Perfil | Quem | O que faz |
|--------|------|-----------|
| **Administrador** | Roberto | Vê todos os chamados, altera o status (fluxo), registra respostas |
| **Funcionário** | Carlos, Mariana | Abre, consulta, edita e exclui **apenas os seus** chamados |
| **Anônimo** | — | Apenas login e cadastro (nada além) |

Fluxo de status (RF04): `Pendente → Em atendimento → Resolvido` — apenas o
administrador altera, uma etapa por vez, sem pular e sem voltar.

## 2. Requisitos do ambiente

- **XAMPP** com Apache + MySQL + PHP 8.x (testado no XAMPP para Windows)
- Navegador moderno (Chrome/Edge/Firefox)
- Sem dependências externas: o Bootstrap está em `css/bootstrap.min.css` (local)

## 3. Instalação e execução (passo a passo)

1. **Inicie** o Apache e o MySQL pelo painel do XAMPP.
2. **Copie** a pasta do projeto para dentro do `htdocs` do XAMPP, por exemplo:
   `C:\xampp\htdocs\Atividade-final\`
   (Neste ambiente foi criado um *junction* de
   `C:\xampp\htdocs\Atividade-final` para a pasta do projeto — o endereço abaixo
   funciona sem mover os arquivos.)
3. **Crie o banco e carregue os dados fictícios** pelo phpMyAdmin
   (aba *Import*) ou pelo prompt:
   ```bat
   mysql -u root < db\schema.sql
   mysql -u root < db\seed.sql
   ```
   Os scripts são idempotentes: pode executá-los de novo para **restaurar o
   estado inicial** (apaga dados de teste).
4. **Abra no navegador:**
   ```
   http://localhost/Atividade-final/index.html
   ```
5. Entre com um dos usuários fictícios (abaixo).

## 4. Credenciais fictícias

| E-mail | Senha | Perfil |
|--------|-------|--------|
| `roberto@martech.local` | `senha123` | Administrador |
| `carlos@martech.local` | `senha123` | Funcionário |
| `mariana@martech.local` | `senha123` | Funcionário |

> Todas as senhas estão no banco apenas como **hash bcrypt**. Os dados são
> inteiramente fictícios (ver `db/seed.sql`).

## 5. Estrutura do projeto

```
Atividade-final/
├── index.html              ← página principal (login) — ENTRADA DO SISTEMA
├── cadastro.html           ← cadastro de funcionários (estático)
├── login.php               ← valida credenciais e cria a sessão (POST)
├── cadastrar.php           ← grava usuário com perfil fixo (POST)
├── logout.php              ← destrói a sessão (POST + token)
├── csrf_token.php          ← emite token para os formulários estáticos
├── painel.php              ← painel com indicadores por perfil (RF05)
├── chamados.php            ← listagem (admin: todos · funcionário: os seus)
├── chamado_novo.php        ← criação (funcionário)
├── chamado_detalhe.php     ← detalhe + resposta do administrador
├── chamado_editar.php      ← edição (dono, só com status Pendente)
├── chamado_excluir.php     ← exclusão (dono, só com status Pendente)
├── chamado_acoes.php       ← ações do administrador (status/resposta)
├── includes/
│   ├── config.php          ← sessão segura, PDO, handler de erros, headers
│   ├── auth.php            ← exigeLogin() e exigePerfil()  ← permissões
│   ├── csrf.php            ← geração/validação de tokens CSRF
│   ├── funcoes.php         ← escape XSS, redirecionamentos, validações
│   ├── cabecalho.php       ← topo HTML (dados sempre escapados)
│   └── rodape.php          ← rodapé HTML
├── css/
│   ├── bootstrap.min.css   ← Bootstrap 5 local
│   └── estilo.css          ← estilos do projeto
├── db/
│   ├── schema.sql          ← criação das tabelas (users, tickets)
│   └── seed.sql            ← dados fictícios iniciais
├── PLANEJAMENTO.md         ← backlog técnico e decisões de arquitetura
├── SEGURANCA.md            ← medidas de segurança e justificativas
├── TESTES.md               ← resultados dos testes + validação (15 perguntas)
├── PROMPTS.md              ← principais prompts utilizados
└── AF.pdf                  ← enunciado da atividade
```

## 6. Funcionalidades

- **RF01** — Cadastro de funcionários (perfil sempre *Funcionário*; admin nasce no seed)
- **RF02** — Login/logout com sessão segura (ID regenerado, cookie HttpOnly)
- **RF03** — Gerenciamento de chamados (CRUD respeitando permissões)
- **RF04** — Fluxo de status do chamado (somente admin, etapa por etapa)
- **RF05** — Painel com indicadores calculados do banco (pendentes/em atendimento/resolvidos)

## 7. Segurança (resumo)

Prepared statements (PDO), escape anti-XSS em toda saída, tokens CSRF em todas as
operações que alteram dados (inclusive nos formulários estáticos via
`csrf_token.php`), validação de permissões **no servidor** (`includes/auth.php`),
regeneração/destruição de sessão, headers de segurança e erros internos sem
vazamento. Detalhes e justificativas: **[SEGURANCA.md](SEGURANCA.md)**.

## 8. Testes

Três suítes PowerShell executadas contra o servidor local (122 verificações no
total, todas aprovadas) + o **checklist oficial de 12 testes de auditoria**.
Como executar e resultados: **[TESTES.md](TESTES.md)**.

> Os testes são **destrutivos** (criam/excluem dados): restaure o seed com
> `db\seed.sql` antes de cada execução.

## 9. Documentação

| Arquivo | Conteúdo |
|---------|----------|
| [PLANEJAMENTO.md](PLANEJAMENTO.md) | Backlog técnico e decisões de arquitetura |
| [SEGURANCA.md](SEGURANCA.md) | Medidas de segurança implementadas e justificativas |
| [TESTES.md](TESTES.md) | Resultados dos testes realizados |
| [PROMPTS.md](PROMPTS.md) | Principais prompts utilizados |

---

MarTech · Atividade Final — Desenvolvimento Full Stack 2026-2
