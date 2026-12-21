# Sprint 01 · 21/12/2026

## História e aceite
Como docente, quero descobrir quem precisa de acompanhamento no curso e consultar o próximo passo sem alterar registros. A lista deve respeitar matrículas ativas, grupos e permissões, distinguir conclusão oficial de indicadores parciais e exportar só o filtro autorizado. Sem critérios, explicar a configuração necessária. A demonstração deve abrir sem rede.

## Plano
1. Isolar diagnóstico e proteção das células CSV em PHP independente.
2. Adaptar o relatório ao curso Moodle. Consultar dados em lote e limitar o volume.
3. Compartilhar a interface entre a demonstração e o Moodle. Verificar teclado, tela estreita e estados vazios.
4. Revisar acesso, minimização e entradas. Instalar o ZIP em laboratório e conferir os artefatos.

## Primeira versão

O painel mantém o contexto do curso e prioriza a consulta das pendências. A taxa oficial vem acompanhada de quantidades e os botões de situação combinam texto, cor e número. Na lista, o primeiro item aberto aparece junto à ação. Ao expandir o aluno, os demais itens ficam disponíveis sem abandonar a busca. No celular, a linha vira um bloco de leitura. O filtro selecionado pode ser desfeito com um segundo toque. A contagem da exportação inclui todas as páginas.

O primeiro ensaio no Boost revelou que o CSS não estava disponível na instalação preliminar. A página passou a solicitar sua própria folha de estilos. O modelo usa Mustache e o módulo AMD é carregado pelo Moodle. A revisão também corrigiu a hierarquia de títulos da prévia e incluiu tratamento de movimento reduzido. O uso das setas, dos controles e do foco foi revisado em navegador.

## Segurança e dados

| Superfície | Controle | Evidência |
|---|---|---|
| Página e menu | Login no curso, contexto, permissão nativa e permissão do plugin | Acesso negado a estudante, inclusive na URL direta |
| Matrículas | Escopo calculado no servidor, sem aceitar IDs de aluno ou grupo do navegador | Ausência de aluno externo ao grupo e matrícula suspensa na lista e no CSV |
| Exportação | POST, sesskey, permissão própria, estados permitidos, nova leitura do escopo | GET, sessão inválida, filtro desconhecido, busca longa e perfil sem autorização não retornaram CSV |
| Saída | Mustache com escape, campos CSV delimitados e neutralização de prefixos interpretáveis como fórmula | Testes de caracteres de controle, espaço não separável, sinais e variantes Unicode |
| Persistência | Sem tabela, telemetria ou alteração de progresso. O Moodle administra autenticação, logs e caches | Revisão de código. O CSV baixado fica sob responsabilidade de quem exportou |

## Ensaio de integração reproduzível

Use apenas uma instância de homologação descartável. Configure o idioma inglês para reproduzir os textos do teste.

1. Instale o componente em Moodle 5.2 com Boost. Crie um curso em grupos separados, habilite a conclusão e defina dois critérios, por exemplo autoconclusão e data.
2. Coloque quatro alunos ativos no grupo A. Prepare respectivamente um, dois, dois e zero critérios cumpridos. Registre a conclusão oficial só para o terceiro. O segundo representa o intervalo antes do processamento. No laboratório, os registros de conclusão foram preparados diretamente em banco isolado para tornar os quatro estados determinísticos.
3. Acrescente uma matrícula suspensa no grupo A e uma ativa fora dele. Use dois docentes no grupo A, sem acesso a todos os grupos. Autorize apenas um a exportar. Acrescente um docente sem grupo.
4. Verifique quatro linhas, 25% de conclusão oficial, uma ocorrência de cada estado e nenhuma pessoa fora do escopo. Abra o primeiro aluno com Enter. Filtre pelo primeiro nome e confira o único registro no CSV. Limpe e confira os quatro registros.
5. Confirme ausência de linhas para o docente isolado e acesso negado ao estudante. Confira a matriz de exportação acima. Verifique que um docente sem permissão também não recebe o botão de download.

## Resultado de 21/12/2026

- Moodle 5.2.6+ (build 20261215), Boost, PostgreSQL 18.7 e PHP CLI 8.5.4 em laboratório isolado. Instalação por extração do ZIP e atualização CLI. O core emitiu avisos de depreciação durante a instalação com PHP 8.5. O laboratório não determina a matriz de versões oficialmente suportada pelo Moodle.
- Sintaxe dos 12 arquivos PHP aprovada. 17 verificações de domínio e CSV passaram. Testes HTTP com quatro perfis e navegador Chromium com teclado, filtros e download passaram.
- Demonstração sem rede testada em 390 e 1440 px. Busca, retorno vazio, expansão, limpeza, paginação e CSV de várias páginas passaram. Na tela inicial, axe-core 4.14.1 não detectou violações em 320, 390, 768 e 1440 px. Sem rolagem horizontal nessas larguras. A análise automatizada não certifica acessibilidade.
- Pendentes de homologação em ambiente de destino: instalação pelo formulário web, pacote de idioma pt-BR no Moodle, cron completo com atividades reais, limites de carga, leitores de tela, temas e versões diferentes. Não há integração validada com outro LMS.

## Revisão 0.2.0 · Diário de classe

A nova composição substitui o gráfico circular, os cartões e os avatares pela grade de critérios do curso. Cada linha mantém o resultado oficial separado do número de critérios cumpridos. A demonstração inclui uma conclusão ainda em conferência, uma atividade cumprida fora de sequência e alunos sem registro. O docente pode comparar colunas e consultar a lista completa ao expandir uma linha.

A atualização do componente foi aplicada no Moodle de laboratório. Os testes HTTP dos quatro perfis, os filtros, o teclado e o download no Boost passaram novamente. Também passaram a sintaxe dos 13 arquivos PHP, as 17 verificações de domínio e os testes do modelo para 1, 4, 5, 6 e 100 critérios e turma vazia.

No Chromium offline foram testadas as abas em 1440 px, o seletor em 390 px, busca e paginação, incluindo CSV com múltiplas páginas. A inspeção visual conferiu 320, 390, 768 e 1440 px. A análise automatizada da tela inicial não encontrou violações nessas larguras. O teste de grande quantidade de critérios cobre o modelo de apresentação, sem avaliar desempenho em carga real.

## Revisão visual após a 0.2.0 · Painel em cartões

Na branch principal, depois da release 0.2.0, o topo do painel passou a ser um conjunto de cartões em tema claro: taxa de conclusão com uma barra por aluno, situações com segmentos que filtram a lista, pendências e quantos alunos cumpriram cada critério. O diário de classe continua abaixo, com as mesmas colunas, filtros, busca, detalhe e exportação.

A mudança alterou só o template, a folha de estilos, o módulo AMD e o cabeçalho da demonstração. As classes PHP e as regras do domínio são as mesmas da 0.2.0. O teste da demonstração offline (tests/demo.cjs) passou em 1440 e 390 px, sem rolagem horizontal. O ensaio integrado no Moodle de laboratório ainda não foi repetido com este visual. Em uma instalação existente, limpe os caches do Moodle após atualizar os arquivos.

## Capturas da demonstração

[Visão geral em computador](imagens/painel.png) · [Pendências em celular](imagens/pendencias.png)
