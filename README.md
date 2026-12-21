# Progress Lens · Moodle Student Tracker

Versão 0.2.0 alpha · GPL v3 ou posterior · Moodle 5.2

Painel de leitura para docentes. Mostra a conclusão oficial do curso e os critérios ainda em aberto por aluno. Funciona com os dados nativos do Moodle, sem serviço externo nem plugin de certificados.

## Instalar em homologação

1. Faça uma cópia de segurança e use um ambiente de teste Moodle 5.2. Na administração do site, abra Plugins → Instalar plugins e envie o ZIP com a pasta **progresslens**. Se o instalador perguntar, escolha o tipo **local**. O arquivo do monorepo não é instalável.
2. Alternativamente, extraia a pasta progresslens em `public/local/` e execute `php admin/cli/upgrade.php` na raiz do Moodle. Conclua a atualização e limpe os caches.
3. Ative o acompanhamento de conclusão no site e no curso. Configure critérios de conclusão do **curso** e mantenha o cron do Moodle funcionando.
4. Entre com um docente autorizado. No menu do curso, procure **Mais → Progresso da turma** (Class progress em inglês). A localização varia conforme o tema. A rota é `/local/progresslens/index.php?id=ID_DO_CURSO`.
5. Confirme a visibilidade com contas de teste antes de usar dados reais. Para remover, desinstale o componente local_progresslens pela administração e remova apenas sua pasta.

A implementação é nova. O identificador local_progresslens permite uma instalação separada de local_studenttracker. Não há migração, compartilhamento de configuração ou dependência entre eles. O nome não foi reservado no diretório público de plugins.

## Acompanhar a turma

O topo resume a turma em cartões: taxa de conclusão com uma barra por aluno, situações (que também filtram a lista), pendências e quantos alunos cumpriram cada critério. Abaixo, o diário de classe mostra uma coluna por critério em cursos com até cinco critérios e espaço disponível. A marca verde indica um registro de cumprimento e o traço indica ausência de registro. Um curso pode aceitar critérios alternativos. Por isso, é possível ter uma conclusão oficial mesmo com traços na linha.

No celular, escolha a situação no seletor junto da busca e toque no nome para consultar os critérios. Em cursos com mais de cinco critérios, a lista também usa a contagem resumida. O detalhe sempre mostra cada item e sua situação. Em larguras intermediárias, consulte a próxima ação no detalhe.


- Selecione **Pendências** para ocultar as conclusões oficiais. Selecione uma situação para filtrar ou pressione novamente para desfazer. A busca por nome combina com o filtro e mantém os acentos.
- Abra o nome de um aluno com clique, toque ou Enter. O painel mostra o que conferir e os critérios em aberto. O relatório nativo está ao final da página.
- A contagem do topo sempre descreve a turma autorizada. A lista mostra seis alunos por página. O botão de exportação indica o total filtrado em todas as páginas. O servidor consulta novamente o Moodle ao baixar, portanto mudanças recentes podem alterar o resultado.
- O CSV usa UTF-8 e ponto e vírgula. Importe como texto para preservar frações de critérios. O arquivo contém nomes. Guarde-o em local restrito e apague-o quando a finalidade terminar.

| Situação | Leitura correta |
|---|---|
| Sem registros | Não há critério registrado como cumprido. Isso não comprova ausência ou falta de acesso. |
| Em andamento | Parte dos critérios está cumprida. A primeira sugestão é um item a conferir, sem impor sequência. |
| A conferir | Todos os critérios aparecem cumpridos e a conclusão oficial ainda não consta. Confira processamento e configuração. |
| Concluído | Prevalece o registro oficial, mesmo quando há critérios alternativos. |

## Permissões e limites

O acesso exige login, curso válido, `report/completion:view` e `local/progresslens:view`. Os papéis docentes padrão recebem a última permissão. Para exportar, conceda separadamente `local/progresslens:export` no contexto necessário. Nenhum arquétipo a recebe por padrão. Administradores mantêm o acesso privilegiado do Moodle.

O painel consulta matrículas ativas com `moodle/course:isincompletionreports` e exclui contas suspensas. Em grupos separados, quem não tem `moodle/site:accessallgroups` vê a união dos próprios grupos. Sem grupo, a lista fica vazia. Em grupos visíveis ou sem grupos, o escopo é o curso. A busca local não é barreira de autorização. Todo o conjunto autorizado chega ao navegador.

Até 500 participantes elegíveis e 100 critérios por curso. Acima desses limites o painel remete ao relatório nativo. Sem critérios de curso ou conclusão habilitada, mostra orientação. Atividades avulsas não bastam. Critérios não ligados a atividades aparecem por tipo, e atividades invisíveis não têm seu nome exposto. Alunos homônimos podem exigir conferência no Moodle.

## Código e reprodução

- `moodle/local/progresslens/classes/domain/progress.php` calcula o diagnóstico em PHP sem carregar o LMS. Um adaptador futuro deve fornecer uma decisão oficial e indicadores por critério. Apenas o Moodle foi integrado.
- `classes/reader.php` aplica o escopo e lê conclusões em lote. `classes/panel.php` prepara os dados do template Mustache. O módulo AMD, a folha de estilos e o template são compartilhados com a demonstração.
- `demo/build.php` usa a biblioteca Mustache já distribuída no Moodle 5.2. O HTML gerado abre sem rede. Simula um docente autorizado com 12 alunos fictícios. Não simula autenticação, permissões ou o relatório externo.
- `docs/sprint.md` registra critérios, revisão e resultados. O código é distribuído sob GPL-3.0-or-later. Consulte LICENSE e o COPYING.txt do plugin. Moodle é marca de seus respectivos titulares. Projeto independente.

Com PHP CLI, mbstring e uma cópia do Moodle 5.2, execute na raiz do monorepo.

```sh
php tests/domain.php
php tests/panel.php
php demo/build.php /caminho/do/moodle/public > demo.html
# Teste opcional de interface com Node e Chromium
npm install --no-save playwright@1.61.1
npx playwright install chromium
node tests/demo.cjs demo.html
# Empacotar em um arquivo novo
(cd moodle/local && zip -qr ../../progresslens.zip progresslens)
```

O módulo AMD distribuído é legível. Após alterar amd/src/panel.js, execute na pasta do plugin o comando abaixo para nomear o módulo de produção.

```sh
sed "s@^define(\\[\\]@define('local_progresslens/panel', []@" amd/src/panel.js > amd/build/panel.min.js
```
