# PROMPTS.md — Principais prompts utilizados

Projeto **Chama Central** (MarTech) — Atividade Final, Desenvolvimento Full Stack 2026-2.
Disciplina de **Vibe Coding**: o desenvolvimento foi feito integralmente com apoio da
IA, seguindo os prompts de referência do enunciado (seções 6–8), adaptados às
necessidades de cada etapa. **Nenhuma decisão foi tomada sem aprovação do aluno.**

---

## 1. Prompts de referência do enunciado (seções 6 a 8)

> **Prompt de Planejamento** — *“Analise os requisitos desta atividade, organize um
> backlog priorizado, identifique a arquitetura da aplicação a desenvolver e as
> tecnologias permitidas. Justifique as principais decisões técnicas e defina os
> critérios de aceitação de cada funcionalidade.”*

> **Prompt de Modelagem** — *“Com base no planejamento aprovado, proponha a modelagem
> relacional do banco de dados MySQL. Justifique os tipos de dados, chaves primárias
> e chaves estrangeiras; o aluno deverá justificar duas das decisões tomadas.”*

> **Prompt de Implementação** — *“Implemente a funcionalidade aprovada do backlog.
> Respeite a arquitetura e os requisitos de segurança definidos. Não modifique
> funcionalidades sem concluir as anteriores. Ao final, explique quais arquivos foram
> criados, quais foram alterados e quais decisões já foram validadas.”*

> **Prompt de Auditoria** — *“Atue como um auditor de segurança deste projeto. Analise
> o código desta aplicação local. Identifique falhas concretas, indique os arquivos
> afetados, classifique a gravidade e proponha testes locais. **Não altere o código até
> que eu aprove as correções.**”*

Regra geral do enunciado aplicada ao longo de todo o projeto: *“solicitar o sistema
todo de uma só vez é um erro — planejar, testar, corrigir e documentar de forma
incremental, uma etapa de cada vez.”*

## 2. Prompts utilizados no desenvolvimento (histórico)

O fluxo adotado foi: **ler → perguntar → aguardar aprovação → executar a etapa →
testar → reportar em % → avançar**. Prompts principais, na ordem:

| Etapa | Prompt principal (resumo do enviado) | Resultado |
|-------|--------------------------------------|-----------|
| **0 — Leitura** | “Leia o `AF.pdf` inteiro, liste os requisitos (RS01–RS10, RF01–RF05), entregáveis e critérios de nota; depois **pergunte** como quer proceder antes de qualquer decisão.” | Enunciado mapeado; workflow combinado com o aluno |
| **1 — Planejamento** | “Com base no enunciado, elabore o `PLANEJAMENTO.md`: backlog priorizado (B01…), arquitetura, mapa de permissões e mapeamento dos requisitos. **Não implemente nada ainda** — aguarde aprovação.” | Backlog e arquitetura aprovados; commit `aca6a33` |
| **2 — Modelagem** | “Com o planejamento aprovado, crie `db/schema.sql` e `db/seed.sql` (MySQL, PDO, FK `ON DELETE RESTRICT`, hash bcrypt, dados fictícios Roberto/Carlos/Mariana) e **execute** para validar.” | Banco criado e verificado; commit `e959045` |
| **3 — Autenticação** | “Implemente RF01/RF02: `index.html`, `cadastro.html`, `login.php`, `cadastrar.php`, `logout.php`, `includes/*` com sessão segura (RS01, RS08, RS09, RS10). Teste tudo e **me informe a % concluída**.” | 23/23 verificações; commit `a4dc562` |
| **4 — CRUD e funcionalidade** | “Implemente RF03/RF04/RF05: listagem por perfil, novo/detalhe/editar/excluir, ações do administrador com fluxo de status, painel com indicadores. Proteja IDOR/CSRF/XSS no servidor e rode os testes.” | 48/48 verificações; commit `5218c59` |
| **5 — Auditoria** | “Siga para a auditoria de segurança: execute os **12 testes oficiais do checklist**, revise o código como um auditor (falhas, arquivos, gravidade, testes) e **apresente os achados — não altere o código até minha aprovação**.” | 51/51 no checklist + achados F1–F6 apresentados |
| **5b — Aprovação** | “Aprovar **todas** as correções (F1+F2+F4+F5).” | Correções aplicadas com regressão completa (F2: 7/7, F4+F5: 9/9); commit `b7a3a6b` |
| **6 — Documentação** | “Pode seguir com a documentação final.” (`README.md`, `SEGURANCA.md`, `TESTES.md` com as 15 perguntas, `PROMPTS.md`) | Este entregável |

## 3. Decisões técnicas revisadas ou modificadas em relação à sugestão da IA

1. **CSRF nos formulários estáticos (F1):** a sugestão inicial era proteger
   `login.php`/`cadastrar.php` apenas com validação de Origin/Referer, por serem HTML
   estático. Na auditoria isso foi classificado como **lacuna do RS07** (o cadastro
   altera dados) e **revisto pelo aluno**: aprovou-se o `csrf_token.php` com
   preenchimento via JavaScript, mantendo Origin/Referer como camada extra.
2. **`confirm()` de exclusão (F4):** a proposta original embutia o título do usuário
   no JavaScript (`e(addslashes())`); o aluno optou pela versão mais simples e
   inofensiva — apenas o **ID** no `confirm()`.
3. **Escopo dos desafios adicionais:** a IA listou os desafios da seção 12 como
   candidatos; o aluno decidiu **não** implementá-los até concluir os requisitos
   obrigatórios (decisão registrada em `SEGURANCA.md` §1).
4. **`secure=false` no cookie (F6):** mantido por ser ambiente HTTP local, com
   justificativa documentada para produção.

## 4. Boas práticas adotadas (Vibe Coding consciente)

- **Uma etapa por vez**, com testes executados e resultado reportado em porcentagem
  antes de avançar;
- **Nenhuma mudança de código sem aprovação explícita** (inclusive as correções da
  auditoria);
- A IA **executou** os testes, mas os resultados foram **registrados e revisados**
  (`TESTES.md`) — a afirmação de que “o código é seguro” nunca substituiu a execução;
- Prompts sempre com **contexto mínimo necessário** (arquivos, requisitos RS/RF
  envolvidos, restrições da stack: HTML5, CSS, Bootstrap 5, JS, PHP puro, MySQL);
- Toda decisão técnica está **justificada** em `PLANEJAMENTO.md` e `SEGURANCA.md`.
